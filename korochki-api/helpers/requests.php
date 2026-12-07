<?php
declare(strict_types=1);

function requestCatalogs(): array
{
    $pdo = db();
    return [
        'status' => $pdo->query('SELECT id_statusi AS id, nazvanie_status AS name FROM statusi ORDER BY id_statusi')->fetchAll(),
        'kurs' => $pdo->query('SELECT id_kursi AS id, nazvanie_kursa AS name FROM kursi ORDER BY id_kursi')->fetchAll(),
        'oplata' => $pdo->query('SELECT id_oplati AS id, sposob_oplati AS name FROM oplati ORDER BY id_oplati')->fetchAll(),
    ];
}

function requestFilters(bool $admin): array
{
    $filters = [
        'status' => positiveId($_GET['status'] ?? null),
        'kurs' => positiveId($_GET['kurs'] ?? null),
        'oplata' => positiveId($_GET['oplata'] ?? null),
    ];
    if ($admin) {
        $query = $_GET['q'] ?? '';
        $filters['q'] = is_string($query) ? mb_substr(trim($query), 0, 100, 'UTF-8') : '';
    }
    return $filters;
}

function requestsPage(array $filters, int $page, ?int $customer = null): array
{
    $conditions = [];
    $values = [];
    if ($customer !== null) {
        $conditions[] = 'z.polzovateli_id = ?';
        $values[] = $customer;
    }
    foreach (['status' => 'statysi_id', 'kurs' => 'kursi_id', 'oplata' => 'oplati_id'] as $key => $column) {
        if ($filters[$key] !== 0) {
            $conditions[] = "z.$column = ?";
            $values[] = $filters[$key];
        }
    }
    if (($filters['q'] ?? '') !== '') {
        $conditions[] = "p.fio LIKE ? ESCAPE '='";
        $values[] = '%' . strtr($filters['q'], ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
    }

    $source = 'FROM zayavki z LEFT JOIN polzovateli p ON p.id_polzovateli = z.polzovateli_id';
    $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
    $pdo = db();
    $count = $pdo->prepare("SELECT COUNT(*) $source $where");
    $count->execute($values);
    $perPage = 3;
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max($page, 1), $pages);
    $offset = ($page - 1) * $perPage;

    $list = $pdo->prepare(
        "SELECT z.id_zayavki, z.data_nach, z.kommentariy, z.statysi_id, z.otziv_id,
                p.fio, p.telefon, p.pochta, k.nazvanie_kursa,
                o.sposob_oplati, s.nazvanie_status, r.komentariy, r.kolichestvo_zvezd
         $source
         LEFT JOIN kursi k ON k.id_kursi = z.kursi_id
         LEFT JOIN oplati o ON o.id_oplati = z.oplati_id
         LEFT JOIN statusi s ON s.id_statusi = z.statysi_id
         LEFT JOIN otzivi r ON r.id_otziv = z.otziv_id
         $where ORDER BY z.id_zayavki DESC LIMIT $perPage OFFSET $offset"
    );
    $list->execute($values);
    return ['rows' => $list->fetchAll(), 'page' => $page, 'pages' => $pages];
}

function requestFields(array $input): array
{
    return [
        'course' => positiveId($input['kursi_id'] ?? null),
        'payment' => positiveId($input['oplati_id'] ?? null),
        'date' => inputText($input, 'data_nach'),
        'comment' => inputText($input, 'kommentariy'),
    ];
}

function createCourseRequest(int $customer, array $fields, array $catalogs, string $today): array
{
    ['course' => $course, 'payment' => $payment, 'date' => $date, 'comment' => $comment] = $fields;
    $errors = [];
    if ($course === 0 || $payment === 0 || $date === '') {
        $errors[] = 'Заполните все поля';
    } else {
        if (!in_array($course, array_column($catalogs['kurs'], 'id'), false)) {
            $errors[] = 'Выберите курс из списка';
        }
        if (!in_array($payment, array_column($catalogs['oplata'], 'id'), false)) {
            $errors[] = 'Выберите способ оплаты из списка';
        }
        $validDate = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date) === 1
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        if ($validDate === false || $validDate->format('Y-m-d') !== $date || $date < $today) {
            $errors[] = 'Выберите корректную дату начала обучения';
        }
        if (mb_strlen($comment, 'UTF-8') > 500) {
            $errors[] = 'Комментарий должен содержать не более 500 символов';
        }
    }

    if ($errors !== []) {
        return ['errors' => $errors];
    }

    $pdo = db();
    $insert = $pdo->prepare(
        'INSERT INTO zayavki (kursi_id, data_nach, kommentariy, oplati_id, statysi_id, polzovateli_id)
         VALUES (?, ?, ?, ?, 1, ?)'
    );
    $insert->execute([$course, $date, $comment, $payment, $customer]);
    return ['id' => (int) $pdo->lastInsertId()];
}

