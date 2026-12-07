<?php
declare(strict_types=1);

function pageHeader(string $title, string $active, ?array $user = null): void
{
    $links = match ($user['role'] ?? 'guest') {
        'student' => ['dashboard.php' => 'Анкета', 'change_request.php' => 'Заявки'],
        'admin' => ['admin.php' => 'Заявки', 'review.php' => 'Анкеты студентов'],
        default => ['index.php' => 'Главная', 'login.php' => 'Вход', 'register.php' => 'Регистрация'],
    };
    $notice = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    ?>
    <!doctype html>
    <html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f5f5ed">
        <title><?= e($title) ?> · Анкета студента</title>
        <link rel="stylesheet" href="vendor/bootstrap/bootstrap.min.css">
        <link rel="stylesheet" href="css/style.css">
        <script src="vendor/bootstrap/bootstrap.bundle.min.js" defer></script>
        <script src="js/app.js" defer></script>
    </head>
    <body>
    <a class="skip-link" href="#content">К содержанию</a>
    <header class="site-header">
        <div class="page-width site-bar">
            <a class="brand" href="index.php">
                <span class="brand-mark" aria-hidden="true"></span>
                <span>Анкета студента</span>
            </a>
            <button class="menu-button" type="button" aria-label="Меню" aria-controls="site-nav" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <nav id="site-nav" class="site-nav" aria-label="Основная навигация">
                <?php foreach ($links as $url => $label): ?>
                    <a href="<?= e($url) ?>"<?= $active === $url ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
                <?php if ($user): ?>
                    <form action="logout.php" method="post" class="nav-logout">
                        <?php csrfField(); ?>
                        <button class="nav-logout-button" type="submit">Выйти</button>
                    </form>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main id="content" class="page-width">
        <?php if ($notice): ?>
            <div class="notice notice-<?= e($notice['kind']) ?>" role="<?= $notice['kind'] === 'error' ? 'alert' : 'status' ?>">
                <span><?= e($notice['text']) ?></span>
                <button type="button" class="notice-dismiss" aria-label="Закрыть сообщение">×</button>
            </div>
        <?php endif;
}

function pageFooter(): void
{
    ?>
    </main>
    <footer class="site-footer">
        <div class="page-width footer-bar">
            <span>Анкета студента</span>
            <span>Портал техникума</span>
        </div>
    </footer>
    </body>
    </html>
    <?php
}

function field(string $name, array $rules, array $values, array $errors = [], string $prefix = ''): void
{
    $type = $rules['type'] ?? 'text';
    $hint = $rules['hint'] ?? '';
    $error = $errors[$name] ?? '';
    $value = $type === 'password' ? '' : ($values[$name] ?? '');
    $id = $prefix !== '' ? $prefix . '-' . $name : $name;
    $description = trim(($hint !== '' ? $id . '-hint' : '') . ' ' . ($error !== '' ? $id . '-error' : ''));
    $attributes = ' id="' . e($id) . '" name="' . e($name) . '"';
    $attributes .= $description !== '' ? ' aria-describedby="' . e($description) . '"' : '';
    $attributes .= $error !== '' ? ' aria-invalid="true"' : '';
    $attributes .= ($rules['optional'] ?? false) ? '' : ' required';
    $attributes .= isset($rules['max']) ? ' maxlength="' . (int) $rules['max'] . '"' : '';
    $attributes .= isset($rules['autocomplete']) ? ' autocomplete="' . e($rules['autocomplete']) . '"' : '';
    ?>
    <div class="form-field">
        <label for="<?= e($id) ?>"><?= e($rules['label']) ?></label>
        <?php if (isset($rules['options'])): ?>
            <select class="form-select"<?= $attributes ?>>
                <option value="">Выберите значение</option>
                <?php foreach ($rules['options'] as $option): ?>
                    <option value="<?= e($option) ?>"<?= $value === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif ($type === 'textarea'): ?>
            <textarea class="form-control"<?= $attributes ?> rows="3"><?= e($value) ?></textarea>
        <?php else: ?>
            <input class="form-control" type="<?= e($type) ?>"<?= $attributes ?> value="<?= e($value) ?>"
                <?= isset($rules['digits']) ? ' inputmode="numeric"' : '' ?>
                <?= $type === 'tel' ? ' data-phone-mask placeholder="8(900)123-45-67"' : '' ?>>
        <?php endif; ?>
        <?php if ($hint !== ''): ?><small id="<?= e($id) ?>-hint" class="field-hint"><?= e($hint) ?></small><?php endif; ?>
        <?php if ($error !== ''): ?><p class="field-error" id="<?= e($id) ?>-error"><?= e($error) ?></p><?php endif; ?>
    </div>
    <?php
}

function formError(string $message): void
{
    if ($message !== '') {
        echo '<p class="form-error" role="alert">' . e($message) . '</p>';
    }
}

function pagination(string $path, array $results, array $params = []): void
{
    if ($results['pages'] <= 1) {
        return;
    }
    $current = $results['page'];
    $last = $results['pages'];
    ?>
    <nav class="pager" aria-label="Страницы списка">
        <?php if ($current > 1): ?>
            <a class="button button-secondary button-small" rel="prev" href="<?= e(pageUrl($path, $params + ['page' => $current - 1])) ?>">Назад</a>
        <?php endif; ?>
        <span aria-current="page">Страница <?= $current ?> из <?= $last ?></span>
        <?php if ($current < $last): ?>
            <a class="button button-secondary button-small" rel="next" href="<?= e(pageUrl($path, $params + ['page' => $current + 1])) ?>">Далее</a>
        <?php endif; ?>
    </nav>
    <?php
}

function profileFields(array $section, array $student): void
{
    ?>
    <dl class="data-list">
        <?php if ($section['id'] === 1): ?>
            <div><dt>ФИО</dt><dd><?= e($student['full_name']) ?></dd></div>
            <div><dt>Телефон</dt><dd><?= e($student['phone']) ?></dd></div>
            <div><dt>Электронная почта</dt><dd><?= e($student['email']) ?></dd></div>
        <?php endif; ?>
        <?php foreach ($section['fields'] as $key => $rules): ?>
            <?php $value = $section['values'][$key] ?? ''; ?>
            <div>
                <dt><?= e($rules['label']) ?></dt>
                <dd><?= e(($rules['type'] ?? '') === 'date' ? displayDate($value) : ($value !== '' ? $value : '—')) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <?php
}

function requestDetails(array $row): void
{
    ?>
    <dl class="data-list request-values">
        <div><dt>Старые данные</dt><dd><?= e($row['old_value']) ?></dd></div>
        <div><dt>Новые данные</dt><dd><?= e($row['new_value']) ?></dd></div>
        <div><dt>Причина изменения</dt><dd><?= e($row['reason']) ?></dd></div>
        <?php if ($row['curator_comment'] !== null): ?>
            <div><dt>Комментарий куратора</dt><dd><?= e($row['curator_comment']) ?></dd></div>
        <?php endif; ?>
    </dl>
    <a class="document-link" href="download.php?id=<?= (int) $row['id'] ?>">Скачать подтверждение · <?= e($row['original_name']) ?></a>
    <?php
}
