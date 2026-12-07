<?php
declare(strict_types=1);

function pageHeader(string $title, string $current = ''): void
{
    $links = ['index.php' => 'Главная'];
    if (isAdmin()) {
        $links['admin.php'] = 'Управление заявками';
    } elseif (signedIn()) {
        $links['dashboard.php'] = 'Мои заявки';
        $links['add_request.php'] = 'Новая заявка';
    } else {
        $links['login.php'] = 'Вход';
        $links['register.php'] = 'Регистрация';
    }
    ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Корочки.есть</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="scripts/script.js" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="wrap header-inner">
            <a class="brand" href="index.php">
                <img src="media/image02.jpg" width="44" height="44" alt="">
                <span>Корочки<span>.есть</span></span>
            </a>
            <button class="burger" type="button" aria-label="Меню" aria-controls="site-nav" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <nav class="site-nav" id="site-nav" aria-label="Основная навигация">
                <?php foreach ($links as $href => $label): ?>
                    <a href="<?= e($href) ?>"<?= $current === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
                <?php if (signedIn()): ?>
                    <form action="logout.php" method="post">
                        <?php csrfField(); ?>
                        <button class="button button-outline button-small" type="submit">Выйти</button>
                    </form>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="wrap site-main">
    <?php if (isset($_SESSION['notice'])): ?>
        <?php $notice = $_SESSION['notice']; unset($_SESSION['notice']); ?>
        <p class="notice <?= $notice['kind'] === 'error' ? 'notice-error' : 'notice-success' ?>" role="status">
            <?= e($notice['message']) ?>
        </p>
    <?php endif;
}

function pageFooter(): void
{
    ?>
    </main>
    <footer class="site-footer">
        <div class="wrap footer-inner">
            <div>
                <strong>Контакты</strong>
                <div class="footer-contacts">
                    <a href="tel:+78005553535">8 (800) 555-35-35</a>
                    <a href="mailto:info@korochki.est">info@korochki.est</a>
                </div>
            </div>
            <p>© <?= date('Y') ?> Корочки.есть</p>
        </div>
    </footer>
</body>
</html>
    <?php
}

function formErrors(array $errors): void
{
    if ($errors === []) {
        return;
    }
    ?>
    <div class="notice notice-error" role="alert">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

