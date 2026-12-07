<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/bootstrap.php';

$slides = [
    ['image06.jpg', 'Аудитория с компьютерами для практических занятий'],
    ['image08.webp', 'Компьютерный класс с проектором'],
    ['image09.webp', 'Аудитория для групповых занятий'],
    ['image11.jpg', 'Рабочие места в компьютерном классе'],
];
pageHeader('Главная', 'index.php');
?>
<section class="hero">
    <div class="hero-copy">
        <h1>Курсы дополнительного образования</h1>
        <p>Выберите курс, дату начала и способ оплаты. Статус заявки будет виден в личном кабинете.</p>
        <?php if (isAdmin()): ?>
            <a class="button" href="admin.php">Управление заявками</a>
        <?php elseif (signedIn()): ?>
            <a class="button" href="add_request.php">Выбрать курс</a>
        <?php else: ?>
            <a class="button" href="register.php">Записаться на курс</a>
        <?php endif; ?>
    </div>

    <section class="carousel" aria-label="Фотографии учебных аудиторий" data-carousel>
        <div class="carousel-frame">
            <?php foreach ($slides as $index => [$file, $description]): ?>
                <img class="slide<?= $index === 0 ? ' is-active' : '' ?>" src="media/<?= e($file) ?>"
                     alt="<?= e($description) ?>" aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
            <?php endforeach; ?>
            <button class="carousel-arrow previous" type="button" aria-label="Предыдущий слайд" data-step="-1">‹</button>
            <button class="carousel-arrow next" type="button" aria-label="Следующий слайд" data-step="1">›</button>
        </div>
        <div class="carousel-controls">
            <div class="carousel-dots">
                <?php foreach ($slides as $index => $slide): ?>
                    <button class="carousel-dot" type="button" data-slide="<?= $index ?>"
                            aria-label="Слайд <?= $index + 1 ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"></button>
                <?php endforeach; ?>
            </div>
            <button class="carousel-pause" type="button" data-pause>Пауза</button>
        </div>
    </section>
</section>
<?php pageFooter(); ?>
