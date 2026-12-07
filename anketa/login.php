<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$user = $auth->user();
if ($user !== null) {
    redirect($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
}

$values = formValues(['login']);
$errors = [];
if (isPost()) {
    requireCsrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($values['login'] === '') {
        $errors['login'] = 'Введите логин.';
    }
    if ($password === '') {
        $errors['password'] = 'Введите пароль.';
    }
    if ($errors === []) {
        $role = $auth->login($values['login'], $password);
        if ($role !== null) {
            redirect($role === 'admin' ? 'admin.php' : 'dashboard.php');
        }
        $errors['form'] = 'Неверный логин или пароль.';
    }
}

pageHeader('Вход', 'login.php');
?>
<div class="auth-layout">
    <section class="panel auth-panel">
        <h1>Вход</h1>
        <p class="muted">Войдите, чтобы открыть личный кабинет.</p>
        <?php formError($errors['form'] ?? ''); ?>
        <form method="post" action="login.php" class="form-stack" novalidate>
            <?php csrfField(); ?>
            <?php field('login', ['label' => 'Логин', 'max' => 50, 'autocomplete' => 'username'], $values, $errors); ?>
            <?php field('password', ['label' => 'Пароль', 'type' => 'password', 'autocomplete' => 'current-password'], [], $errors); ?>
            <button class="button" type="submit">Войти</button>
        </form>
        <a class="auth-switch" href="register.php">Еще не зарегистрированы? Регистрация</a>
    </section>
    <div class="auth-picture" aria-hidden="true"><img src="assets/room-2.webp" alt=""></div>
</div>
<?php pageFooter(); ?>
