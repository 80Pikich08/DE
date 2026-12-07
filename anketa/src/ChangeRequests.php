<?php
declare(strict_types=1);

final class ChangeRequests
{
    public const MAX_FILE_BYTES = 10 * 1024 * 1024;

    public function __construct(private Database $db, private Questionnaire $questionnaire)
    {
    }

    public function catalogs(): array
    {
        $pdo = $this->db->connection();
        return [
            'types' => $pdo->query(
                'SELECT id, field_name, name FROM document_types ORDER BY id'
            )->fetchAll(),
            'statuses' => $pdo->query('SELECT id, code, name FROM request_statuses ORDER BY id')->fetchAll(),
        ];
    }

    public function submit(int $student, array $values, array $file, array $types): array
    {
        $errors = [];
        $type = array_column($types, null, 'id')[positiveId($values['document_type_id'])] ?? null;
        $field = $type['field_name'] ?? '';
        $rules = Questionnaire::rulesForField($field);
        $new = null;
        if ($rules === null) {
            $errors['document_type_id'] = 'Выберите раздел анкеты.';
        } else {
            try {
                $new = Questionnaire::normalize($values['new_value'], $rules);
            } catch (InvalidArgumentException $error) {
                $errors['new_value'] = $error->getMessage();
            }
        }
        foreach (['old_value' => 900, 'new_value' => 900, 'reason' => 1000] as $key => $max) {
            if ($values[$key] === '' || mb_strlen($values[$key]) > $max) {
                $errors[$key] = "Заполните поле, до $max символов.";
            }
        }
        try {
            $proof = self::proof($file);
        } catch (InvalidArgumentException $error) {
            $errors['proof'] = $error->getMessage();
        }
        if ($errors !== []) {
            return $errors;
        }

        $this->db->transaction(function (PDO $pdo) use ($student, $values, $type, $field, $new, $proof): void {
            $profile = $this->questionnaire->profile($student, true);
            if ($profile[$field] === $new) {
                throw new DomainException('Новое значение совпадает со значением в анкете.');
            }
            $insert = $pdo->prepare(
                'INSERT INTO change_requests (user_id, document_type_id, old_value, new_value, previous_value, reason)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([$student, $type['id'], $values['old_value'], $new, $profile[$field], $values['reason']]);
            $id = (int) $pdo->lastInsertId();

            $stream = fopen($proof['path'], 'rb');
            if ($stream === false) {
                throw new RuntimeException('Не удалось прочитать подтверждающий документ.');
            }
            try {
                $save = $pdo->prepare(
                    'INSERT INTO request_files (request_id, original_name, mime_type, byte_size, content)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $save->bindValue(1, $id, PDO::PARAM_INT);
                $save->bindValue(2, $proof['name']);
                $save->bindValue(3, $proof['mime']);
                $save->bindValue(4, $proof['size'], PDO::PARAM_INT);
                $save->bindValue(5, $stream, PDO::PARAM_LOB);
                $save->execute();
            } finally {
                fclose($stream);
            }
        });

        return [];
    }

    private static function proof(array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new InvalidArgumentException('Файл должен быть не больше 10 МБ.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new InvalidArgumentException('Прикрепите подтверждающий документ в PDF или JPG.');
        }
        $name = basename(str_replace('\\', '/', $file['name']));
        $path = $file['tmp_name'];
        $size = filesize($path);
        if ($size === false || $size === 0 || $size > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('Загрузите непустой файл размером до 10 МБ.');
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!($extension === 'pdf' && $mime === 'application/pdf')
            && !(in_array($extension, ['jpg', 'jpeg'], true) && $mime === 'image/jpeg')) {
            throw new InvalidArgumentException('Загрузите файл PDF или JPG.');
        }
        return ['name' => mb_substr($name, 0, 180), 'mime' => $mime, 'size' => $size, 'path' => $path];
    }

    public function listing(int $page, int $type = 0, int $status = 0, ?int $student = null): array
    {
        $conditions = [];
        $params = [];
        foreach (['r.user_id' => $student, 'r.document_type_id' => $type, 'r.status_id' => $status] as $column => $value) {
            if ($value) {
                $conditions[] = "$column = ?";
                $params[] = $value;
            }
        }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $pdo = $this->db->connection();
        $total = $pdo->prepare("SELECT COUNT(*) FROM change_requests r $where");
        $total->execute($params);
        $pagination = pageWindow((int) $total->fetchColumn(), $page);
        ['limit' => $limit, 'offset' => $offset] = $pagination;
        $rows = $pdo->prepare(
            "SELECT r.id, r.user_id, r.status_id, r.old_value, r.new_value, r.reason, r.curator_comment,
                    r.created_at, u.full_name, p.group_name, d.name AS type_name, s.name AS status_name,
                    s.code AS status_code, f.original_name
             FROM change_requests r
             JOIN users u ON u.id = r.user_id
             JOIN student_profiles p ON p.user_id = r.user_id
             JOIN document_types d ON d.id = r.document_type_id
             JOIN request_statuses s ON s.id = r.status_id
             JOIN request_files f ON f.request_id = r.id
             $where ORDER BY r.created_at DESC, r.id DESC LIMIT $limit OFFSET $offset"
        );
        $rows->execute($params);

        return $pagination + ['rows' => $rows->fetchAll()];
    }

    public function totals(): array
    {
        $counts = $this->db->connection()->query(
            'SELECT status_id, COUNT(*) AS total FROM change_requests GROUP BY status_id'
        )->fetchAll();

        return array_column($counts, 'total', 'status_id');
    }

    public function decide(int $curator, int $id, int $status, string $comment): void
    {
        if (!in_array($status, [2, 3], true)) {
            throw new DomainException('Выберите решение по заявке.');
        }
        if (mb_strlen($comment) > 500) {
            throw new DomainException('Комментарий должен содержать не более 500 символов.');
        }

        $this->db->transaction(function (PDO $pdo) use ($curator, $id, $status, $comment): void {
            $query = $pdo->prepare(
                'SELECT r.user_id, r.status_id, r.previous_value, r.new_value, d.field_name
                 FROM change_requests r JOIN document_types d ON d.id = r.document_type_id
                 WHERE r.id = ? FOR UPDATE'
            );
            $query->execute([$id]);
            $request = $query->fetch();
            if (!$request) {
                throw new DomainException('Заявка не найдена.');
            }
            if ((int) $request['status_id'] !== 1) {
                throw new DomainException('Решение по этой заявке уже принято.');
            }

            if ($status === 2) {
                $field = $request['field_name'];
                if (Questionnaire::rulesForField($field) === null) {
                    throw new DomainException('Поле анкеты для заявки не найдено.');
                }
                $student = (int) $request['user_id'];
                $profile = $this->questionnaire->profile($student, true);
                if ($profile[$field] !== $request['previous_value']) {
                    throw new DomainException('Значение в анкете уже изменилось. Запросите у студента актуальную заявку.');
                }
                $update = $pdo->prepare("UPDATE student_profiles SET $field = ? WHERE user_id = ?");
                $update->execute([$request['new_value'], $student]);
            }

            $resolve = $pdo->prepare(
                'UPDATE change_requests SET status_id = ?, curator_comment = ?,
                 reviewed_by = ?, resolved_at = CURRENT_TIMESTAMP WHERE id = ?'
            );
            $resolve->execute([$status, $comment === '' ? null : $comment, $curator, $id]);
        });
    }

    public function attachment(int $id, array $user): ?array
    {
        $sql = 'SELECT f.original_name, f.mime_type, f.byte_size, f.content
                FROM request_files f JOIN change_requests r ON r.id = f.request_id WHERE r.id = ?';
        $params = [$id];
        if ($user['role'] !== 'admin') {
            $sql .= ' AND r.user_id = ?';
            $params[] = $user['id'];
        }

        $query = $this->db->connection()->prepare($sql);
        $query->execute($params);
        return $query->fetch() ?: null;
    }
}
