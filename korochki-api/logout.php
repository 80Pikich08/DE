<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/bootstrap.php';

if (!signedIn() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
requireCsrf();
signOut();
redirect('index.php');