function validRequestStatus(int $status, array $statuses): bool
{
    return in_array($status, [1, 2, 3], true) && in_array($status, array_column($statuses, 'id'), false);
}

function setRequestStatus(int $id, int $status): ?bool
{
    $pdo = db();
    $update = $pdo->prepare('UPDATE zayavki SET statysi_id = ? WHERE id_zayavki = ?');
    $update->execute([$status, $id]);
    if ($update->rowCount() > 0) {
        return true;
    }

    $exists = $pdo->prepare('SELECT 1 FROM zayavki WHERE id_zayavki = ?');
    $exists->execute([$id]);
    return $exists->fetchColumn() === false ? null : false;
}

function saveRequestReview(int $customer, int $id, string $comment, int $rating): array
{
    if ($id === 0 || $rating < 1 || $rating > 5 || $comment === '' || mb_strlen($comment, 'UTF-8') > 255) {
        return ['status' => 422, 'error' => 'Введите отзыв длиной до 255 символов и выберите оценку от 1 до 5'];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $select = $pdo->prepare(
            'SELECT statysi_id, otziv_id FROM zayavki
             WHERE id_zayavki = ? AND polzovateli_id = ? FOR UPDATE'
        );
        $select->execute([$id, $customer]);
        $request = $select->fetch();

        if (!$request || (int) $request['statysi_id'] !== 3 || $request['otziv_id'] !== null) {
            $pdo->rollBack();
            return [
                'status' => $request ? 409 : 404,
                'error' => 'Отзыв доступен один раз после завершения обучения по вашей заявке',
            ];
        }

        $insert = $pdo->prepare('INSERT INTO otzivi (komentariy, kolichestvo_zvezd) VALUES (?, ?)');
        $insert->execute([$comment, $rating]);
        $review = (int) $pdo->lastInsertId();
        $update = $pdo->prepare('UPDATE zayavki SET otziv_id = ? WHERE id_zayavki = ?');
        $update->execute([$review, $id]);
        $pdo->commit();
        return ['status' => 201, 'id' => $review];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function requestUrl(string $script, array $filters, int $page = 1): string
{
    $params = array_filter($filters, static fn ($value) => $value !== 0 && $value !== '');
    if ($page > 1) {
        $params['page'] = $page;
    }
    return $params === [] ? $script : $script . '?' . http_build_query($params);
}

function catalogOptions(array $items, int $selected): void
{
    foreach ($items as $item) {
        printf(
            '<option value="%s"%s>%s</option>',
            e($item['id']),
            $selected === (int) $item['id'] ? ' selected' : '',
            e($item['name'])
        );
    }
}

function requestFilterForm(string $script, array $filters, array $catalogs): void
{
    $active = requestUrl($script, $filters) !== $script;
    ?>
<details class="filter-box"<?= $active ? ' open' : '' ?>>
    <summary>Фильтры</summary>
    <form method="get" action="<?= e($script) ?>" class="filter-form">
        <?php if (array_key_exists('q', $filters)): ?>
            <div class="field">
                <label for="search">ФИО пользователя</label>
                <input type="search" id="search" name="q" value="<?= e($filters['q']) ?>" maxlength="100">
            </div>
        <?php endif; ?>
        <?php foreach (['status' => 'Статус', 'kurs' => 'Курс', 'oplata' => 'Способ оплаты'] as $key => $title): ?>
            <div class="field">
                <label for="filter-<?= $key ?>"><?= e($title) ?></label>
                <select name="<?= $key ?>" id="filter-<?= $key ?>">
                    <option value="0">Все</option>
                    <?php catalogOptions($catalogs[$key], $filters[$key]); ?>
                </select>
            </div>
        <?php endforeach; ?>
        <div class="filter-actions">
            <button type="submit" class="button button-small">Применить</button>
            <?php if ($active): ?>
                <a href="<?= e($script) ?>">Сбросить</a>
            <?php endif; ?>
        </div>
    </form>
</details>
    <?php
}

function pagination(string $script, array $filters, int $page, int $pages): void
{
    if ($pages < 2) {
        return;
    }
    ?>
<nav class="pagination" aria-label="Страницы заявок">
    <?php if ($page > 1): ?>
        <a href="<?= e(requestUrl($script, $filters, $page - 1)) ?>">Назад</a>
    <?php endif; ?>
    <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
        <?php if ($i === $page): ?>
            <span aria-current="page"><?= $i ?></span>
        <?php else: ?>
            <a aria-label="Страница <?= $i ?>" href="<?= e(requestUrl($script, $filters, $i)) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $pages): ?>
        <a href="<?= e(requestUrl($script, $filters, $page + 1)) ?>">Вперёд</a>
    <?php endif; ?>
</nav>
    <?php
}

function displayDate(string $date): string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed ? $parsed->format('d.m.Y') : $date;
}
