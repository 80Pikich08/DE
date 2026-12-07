<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$user = $auth->user();
if ($user !== null) {
    redirect($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
}

$values = formValues(['login', 'full_name', 'phone', 'email']);
$errors = [];
if (isPost()) {
    requireCsrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $errors = $auth->register($values, $password);
    if ($errors === []) {
        flash('Аккаунт создан. Войдите с логином и паролем.');
        redirect('login.php');
    }
}

pageHeader('Регистрация', 'register.php');
?>
<div class="auth-layout">
    <section class="panel auth-panel">
        <h1>Регистрация</h1>
        <p class="muted">Все поля обязательны.</p>
        <form method="post" action="register.php" class="form-stack" novalidate>
            <?php csrfField(); ?>
            <?php field('full_name', ['label' => 'ФИО', 'max' => 150, 'autocomplete' => 'name'], $values, $errors); ?>
            <div class="field-grid">
                <?php field('login', ['label' => 'Логин', 'max' => 50, 'autocomplete' => 'username', 'hint' => 'Минимум 6 латинских букв или цифр'], $values, $errors); ?>
                <?php field('password', ['label' => 'Пароль', 'type' => 'password', 'max' => 72, 'autocomplete' => 'new-password', 'hint' => 'Минимум 8 символов'], [], $errors); ?>
                <?php field('phone', ['label' => 'Телефон', 'type' => 'tel', 'max' => 15, 'autocomplete' => 'tel'], $values, $errors); ?>
                <?php field('email', ['label' => 'Электронная почта', 'type' => 'email', 'max' => 255, 'autocomplete' => 'email'], $values, $errors); ?>
            </div>
            <button class="button" type="submit">Зарегистрироваться</button>
        </form>
        <a class="auth-switch" href="login.php">Уже зарегистрированы? Войти</a>
    </section>
    <div class="auth-picture" aria-hidden="true"><img src="assets/room-3.webp" alt=""></div>
</div>
<?php pageFooter(); ?>
