<?php
declare(strict_types=1);

final class Questionnaire
{
    public const SECTIONS = [
        'personal' => [
            'id' => 1, 'name' => 'Личные данные', 'description' => 'Контакты, группа, СНИЛС и ИНН',
            'fields' => [
                'birth_date' => ['label' => 'Дата рождения', 'type' => 'date'],
                'group_name' => ['label' => 'Учебная группа', 'max' => 32],
                'snils' => ['label' => 'СНИЛС', 'digits' => 11, 'hint' => '11 цифр'],
                'inn' => ['label' => 'ИНН', 'digits' => 12, 'hint' => '12 цифр'],
                'address' => ['label' => 'Адрес регистрации', 'max' => 255],
            ],
        ],
        'passport' => [
            'id' => 2, 'name' => 'Паспорт', 'description' => 'Серия, номер и сведения о выдаче',
            'fields' => [
                'passport_details' => [
                    'label' => 'Паспортные данные', 'type' => 'textarea', 'max' => 700,
                    'hint' => 'Укажите серию и номер, дату выдачи, кем выдан паспорт и код подразделения.',
                ],
            ],
        ],
        'health' => [
            'id' => 3, 'name' => 'Здоровье', 'description' => 'Полис ОМС, диагноз и инвалидность',
            'fields' => [
                'oms_number' => ['label' => 'Полис ОМС', 'digits' => 16, 'hint' => '16 цифр'],
                'diagnosis' => [
                    'label' => 'Диагноз', 'type' => 'textarea', 'max' => 700,
                    'hint' => 'Укажите сведения или «Нет», если сведений нет.',
                ],
                'disability_group' => [
                    'label' => 'Группа инвалидности', 'options' => ['Нет', 'I', 'II', 'III', 'Ребёнок-инвалид'],
                ],
            ],
        ],
        'family' => [
            'id' => 4, 'name' => 'Семья', 'description' => 'Состав семьи и контакты для связи',
            'fields' => [
                'family_details' => [
                    'label' => 'Сведения о семье', 'type' => 'textarea', 'max' => 900,
                    'hint' => 'Укажите состав семьи, степень родства и доступный контакт для связи.',
                ],
            ],
        ],
        'military' => [
            'id' => 5, 'name' => 'Воинский учёт', 'description' => 'Статус учёта и военкомат',
            'fields' => [
                'military_status' => [
                    'label' => 'Статус воинского учёта',
                    'options' => ['Состоит на учёте', 'Не состоит на учёте', 'Не подлежит учёту'],
                ],
                'military_office' => ['label' => 'Военкомат', 'max' => 150, 'optional' => true],
            ],
        ],
    ];

    public function __construct(private Database $db)
    {
    }

    public static function normalize(string $value, array $rules): ?string
    {
        $value = trim($value);
        if ($value === '') {
            if ($rules['optional'] ?? false) {
                return null;
            }
            throw new InvalidArgumentException('Заполните это поле.');
        }
        if (isset($rules['options']) && !in_array($value, $rules['options'], true)) {
            throw new InvalidArgumentException('Выберите значение из списка.');
        }
        if (isset($rules['digits'])) {
            $value = str_replace([' ', '-'], '', $value);
            if (!ctype_digit($value) || strlen($value) !== $rules['digits']) {
                throw new InvalidArgumentException('Введите цифры. Требуемая длина — ' . $rules['digits'] . '.');
            }
        }
        if (($rules['type'] ?? '') === 'date') {
            $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($day === false || $day->format('Y-m-d') !== $value || $value < '1900-01-01' || $value > date('Y-m-d')) {
                throw new InvalidArgumentException('Укажите корректную дату рождения.');
            }
        }
        if (mb_strlen($value) > ($rules['max'] ?? 150)) {
            throw new InvalidArgumentException('Сократите значение до ' . ($rules['max'] ?? 150) . ' символов.');
        }
        return $value;
    }

    public function profile(int $student, bool $forUpdate = false): array
    {
        $query = $this->db->connection()->prepare(
            'SELECT * FROM student_profiles WHERE user_id = ?' . ($forUpdate ? ' FOR UPDATE' : '')
        );
        $query->execute([$student]);
        $profile = $query->fetch();
        if (!$profile) {
            throw new DomainException('Анкета студента не найдена.');
        }

        return $profile;
    }

    public function summary(int $student): array
    {
        $profile = $this->profile($student);
        $query = $this->db->connection()->prepare(
            'SELECT section_id, reviewed_at, curator_comment, student_comment
             FROM section_reviews WHERE user_id = ?'
        );
        $query->execute([$student]);
        $reviews = array_column($query->fetchAll(), null, 'section_id');
        $sections = [];

        foreach (self::SECTIONS as $code => $section) {
            $values = array_intersect_key($profile, $section['fields']);
            $review = $reviews[$section['id']] ?? null;
            $complete = self::complete($section, $values);
            $hasValues = count(array_filter($values, static fn ($v) => $v !== null && $v !== '')) > 0;
            $sections[$code] = $section + [
                'values' => $values,
                'review' => $review,
                'complete' => $complete,
                'status' => $review !== null ? 'reviewed' : ($complete ? 'filled' : ($hasValues ? 'partial' : 'empty')),
            ];
        }

        return $sections;
    }

