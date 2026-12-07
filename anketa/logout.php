<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

if (!isPost()) {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
requireCsrf();
$auth->logout();
redirect('login.php');
