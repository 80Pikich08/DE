<?php
declare(strict_types=1);

date_default_timezone_set(getenv('ANKETA_TIMEZONE') ?: 'Europe/Moscow');
mb_internal_encoding('UTF-8');

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/web.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Questionnaire.php';
require_once __DIR__ . '/ChangeRequests.php';
require_once __DIR__ . '/layout.php';

session_name('anketa_student');
session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$db = new Database();
$auth = new Auth($db);
$questionnaire = new Questionnaire($db);
$changeRequests = new ChangeRequests($db, $questionnaire);
