<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/api.php';

apiMethod('POST');
$input = apiBody();
$login = inputText($input, 'login');
$password = inputText($input, 'parol');
if ($login === '' || $password === '') {
    apiJson(['error' => 'Заполните пустые поля'], 422);
}

$account = authenticateAccount($login, $password);
if ($account === null) {
    apiJson(['error' => 'Пользователь с такими данными не найден в базе'], 401);
}

apiStartSession($account);
