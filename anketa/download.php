<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$user = $auth->user();
if (!$user) {
    redirect('login.php');
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

$id = positiveId($_GET['id'] ?? null);
$file = $id ? $changeRequests->attachment($id, $user) : null;
if ($file === null) {
    http_response_code(404);
    exit('Документ не найден.');
}
$extension = $file['mime_type'] === 'application/pdf' ? 'pdf' : 'jpg';
header('Content-Type: ' . $file['mime_type']);
header('Content-Length: ' . $file['byte_size']);
header("Content-Disposition: attachment; filename=\"proof-$id.$extension\"; filename*=UTF-8''" . rawurlencode($file['original_name']));
echo $file['content'];
