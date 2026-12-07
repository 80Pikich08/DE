<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$user = $auth->user();
pageHeader('Главная', 'index.php', $user);
$slides = [
    ['room-1.webp', 'Аудитория с интерактивной доской'],
    ['room-2.webp', 'Компьютерный класс'],
    ['room-3.webp', 'Учебная аудитория'],
];
?>
<section class="hero">
    <div class="hero-copy">
        <p class="intro-label">Личный кабинет техникума</p>
        <h1>Анкета<br class="hero-break"> студента</h1>
        <p class="hero-description">Заполняйте анкету, следите за проверкой и отправляйте изменения куратору.</p>
        <div class="actions">
            <?php if ($user): ?>
                <a class="button" href="<?= $user['role'] === 'admin' ? 'admin.php' : 'dashboard.php' ?>">Открыть кабинет <span class="action-arrow" aria-hidden="true"></span></a>
            <?php else: ?>
                <a class="button" href="register.php">Создать аккаунт <span class="action-arrow" aria-hidden="true"></span></a>
                <a class="button button-secondary" href="login.php">Войти</a>
            <?php endif; ?>
        </div>
    </div>

    <div id="portal-slider" class="carousel slide portal-slider" aria-label="Фотографии техникума" data-bs-interval="5000">
        <div class="carousel-inner">
            <?php foreach ($slides as $index => [$image, $description]): ?>
                <div class="carousel-item<?= $index === 0 ? ' active' : '' ?>">
                    <img src="assets/<?= e($image) ?>" alt="<?= e($description) ?>" width="900" height="560"<?= $index === 0 ? ' fetchpriority="high"' : '' ?>>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="slider-bar">
            <span>Учебные аудитории</span>
            <div class="slider-buttons">
                <button type="button" class="slider-pause" aria-label="Пауза" aria-pressed="false"><span aria-hidden="true"></span></button>
                <button type="button" class="slider-arrow previous" data-bs-target="#portal-slider" data-bs-slide="prev" aria-label="Предыдущий слайд"><span aria-hidden="true"></span></button>
                <button type="button" class="slider-arrow next" data-bs-target="#portal-slider" data-bs-slide="next" aria-label="Следующий слайд"><span aria-hidden="true"></span></button>
            </div>
        </div>
    </div>
</section>

<section class="home-details" aria-label="Возможности портала">
    <article><span class="feature-icon icon-form" aria-hidden="true"></span><h2>Пять разделов</h2><p>Личные данные, паспорт, здоровье, семья и воинский учёт.</p></article>
    <article><span class="feature-icon icon-check" aria-hidden="true"></span><h2>Проверка куратором</h2><p>Смотрите прогресс и оставляйте комментарии к проверенным разделам.</p></article>
    <article><span class="feature-icon icon-edit" aria-hidden="true"></span><h2>Изменение данных</h2><p>Подайте заявку и приложите подтверждающий документ.</p></article>
</section>
<?php pageFooter(); ?>
