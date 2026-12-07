<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/requests.php';

function apiJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function apiMethod(string ...$allowed): string
{
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        apiJson(['error' => 'Метод запроса не поддерживается'], 405);
    }
    return $method;
}

function apiBody(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
    if ($type !== 'application/json') {
        apiJson(['error' => 'Укажите Content-Type: application/json'], 415);
    }

    try {
        $payload = json_decode(file_get_contents('php://input'), false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        apiJson(['error' => 'Некорректный JSON'], 400);
    }
    if (!$payload instanceof stdClass) {
        apiJson(['error' => 'В теле запроса ожидается объект JSON'], 400);
    }
    return (array) $payload;
}

function apiRequireUser(?bool $admin = null): int
{
    if (!signedIn()) {
        apiJson(['error' => 'Войдите через API, чтобы выполнить запрос'], 401);
    }
    if ($admin !== null && isAdmin() !== $admin) {
        $message = $admin ? 'Требуется роль администратора' : 'Действие доступно только пользователю';
        apiJson(['error' => $message], 403);
    }
    return (int) $_SESSION['user_id'];
}

function apiRequireCsrf(): void
{
    if (!validCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        apiJson(['error' => 'Передайте действующий токен в X-CSRF-Token'], 403);
    }
}

function apiStartSession(array $account, int $status = 200): void
{
    signIn($account['id'], $account['fio'], $account['roli_id']);
    apiJson(['data' => ['user' => $account, 'csrf_token' => csrfToken()]], $status);
}

set_exception_handler(static function (Throwable $exception): void {
    error_log('Ошибка API: ' . $exception->getMessage());
    apiJson(['error' => 'Не удалось выполнить запрос'], 500);
});