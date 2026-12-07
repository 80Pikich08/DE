<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers/bootstrap.php';
require_once __DIR__ . '/helpers/requests.php';

requireAdmin();

const CSV_COLUMNS = [
    'id_zayavki', 'polzovateli_id', 'login', 'fio', 'telefon', 'pochta',
    'kursi_id', 'nazvanie_kursa', 'oplati_id', 'sposob_oplati', 'data_nach',
    'statysi_id', 'nazvanie_status', 'kommentariy',
    'id_otziv', 'kolichestvo_zvezd', 'komentariy',
];

function csvNeedsPrefix(string $value): bool
{
    return preg_match("/\\A(?:['\\t\\r\\n]| *[=+@＝＋－＠-])/u", $value) === 1;
}

function exportCsv(PDO $pdo): void
{
    $rows = $pdo->query(
        'SELECT z.id_zayavki, z.polzovateli_id, p.login, p.fio, p.telefon, p.pochta,
                z.kursi_id, k.nazvanie_kursa, z.oplati_id, o.sposob_oplati, z.data_nach,
                z.statysi_id, s.nazvanie_status, z.kommentariy,
                r.id_otziv, r.kolichestvo_zvezd, r.komentariy
         FROM zayavki z
         LEFT JOIN polzovateli p ON p.id_polzovateli = z.polzovateli_id
         LEFT JOIN kursi k ON k.id_kursi = z.kursi_id
         LEFT JOIN oplati o ON o.id_oplati = z.oplati_id
         LEFT JOIN statusi s ON s.id_statusi = z.statysi_id
         LEFT JOIN otzivi r ON r.id_otziv = z.otziv_id
         ORDER BY z.id_zayavki'
    );

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="zayavki.csv"');
    header('Cache-Control: no-store');

    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, CSV_COLUMNS, ';', '"', '');

    while ($row = $rows->fetch(PDO::FETCH_NUM)) {
        $fields = array_map(static function ($value): string {
            $text = (string) $value;
            return csvNeedsPrefix($text) ? "'" . $text : $text;
        }, $row);
        fputcsv($output, $fields, ';', '"', '');
    }

    fclose($output);
    exit;
}

function csvReadRecord($file, string $separator, int $number): array|false
{
    $offset = ftell($file);
    $fields = fgetcsv($file, 0, $separator, '"', '');

    if ($fields === false) {
        if (!feof($file)) {
            throw new InvalidArgumentException("Не удалось прочитать запись CSV №{$number}");
        }
        return false;
    }

    // fgetcsv может принять незакрытую кавычку. Проверяем исходную запись.
    $length = ftell($file) - $offset;
    fseek($file, $offset);
    $raw = stream_get_contents($file, $length);

    $separator = preg_quote($separator, '~');
    $field = '(?:"(?:[^"]++|"")*"|[^"' . $separator . '\r\n]*)';
    $pattern = '~\A' . $field . '(?:' . $separator . $field . ')*(?:\r?\n)?\z~';

    if ($raw === false || str_contains($raw, "\0") || preg_match($pattern, $raw) !== 1) {
        throw new InvalidArgumentException("Некорректный CSV в записи №{$number}");
    }

    return $fields;
}

function csvSeparator($file): string
{
    foreach ([';', ','] as $separator) {
        rewind($file);
        if (fread($file, 3) !== "\xEF\xBB\xBF") {
            rewind($file);
        }

        $start = ftell($file);
        if (fgetcsv($file, 0, $separator, '"', '') === CSV_COLUMNS) {
            fseek($file, $start);
            csvReadRecord($file, $separator, 1);
            return $separator;
        }
    }

    throw new InvalidArgumentException('Заголовок CSV отличается от шаблона экспорта');
}

