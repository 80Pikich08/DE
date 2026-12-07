<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/bootstrap.php';
require_once __DIR__ . '/helpers/requests.php';

$customer = requireCustomer();
$back = requestUrl('dashboard.php', requestFilters(false), positiveId($_GET['page'] ?? null));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($back);
}
requireCsrf();

$id = positiveId($_POST['zayavka_id'] ?? null);
$comment = postText('komentariy');
$rating = positiveId($_POST['kolichestvo_zvezd'] ?? null);
if ($id === 0 || $rating < 1 || $rating > 5 || $comment === '' || mb_strlen($comment, 'UTF-8') > 255) {
    flash('Введите отзыв длиной до 255 символов и выберите оценку от 1 до 5', 'error');
    redirect($back);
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
        flash('Отзыв доступен один раз после завершения обучения по вашей заявке', 'error');
        redirect($back);
    }

    $insert = $pdo->prepare('INSERT INTO otzivi (komentariy, kolichestvo_zvezd) VALUES (?, ?)');
    $insert->execute([$comment, $rating]);
    $update = $pdo->prepare('UPDATE zayavki SET otziv_id = ? WHERE id_zayavki = ?');
    $update->execute([$pdo->lastInsertId(), $id]);
    $pdo->commit();
    flash('Отзыв сохранён');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Не удалось сохранить отзыв: ' . $exception->getMessage());
    flash('Не удалось сохранить отзыв. Попробуйте ещё раз.', 'error');
}
redirect($back);