    private static function complete(array $section, array $values): bool
    {
        foreach ($section['fields'] as $key => $rules) {
            if (!($rules['optional'] ?? false) && (($values[$key] ?? '') === '')) {
                return false;
            }
        }
        return true;
    }

    public function save(int $student, string $code, array $input): array
    {
        $section = self::SECTIONS[$code];
        $values = [];
        $errors = [];
        foreach ($section['fields'] as $key => $rules) {
            try {
                $values[$key] = self::normalize(input($input, $key), $rules);
            } catch (InvalidArgumentException $error) {
                $errors[$key] = $error->getMessage();
            }
        }
        if ($errors !== []) {
            return $errors;
        }

        $this->db->transaction(function (PDO $pdo) use ($student, $section, $values): void {
            $this->profile($student, true);
            $review = $pdo->prepare('SELECT 1 FROM section_reviews WHERE user_id = ? AND section_id = ?');
            $review->execute([$student, $section['id']]);
            if ($review->fetchColumn()) {
                throw new DomainException('Раздел уже проверен. Для изменения отправьте заявку куратору.');
            }
            $columns = implode(', ', array_map(static fn ($key) => "$key = ?", array_keys($values)));
            $save = $pdo->prepare("UPDATE student_profiles SET $columns WHERE user_id = ?");
            $save->execute([...array_values($values), $student]);
        });

        return [];
    }

    public function review(int $reviewer, int $student, string $code, string $comment): void
    {
        $section = self::SECTIONS[$code];
        if (mb_strlen($comment) > 500) {
            throw new DomainException('Комментарий должен содержать не более 500 символов.');
        }
        $this->db->transaction(function (PDO $pdo) use ($reviewer, $student, $section, $comment): void {
            $profile = $this->profile($student, true);
            if (!self::complete($section, $profile)) {
                throw new DomainException('Студент ещё не заполнил обязательные поля раздела.');
            }
            $query = $pdo->prepare(
                'INSERT INTO section_reviews (user_id, section_id, reviewed_by, curator_comment)
                 VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE reviewed_by = VALUES(reviewed_by),
                 curator_comment = VALUES(curator_comment), reviewed_at = CURRENT_TIMESTAMP'
            );
            $query->execute([$student, $section['id'], $reviewer, $comment === '' ? null : $comment]);
        });
    }

    public function comment(int $student, string $code, string $text): void
    {
        if ($text === '' || mb_strlen($text) > 500) {
            throw new DomainException('Введите комментарий длиной до 500 символов.');
        }
        $pdo = $this->db->connection();
        $keys = [$student, self::SECTIONS[$code]['id']];
        $query = $pdo->prepare('SELECT 1 FROM section_reviews WHERE user_id = ? AND section_id = ?');
        $query->execute($keys);
        if (!$query->fetchColumn()) {
            throw new DomainException('Комментарий доступен после проверки раздела куратором.');
        }
        $change = $pdo->prepare('UPDATE section_reviews SET student_comment = ? WHERE user_id = ? AND section_id = ?');
        $change->execute([$text, ...$keys]);
    }

    public function student(int $id): ?array
    {
        $query = $this->db->connection()->prepare(
            'SELECT u.id, u.full_name, u.login, u.email, u.phone, p.group_name
             FROM users u JOIN student_profiles p ON p.user_id = u.id WHERE u.id = ?'
        );
        $query->execute([$id]);

        return $query->fetch() ?: null;
    }

    public function students(string $search, int $page): array
    {
        $pdo = $this->db->connection();
        $source = 'FROM student_profiles p JOIN users u ON u.id = p.user_id';
        $params = [];
        if ($search !== '') {
            $source .= " WHERE (u.full_name LIKE ? ESCAPE '=' OR p.group_name LIKE ? ESCAPE '=')";
            $term = '%' . strtr($search, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
            $params = [$term, $term];
        }
        $count = $pdo->prepare("SELECT COUNT(*) $source");
        $count->execute($params);
        $pagination = pageWindow((int) $count->fetchColumn(), $page);
        ['offset' => $offset, 'limit' => $limit] = $pagination;
        $query = $pdo->prepare(
            "SELECT u.id, u.full_name, u.login, p.group_name,
                (SELECT COUNT(*) FROM section_reviews r WHERE r.user_id = u.id) AS checked
             $source ORDER BY u.full_name, u.id LIMIT $limit OFFSET $offset"
        );
        $query->execute($params);

        return $pagination + ['rows' => $query->fetchAll()];
    }

    public static function rulesForField(string $field): ?array
    {
        foreach (self::SECTIONS as $section) {
            if (isset($section['fields'][$field])) {
                return $section['fields'][$field];
            }
        }
        return null;
    }
}
