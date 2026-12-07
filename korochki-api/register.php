<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/bootstrap.php';

if (signedIn()) {
    redirect(isAdmin() ? 'admin.php' : 'dashboard.php');
}

$fio = $login = $email = $phone = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $fio = postText('fio');
    $login = postText('login');
    $email = postText('pochta');
    $phone = postText('telefon');

    $result = registerAccount($_POST);
    if (isset($result['account'])) {
        $account = $result['account'];
        signIn($account['id'], $account['fio'], $account['roli_id']);
        redirect('dashboard.php');
    }
    $errors = $result['errors'];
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

