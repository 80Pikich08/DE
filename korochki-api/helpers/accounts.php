<?php
declare(strict_types=1);

function authenticateAccount(string $login, string $password): ?array
{
    $pdo = db();
    $statement = $pdo->prepare(
        'SELECT id_polzovateli, fio, parol, roli_id FROM polzovateli WHERE login = ?'
    );
    $statement->execute([$login]);
    $account = $statement->fetch();

    // У старых учётных записей в БД может остаться MD5 из исходного проекта.
    $oldHash = $account && preg_match('/\A[0-9a-f]{32}\z/i', $account['parol']) === 1;
    $valid = $account && ($oldHash
        ? hash_equals(strtolower($account['parol']), md5($password))
        : password_verify($password, $account['parol']));

    if (!$valid) {
        return null;
    }

    if ($oldHash && strlen($password) <= 72 && !str_contains($password, "\0")) {
        $update = $pdo->prepare('UPDATE polzovateli SET parol = ? WHERE id_polzovateli = ? AND parol = ?');
        $update->execute([
            password_hash($password, PASSWORD_DEFAULT),
            $account['id_polzovateli'],
            $account['parol'],
        ]);
    }
    return [
        'id' => (int) $account['id_polzovateli'],
        'fio' => $account['fio'],
        'roli_id' => (int) $account['roli_id'],
    ];
}

function accountConflicts(PDO $pdo, string $login, string $email): array
{
    $query = $pdo->prepare(
        'SELECT login = ? AS same_login, pochta = ? AS same_email
         FROM polzovateli WHERE login = ? OR pochta = ?'
    );
    $query->execute([$login, $email, $login, $email]);
    $matches = $query->fetchAll();

    $errors = [];
    if (in_array(1, array_column($matches, 'same_email'), false)) {
        $errors[] = 'Пользователь с такой почтой уже существует';
    }
    if (in_array(1, array_column($matches, 'same_login'), false)) {
        $errors[] = 'Пользователь с таким логином уже существует';
    }
    return $errors;
}

function registerAccount(array $input): array
{
    $errors = [];
    $fio = inputText($input, 'fio');
    $login = inputText($input, 'login');
    $password = inputText($input, 'parol');
    $confirmation = inputText($input, 'parol2');
    $email = inputText($input, 'pochta');
    $phone = inputText($input, 'telefon');

    if (in_array('', [$fio, $login, $password, $confirmation, $email, $phone], true)) {
        $errors[] = 'Заполните все поля';
    } else {
        if (preg_match('/\A[\p{Latin}\p{Cyrillic}]+(?:[ -]+[\p{Latin}\p{Cyrillic}]+)*\z/u', $fio) !== 1) {
            $errors[] = 'ФИО должно содержать только буквы';
        } elseif (mb_strlen($fio, 'UTF-8') > 255) {
            $errors[] = 'ФИО не должно превышать 255 символов';
        }
        if (preg_match('/\A[A-Za-z0-9]{6,255}\z/', $login) !== 1) {
            $errors[] = 'Логин должен содержать от 6 до 255 латинских букв и цифр';
        }
        if (mb_strlen($password, 'UTF-8') < 8) {
            $errors[] = 'Пароль должен содержать не менее 8 символов';
        } elseif (strlen($password) > 72 || str_contains($password, "\0")) {
            $errors[] = 'Пароль слишком длинный или содержит недопустимый символ';
        }
        if ($password !== $confirmation) {
            $errors[] = 'Пароли не совпадают';
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Введите корректный адрес электронной почты';
        }
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (preg_match('/\A\+?[0-9(][0-9() -]*\z/', $phone) !== 1
            || strlen($digits) < 10 || strlen($digits) > 12) {
            $errors[] = 'Введите корректный номер телефона';
        }
    }

    if ($errors === []) {
        $pdo = db();
        $errors = accountConflicts($pdo, $login, $email);
        if ($errors === []) {
            $statement = $pdo->prepare(
                'INSERT INTO polzovateli (login, parol, fio, telefon, pochta, roli_id)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            try {
                $statement->execute([
                    $login,
                    password_hash($password, PASSWORD_DEFAULT),
                    $fio,
                    (str_starts_with($phone, '+') ? '+' : '') . $digits,
                    $email,
                ]);
                return ['account' => ['id' => (int) $pdo->lastInsertId(), 'fio' => $fio, 'roli_id' => 1]];
            } catch (PDOException $exception) {
                if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                    throw $exception;
                }
                $errors = accountConflicts($pdo, $login, $email)
                    ?: ['Пользователь с такими данными уже существует'];
            }
        }
    }
    return ['errors' => $errors];
}