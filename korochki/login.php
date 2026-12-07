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
            $errors[] = 'Пользователь с такими данными не найден в базе';
        } else {
            if ($oldHash && strlen($password) <= 72 && !str_contains($password, "\0")) {
                $update = $pdo->prepare('UPDATE polzovateli SET parol = ? WHERE id_polzovateli = ? AND parol = ?');
                $update->execute([
                    password_hash($password, PASSWORD_DEFAULT),
                    $account['id_polzovateli'],
                    $account['parol'],
                ]);
            }
            signIn((int) $account['id_polzovateli'], $account['fio'], (int) $account['roli_id']);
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