function parseRequestsCsv($file, PDO $pdo): array
{
    $separator = csvSeparator($file);
    $studentQuery = $pdo->prepare(
        'SELECT id_polzovateli FROM polzovateli WHERE login = ? AND roli_id = 1'
    );

    $catalogs = requestCatalogs();
    $courses = array_column($catalogs['kurs'], 'name', 'id');
    $payments = array_column($catalogs['oplata'], 'name', 'id');

    $students = $rows = $reviewIds = $skipped = [];
    $number = 1;


    while (($values = csvReadRecord($file, $separator, ++$number)) !== false) {
        if ($values === [null]) {
            continue;
        }
        if (count($values) !== count(CSV_COLUMNS) || !mb_check_encoding($values, 'UTF-8')) {
            throw new InvalidArgumentException("Проверьте столбцы и UTF-8 в записи №{$number}");
        }

        $values = array_map(static function (string $value): string {
            if (str_starts_with($value, "'") && csvNeedsPrefix(substr($value, 1))) {
                return substr($value, 1);
            }
            return $value;
        }, $values);

        $row = array_combine(CSV_COLUMNS, $values);
        $login = trim($row['login']);
        if ($login === '' || mb_strlen($login, 'UTF-8') > 255) {
            throw new InvalidArgumentException("Некорректный login в записи №{$number}");
        }

        if (!array_key_exists($login, $students)) {
            $studentQuery->execute([$login]);
            $students[$login] = $studentQuery->fetchColumn();
            $studentQuery->closeCursor();
        }
        if ($students[$login] === false) {
            $skipped[] = $number;
            continue;
        }

        $id = positiveId($row['id_zayavki']);
        $course = positiveId($row['kursi_id']);
        $payment = positiveId($row['oplati_id']);
        $status = positiveId($row['statysi_id']);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $row['data_nach']);

        if ($id === 0 || $id > 4294967295 || isset($rows[$id])) {
            throw new InvalidArgumentException("Неверный или повторный id_zayavki в записи №{$number}");
        }
        if (!isset($courses[$course], $payments[$payment])
            || !validRequestStatus($status, $catalogs['status'])) {
            throw new InvalidArgumentException("Неизвестный курс, оплата или статус в записи №{$number}");
        }
        if (!$date || $date->format('Y-m-d') !== $row['data_nach'] || $row['data_nach'] < '1000-01-01') {
            throw new InvalidArgumentException("Некорректная дата ГГГГ-ММ-ДД в записи №{$number}");
        }
        if (mb_strlen($row['kommentariy'], 'UTF-8') > 500) {
            throw new InvalidArgumentException("Комментарий длиннее 500 символов в записи №{$number}");
        }

        $reviewId = $row['id_otziv'] === '' ? null : positiveId($row['id_otziv']);
        $rating = $row['kolichestvo_zvezd'] === '' ? null : positiveId($row['kolichestvo_zvezd']);

        if ($reviewId !== null || $rating !== null || $row['komentariy'] !== '') {
            if ($rating === null || $rating < 1 || $rating > 5
                || trim($row['komentariy']) === ''
                || mb_strlen($row['komentariy'], 'UTF-8') > 255) {
                throw new InvalidArgumentException(
                    "Для отзыва в записи №{$number} нужны текст до 255 символов и оценка 1–5"
                );
            }

            if ($reviewId !== null) {
                if ($reviewId === 0 || $reviewId > 4294967295 || isset($reviewIds[$reviewId])) {
                    throw new InvalidArgumentException("Неверный или повторный id_otziv в записи №{$number}");
                }
                $reviewIds[$reviewId] = true;
            }
        }

        $rows[$id] = [
            'student' => (int) $students[$login],
            'course' => $course,
            'payment' => $payment,
            'status' => $status,
            'date' => $row['data_nach'],
            'comment' => $row['kommentariy'],
            'review_id' => $reviewId,
            'rating' => $rating,
            'review_text' => $row['komentariy'],
        ];
    }

    if ($rows === []) {
        throw new InvalidArgumentException('В CSV нет ни одной заявки существующего студента');
    }

    return [$rows, $skipped];
}

function replaceRequestsFromCsv(PDO $pdo, array $rows): void
{
    $engines = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN ('zayavki', 'otzivi') AND ENGINE = 'InnoDB'"
    );


    if ((int) $engines->fetchColumn() !== 2) {
        throw new InvalidArgumentException('Для замены заявок обе таблицы должны использовать InnoDB');
    }

    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction();

    try {
        $pdo->exec('DELETE FROM zayavki');
        $pdo->exec('DELETE FROM otzivi');

        $review = $pdo->prepare(
            'INSERT INTO otzivi (id_otziv, komentariy, kolichestvo_zvezd) VALUES (?, ?, ?)'
        );
        $request = $pdo->prepare(
            'INSERT INTO zayavki
               (id_zayavki, polzovateli_id, kursi_id, oplati_id, statysi_id, data_nach, kommentariy, otziv_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        // Сначала сохраняем отзывы, которым в CSV уже задан ID.
        foreach ($rows as $row) {
            if ($row['review_id'] !== null) {
                $review->execute([$row['review_id'], $row['review_text'], $row['rating']]);
            }
        }

        foreach ($rows as $id => $row) {
            $reviewId = $row['review_id'];
            if ($reviewId === null && $row['rating'] !== null) {
                $review->execute([null, $row['review_text'], $row['rating']]);
                $reviewId = (int) $pdo->lastInsertId();
            }

            $request->execute([
                $id, $row['student'], $row['course'], $row['payment'],
                $row['status'], $row['date'], $row['comment'], $reviewId,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    exportCsv(db());
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

requireCsrf();

try {
    $upload = $_FILES['csv_file'] ?? [];
    $path = $upload['tmp_name'] ?? null;

    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_string($path) || !is_uploaded_file($path)) {
        throw new InvalidArgumentException('Не удалось получить CSV. Проверьте файл и размер загрузки');
    }

    $file = fopen($path, 'rb');
    if ($file === false) {
        throw new InvalidArgumentException('Не удалось открыть CSV');
    }

    try {
        [$rows, $skipped] = parseRequestsCsv($file, db());
    } finally {
        fclose($file);
    }

    replaceRequestsFromCsv(db(), $rows);

    $message = 'Импортировано заявок: ' . count($rows);
    if ($skipped !== []) {
        $message .= '. Пропущено записей без студента в базе: ' . count($skipped)
            . ' (№ ' . implode(', ', array_slice($skipped, 0, 10))
            . (count($skipped) > 10 ? ', …' : '') . ')';
    }

    flash($message);
} catch (InvalidArgumentException $exception) {
    flash($exception->getMessage(), 'error');
} catch (Throwable $exception) {
    error_log('CSV import: ' . $exception->getMessage());
    flash('Импорт не выполнен. Проверьте журнал сервера', 'error');
}

redirect('admin.php');
