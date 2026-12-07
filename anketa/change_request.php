<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$user = $auth->requireRole('student');
$student = (int) $user['id'];
$types = $changeRequests->catalogs()['types'];
$values = formValues(['document_type_id', 'old_value', 'new_value', 'reason']);
$errors = [];
$hints = [
    'snils' => 'Введите 11 цифр СНИЛС.',
    'passport_details' => 'Укажите серию и номер, дату выдачи, кем выдан и код подразделения.',
    'diagnosis' => 'Введите новое значение или «Нет».',
    'disability_group' => 'Укажите «Нет», I, II, III или «Ребёнок-инвалид».',
    'oms_number' => 'Введите 16 цифр полиса.',
];

if (isPost()) {
    if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > ChangeRequests::MAX_FILE_BYTES) {
        $errors['proof'] = 'Загрузите файл размером до 10 МБ.';
    } else {
        requireCsrf();
        try {
            $file = is_array($_FILES['proof'] ?? null) ? $_FILES['proof'] : [];
            $errors = $changeRequests->submit($student, $values, $file, $types);
            if ($errors === []) {
                flash('Заявка отправлена куратору.');
                redirect('change_request.php');
            }
        } catch (DomainException $error) {
            $errors['form'] = $error->getMessage();
        }
    }
}

$history = $changeRequests->listing(positiveId($_GET['page'] ?? null), student: $student);
pageHeader('Заявки на изменение', 'change_request.php', $user);
?>
<div class="page-heading">
    <div><h1>Заявки на изменение</h1><p class="muted">Изменения в анкете подтверждает куратор.</p></div>
</div>
<div class="change-layout">
    <section class="panel section-panel">
        <h2>Новая заявка</h2>
        <?php formError($errors['form'] ?? ''); ?>
        <form method="post" action="change_request.php" enctype="multipart/form-data" class="form-stack" novalidate>
            <?php csrfField(); ?>
            <div class="form-field">
                <label for="document_type_id">Раздел анкеты</label>
                <select id="document_type_id" name="document_type_id" class="form-select" aria-describedby="document-type-hint<?= isset($errors['document_type_id']) ? ' document-type-error' : '' ?>"<?= isset($errors['document_type_id']) ? ' aria-invalid="true"' : '' ?> required>
                    <option value="">Выберите раздел</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= (int) $type['id'] ?>" data-hint="<?= e($hints[$type['field_name']] ?? '') ?>"<?= (string) $type['id'] === $values['document_type_id'] ? ' selected' : '' ?>><?= e($type['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-hint" id="document-type-hint" hidden></small>
                <?php if (isset($errors['document_type_id'])): ?><p id="document-type-error" class="field-error"><?= e($errors['document_type_id']) ?></p><?php endif; ?>
            </div>
            <?php field('old_value', ['label' => 'Старые данные', 'type' => 'textarea', 'max' => 900, 'hint' => 'Если значения в анкете нет, напишите «Нет данных».'], $values, $errors); ?>
            <?php field('new_value', ['label' => 'Новые данные', 'type' => 'textarea', 'max' => 900], $values, $errors); ?>
            <?php field('reason', ['label' => 'Причина изменения', 'type' => 'textarea', 'max' => 1000], $values, $errors); ?>
            <div class="form-field">
                <label for="proof">Подтверждающий документ</label>
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= ChangeRequests::MAX_FILE_BYTES ?>">
                <input id="proof" name="proof" class="form-control" type="file" accept=".pdf,.jpg,.jpeg,application/pdf,image/jpeg"
                       aria-describedby="proof-hint<?= isset($errors['proof']) ? ' proof-error' : '' ?>"<?= isset($errors['proof']) ? ' aria-invalid="true"' : '' ?> required>
                <small id="proof-hint" class="field-hint">PDF или JPG, до 10 МБ</small>
                <?php if (isset($errors['proof'])): ?><p id="proof-error" class="field-error"><?= e($errors['proof']) ?></p><?php endif; ?>
            </div>
            <button class="button" type="submit">Отправить</button>
        </form>
    </section>

    <section class="history" aria-labelledby="history-heading">
        <h2 id="history-heading">Мои заявки</h2>
        <?php if (!$history['rows']): ?>
            <p class="empty-state">Пока нет отправленных заявок.</p>
        <?php endif; ?>
        <?php foreach ($history['rows'] as $row): ?>
            <details class="history-item panel">
                <summary>
                    <span><strong><?= e($row['type_name']) ?></strong><small>№<?= (int) $row['id'] ?> · <?= e(displayDate($row['created_at'], true)) ?></small></span>
                    <span class="status <?= e($row['status_code']) ?>"><?= e($row['status_name']) ?></span>
                </summary>
                <div class="details-body"><?php requestDetails($row); ?></div>
            </details>
        <?php endforeach; ?>
        <?php pagination('change_request.php', $history); ?>
    </section>
</div>
<?php pageFooter(); ?>
