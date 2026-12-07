<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/bootstrap.php';

if (signedIn()) {
    redirect(isAdmin() ? 'admin.php' : 'dashboard.php');
}

$login = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $login = postText('login');
    $password = postText('parol');
    if ($login === '' || $password === '') {
        $errors[] = 'Заполните пустые поля';
    } else {
        $account = authenticateAccount($login, $password);
        if ($account === null) {
            $errors[] = 'Пользователь с такими данными не найден в базе';
        } else {
            signIn($account['id'], $account['fio'], $account['roli_id']);
            redirect(isAdmin() ? 'admin.php' : 'dashboard.php');
        }
    }
}

pageHeader('Вход', 'login.php');
?>
<section class="form-card">
    <h1>Вход</h1>
    <?php formErrors($errors); ?>
    <form method="post" action="login.php" novalidate>
        <?php csrfField(); ?>
        <label for="login">Логин</label>
        <input type="text" id="login" name="login" autocomplete="username" maxlength="255" required value="<?= e($login) ?>">

        <label for="parol">Пароль</label>
        <input type="password" id="parol" name="parol" autocomplete="current-password" required>

        <button class="button full-width" type="submit">Войти</button>
    </form>
    <p class="form-switch"><a href="register.php">Еще не зарегистрированы? Регистрация</a></p>
</section>
<?php pageFooter(); ?>

