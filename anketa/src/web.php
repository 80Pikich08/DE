<?php
declare(strict_types=1);

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $values, string $key): string
{
    $value = $values[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function formValues(array $keys): array
{
    $result = [];
    foreach ($keys as $key) {
        $result[$key] = input($_POST, $key);
    }
    return $result;
}

function positiveId(mixed $value): int
{
    return is_string($value) || is_int($value)
        ? (int) filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : 0;
}

function isPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function csrfField(): void
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function requireCsrf(): void
{
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], input($_POST, 'csrf'))) {
        http_response_code(403);
        exit('Откройте страницу заново и повторите действие.');
    }
}

function flash(string $message, string $kind = 'success'): void
{
    $_SESSION['flash'] = ['text' => $message, 'kind' => $kind];
}

function pageWindow(int $total, int $page, int $limit = 6): array
{
    $pages = max(1, (int) ceil($total / $limit));
    $page = min(max(1, $page), $pages);
    return ['total' => $total, 'page' => $page, 'pages' => $pages, 'limit' => $limit, 'offset' => ($page - 1) * $limit];
}

function pageUrl(string $page, array $params = []): string
{
    $params = array_filter($params, static fn ($value) => $value !== '' && $value !== 0 && $value !== null);
    return $page . ($params ? '?' . http_build_query($params) : '');
}

function displayDate(?string $value, bool $time = false): string
{
    if (!$value) {
        return '—';
    }
    return (new DateTimeImmutable($value))->format($time ? 'd.m.Y, H:i' : 'd.m.Y');
}

function statusText(string $status): string
{
    return [
        'empty' => 'Не заполнено',
        'partial' => 'Заполняется',
        'filled' => 'Заполнено',
        'reviewed' => 'Проверено',
    ][$status];
}

function selectedSection(): string
{
    $section = input($_GET, 'section');
    return isset(Questionnaire::SECTIONS[$section]) ? $section : '';
}
