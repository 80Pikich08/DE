<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/bootstrap.php';

if (signedIn()) {
    redirect(isAdmin() ? 'admin.php' : 'dashboard.php');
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

$fio = $login = $email = $phone = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $fio = postText('fio');
    $login = postText('login');
    $password = postText('parol');
    $confirmation = postText('parol2');
    $email = postText('pochta');
    $phone = postText('telefon');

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
                signIn((int) $pdo->lastInsertId(), $fio, 1);
                redirect('dashboard.php');
            } catch (PDOException $exception) {
                if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                    throw $exception;
                }
                $errors = accountConflicts($pdo, $login, $email)
                    ?: ['Пользователь с такими данными уже существует'];
            }
        }
    }
}

pageHeader('Регистрация', 'register.php');
?>
<section class="form-card">
    <h1>Регистрация</h1>
    <?php formErrors($errors); ?>
    <form method="post" action="register.php" novalidate>
        <?php csrfField(); ?>
        <label for="fio">ФИО</label>
        <input type="text" id="fio" name="fio" autocomplete="name" required maxlength="255" value="<?= e($fio) ?>">

        <label for="login">Логин</label>
        <input type="text" id="login" name="login" autocomplete="username" required minlength="6" maxlength="255"
               aria-describedby="login-hint" value="<?= e($login) ?>">
        <small id="login-hint">От 6 символов, латинские буквы и цифры</small>

        <label for="parol">Пароль</label>
        <input type="password" id="parol" name="parol" autocomplete="new-password" required minlength="8" aria-describedby="password-hint">
        <small id="password-hint">От 8 символов</small>

        <label for="parol2">Подтвердите пароль</label>
        <input type="password" id="parol2" name="parol2" autocomplete="new-password" required>

        <label for="pochta">Почта</label>
        <input type="email" id="pochta" name="pochta" autocomplete="email" required maxlength="254" value="<?= e($email) ?>">

        <label for="telefon">Телефон</label>
        <input type="tel" id="telefon" name="telefon" inputmode="numeric" autocomplete="tel" required
               placeholder="8(999)123-45-67" aria-describedby="phone-hint" data-phone value="<?= e($phone) ?>">
        <small id="phone-hint">От 10 до 12 цифр</small>

        <button class="button full-width" type="submit">Зарегистрироваться</button>
    </form>
    <p class="form-switch"><a href="login.php">Уже есть аккаунт? Войти</a></p>
</section>
<?php pageFooter(); ?>
