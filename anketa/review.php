<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$user = $auth->requireRole('admin');
$studentId = positiveId($_GET['student'] ?? null);
$student = $studentId ? $questionnaire->student($studentId) : null;
if ($studentId && $student === null) {
    http_response_code(404);
    pageHeader('Анкета не найдена', 'review.php', $user);
    echo '<div class="page-heading"><h1>Анкета не найдена</h1><a class="button" href="review.php">К списку</a></div>';
    pageFooter();
    exit;
}

$code = selectedSection();
if ($student && isPost()) {
    requireCsrf();
    $code = input($_POST, 'section');
    if (isset(Questionnaire::SECTIONS[$code])) {
        try {
            $questionnaire->review((int) $user['id'], $studentId, $code, input($_POST, 'curator_comment'));
            flash('Раздел отмечен как «Проверено».');
        } catch (DomainException $error) {
            flash($error->getMessage(), 'error');
        }
    } else {
        flash('Выберите раздел анкеты.', 'error');
        $code = '';
    }
    redirect(pageUrl('review.php', ['student' => $studentId, 'section' => $code]));
}

pageHeader('Анкеты студентов', 'review.php', $user);
if (!$student):
    $search = mb_substr(input($_GET, 'q'), 0, 100);
    $list = $questionnaire->students($search, positiveId($_GET['page'] ?? null));
    ?>
    <div class="page-heading"><div><h1>Анкеты студентов</h1><p class="muted">Проверка заполненных разделов</p></div></div>
    <section class="panel filter-panel" aria-label="Поиск студента">
        <form class="filter-form student-filter" method="get" action="review.php">
            <?php field('q', ['label' => 'ФИО или учебная группа', 'type' => 'search', 'max' => 100, 'optional' => true], ['q' => $search]); ?>
            <button class="button" type="submit">Найти</button>
        </form>
    </section>
    <section class="students-list" aria-label="Список студентов">
        <?php if (!$list['rows']): ?><p class="empty-state">Студенты не найдены.</p><?php endif; ?>
        <?php foreach ($list['rows'] as $row): ?>
            <a class="panel student-item" href="<?= e(pageUrl('review.php', ['student' => $row['id']])) ?>">
                <span><strong><?= e($row['full_name']) ?></strong><small><?= e($row['group_name'] ?? $row['login']) ?></small></span>
                <span class="status filled">Проверено <?= (int) $row['checked'] ?> из <?= count(Questionnaire::SECTIONS) ?></span>
                <span class="item-arrow action-arrow" aria-hidden="true"></span>
            </a>
        <?php endforeach; ?>
        <?php pagination('review.php', $list, ['q' => $search]); ?>
    </section>
<?php else: ?>
    <?php $sections = $questionnaire->summary($studentId); ?>
    <div class="page-heading">
        <div><h1><?= e($student['full_name']) ?></h1><p class="muted"><?= e($student['group_name'] ?? 'Анкета студента') ?></p></div>
        <a class="button button-secondary" href="review.php">К списку анкет</a>
    </div>
    <div class="review-grid">
        <?php foreach ($sections as $key => $section): ?>
            <details class="panel review-item"<?= $key === $code || ($code === '' && $key === 'personal') ? ' open' : '' ?>>
                <summary><strong><?= e($section['name']) ?></strong><span class="status <?= e($section['status']) ?>"><?= e(statusText($section['status'])) ?></span></summary>
                <div class="details-body">
                    <?php profileFields($section, $student); ?>
                    <?php if ($section['complete']): ?>
                        <?php if ($section['review']['student_comment'] ?? null): ?>
                            <div class="comment-panel"><strong>Комментарий студента</strong><p><?= e($section['review']['student_comment']) ?></p></div>
                        <?php endif; ?>
                        <form method="post" action="<?= e(pageUrl('review.php', ['student' => $studentId])) ?>" class="form-stack">
                            <?php csrfField(); ?>
                            <input type="hidden" name="section" value="<?= e($key) ?>">
                            <?php field('curator_comment', ['label' => 'Комментарий куратора', 'type' => 'textarea', 'max' => 500, 'optional' => true],
                                ['curator_comment' => $section['review']['curator_comment'] ?? ''], [], $key); ?>
                            <button class="button" type="submit"><?= $section['review'] ? 'Сохранить проверку' : 'Отметить «Проверено»' ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php pageFooter(); ?>
