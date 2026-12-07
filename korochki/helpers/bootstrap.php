<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/layout.php';

session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

function postText(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function positiveId(mixed $value): int
{
    if (!is_string($value) && !is_int($value)) {
        return 0;
    }
    return (int) filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}

function signedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return signedIn() && (int) $_SESSION['roli_id'] === 2;
}

function signIn(int $id, string $fio, int $role): void
{
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $id, 'fio' => $fio, 'roli_id' => $role];
}

function requireCustomer(): int
{
    if (!signedIn()) {
        redirect('login.php');
    }
    if (isAdmin()) {
        redirect('admin.php');
    }
    return (int) $_SESSION['user_id'];
}

function requireAdmin(): void
{
    if (!signedIn()) {
        redirect('login.php');
    }
    if (!isAdmin()) {
        redirect('dashboard.php');
    }
}

function csrfField(): void
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function requireCsrf(): void
{
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], postText('csrf'))) {
        http_response_code(403);
        pageHeader('Сессия формы истекла');
        echo '<p>Откройте страницу заново и повторите действие.</p>';
        pageFooter();
        exit;
    }
}

function flash(string $message, string $kind = 'success'): void
{
    $_SESSION['notice'] = ['message' => $message, 'kind' => $kind];
}
