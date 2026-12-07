<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$user = $auth->requireRole('student');
$student = (int) $user['id'];
$code = selectedSection() ?: 'personal';
$action = pageUrl('dashboard.php', ['section' => $code]);
$errors = [];
$submitted = [];

if (isPost()) {
    requireCsrf();
    try {
        if (input($_POST, 'action') === 'comment') {
            $questionnaire->comment($student, $code, input($_POST, 'student_comment'));
            flash('Комментарий сохранён.');
            redirect($action . '#section');
        }
        $submitted = formValues(array_keys(Questionnaire::SECTIONS[$code]['fields']));
        $errors = $questionnaire->save($student, $code, $submitted);
        if ($errors === []) {
            flash('Раздел сохранён.');
            redirect($action . '#section');
        }
    } catch (DomainException $error) {
        $errors['form'] = $error->getMessage();
    }
}

$sections = $questionnaire->summary($student);
$section = $sections[$code];
$complete = count(array_filter($sections, static fn (array $part) => $part['complete']));
$progress = (int) round($complete / count($sections) * 100);
$reviewed = count(array_filter($sections, static fn (array $part) => $part['review'] !== null));
pageHeader('Моя анкета', 'dashboard.php', $user);
?>
<div class="page-heading">
    <div><h1>Моя анкета</h1><p class="muted"><?= e($user['full_name']) ?></p></div>
    <a class="button" href="change_request.php">Подать заявку <span class="action-arrow" aria-hidden="true"></span></a>
</div>

<section class="progress-panel" aria-labelledby="progress-heading">
    <div class="progress-summary">
        <div><h2 id="progress-heading">Заполнение анкеты</h2><p>Готово <?= $complete ?> из <?= count($sections) ?> разделов · проверено <?= $reviewed ?></p></div>
        <strong><?= $progress ?>%</strong>
    </div>
    <progress max="100" value="<?= $progress ?>" aria-label="Прогресс заполнения"><?= $progress ?>%</progress>
</section>

<div class="profile-layout">
    <nav class="section-nav" aria-label="Разделы анкеты">
        <?php foreach ($sections as $key => $part): ?>
            <a class="section-item<?= $key === $code ? ' selected' : '' ?>" href="<?= e(pageUrl('dashboard.php', ['section' => $key])) ?>#section"<?= $key === $code ? ' aria-current="page"' : '' ?>>
                <span><strong><?= e($part['name']) ?></strong><small><?= e($part['description']) ?></small></span>
                <span class="status <?= e($part['status']) ?>"><?= e(statusText($part['status'])) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <section id="section" class="panel section-panel">
        <div class="section-heading">
            <h2><?= e($section['name']) ?></h2>
            <span class="status <?= e($section['status']) ?>"><?= e(statusText($section['status'])) ?></span>
        </div>
        <?php formError($errors['form'] ?? ''); ?>
        <?php if ($section['review'] !== null): ?>
            <?php profileFields($section, $user); ?>
            <?php if ($section['review']['curator_comment']): ?>
                <div class="comment-panel"><strong>Комментарий куратора</strong><p><?= e($section['review']['curator_comment']) ?></p></div>
            <?php endif; ?>
            <form method="post" action="<?= e($action) ?>#section" class="form-stack" novalidate>
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="comment">
                <?php field('student_comment', ['label' => 'Ваш комментарий по разделу', 'type' => 'textarea', 'max' => 500], [
                    'student_comment' => isPost() ? input($_POST, 'student_comment') : $section['review']['student_comment'],
                ]); ?>
                <button class="button button-secondary" type="submit">Сохранить комментарий</button>
            </form>
        <?php else: ?>
            <?php if ($code === 'personal'): ?>
                <p class="profile-contact"><?= e($user['email']) ?> <span>·</span> <?= e($user['phone']) ?></p>
            <?php endif; ?>
            <form method="post" action="<?= e($action) ?>#section" class="form-stack" novalidate>
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="save">
                <?php foreach ($section['fields'] as $key => $rules): ?>
                    <?php field($key, $rules, $submitted + $section['values'], $errors); ?>
                <?php endforeach; ?>
                <button class="button" type="submit">Сохранить раздел</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php pageFooter(); ?>
