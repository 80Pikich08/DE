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
try {
    $result = saveRequestReview($customer, $id, $comment, $rating);
    if (isset($result['error'])) {
        flash($result['error'], 'error');
    } else {
        flash('Отзыв сохранён');
    }
} catch (PDOException $exception) {
    error_log('Не удалось сохранить отзыв: ' . $exception->getMessage());
    flash('Не удалось сохранить отзыв. Попробуйте ещё раз.', 'error');
}
redirect($back);
