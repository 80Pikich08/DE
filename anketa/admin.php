<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';

$user = $auth->requireRole('admin');
$catalogs = $changeRequests->catalogs();
$typeNames = array_column($catalogs['types'], 'name', 'id');
$statusNames = array_column($catalogs['statuses'], 'name', 'id');
$type = positiveId($_GET['type'] ?? null);
$status = positiveId($_GET['status'] ?? null);
$type = isset($typeNames[$type]) ? $type : 0;
$status = isset($statusNames[$status]) ? $status : 0;
$page = positiveId($_GET['page'] ?? null);
$focus = positiveId($_GET['focus'] ?? null);
$params = ['type' => $type, 'status' => $status, 'page' => $page];

if (isPost()) {
    requireCsrf();
    $id = positiveId($_POST['request_id'] ?? null);
    $decision = positiveId($_POST['decision'] ?? null);
    try {
        $changeRequests->decide((int) $user['id'], $id, $decision, input($_POST, 'curator_comment'));
        flash($decision === 2 ? "Заявка №$id подтверждена. Анкета обновлена." : "Заявка №$id отклонена.");
    } catch (DomainException $error) {
        flash($error->getMessage(), 'error');
    }
    redirect(pageUrl('admin.php', $params + ['focus' => $id]));
}

$listing = $changeRequests->listing($page, $type, $status);
$totals = $changeRequests->totals();
pageHeader('Заявки студентов', 'admin.php', $user);
?>
<div class="page-heading">
    <div><h1>Заявки студентов</h1><p class="muted">Панель куратора</p></div>
    <a class="button button-secondary" href="review.php">Проверить анкеты</a>
</div>

<div class="status-totals" aria-label="Количество заявок по статусам">
    <?php foreach ($catalogs['statuses'] as $item): ?>
        <a href="<?= e(pageUrl('admin.php', ['type' => $type, 'status' => $item['id']])) ?>" class="panel status-total<?= $status === (int) $item['id'] ? ' selected' : '' ?>">
            <span class="status <?= e($item['code']) ?>"><?= e($item['name']) ?></span>
            <strong><?= (int) ($totals[$item['id']] ?? 0) ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel filter-panel" aria-label="Фильтры заявок">
    <form method="get" action="admin.php" class="filter-form">
        <div class="form-field">
            <label for="type">Раздел</label>
            <select id="type" name="type" class="form-select">
                <option value="0">Все разделы</option>
                <?php foreach ($typeNames as $id => $name): ?><option value="<?= (int) $id ?>"<?= (int) $id === $type ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="status">Статус</label>
            <select id="status" name="status" class="form-select">
                <option value="0">Все статусы</option>
                <?php foreach ($statusNames as $id => $name): ?><option value="<?= (int) $id ?>"<?= (int) $id === $status ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
            </select>
        </div>
        <button class="button" type="submit">Показать</button>
        <?php if ($type || $status): ?><a class="button button-secondary" href="admin.php">Сбросить</a><?php endif; ?>
    </form>
</section>

<section class="admin-list" aria-label="Список заявок">
    <?php if ($listing['rows'] === []): ?>
        <p class="empty-state">Заявок по выбранным фильтрам нет.</p>
    <?php else: ?>
        <p class="results-count"><?= (int) $listing['total'] ?> в списке</p>
        <?php foreach ($listing['rows'] as $row): ?>
            <?php $id = (int) $row['id']; ?>
            <details class="admin-request panel"<?= $focus === $id ? ' open' : '' ?>>
                <summary>
                    <span class="request-id">№<?= $id ?></span>
                    <span class="request-student"><strong><?= e($row['full_name']) ?></strong><small><?= e($row['group_name'] ?? 'Группа не указана') ?></small></span>
                    <span class="request-type"><strong><?= e($row['type_name']) ?></strong><small><?= e(displayDate($row['created_at'], true)) ?></small></span>
                    <span class="status <?= e($row['status_code']) ?>"><?= e($row['status_name']) ?></span>
                </summary>
                <div class="details-body">
                    <?php requestDetails($row); ?>
                    <a class="text-link" href="<?= e(pageUrl('review.php', ['student' => $row['user_id']])) ?>">Открыть анкету студента</a>
                    <?php if ((int) $row['status_id'] === 1): ?>
                        <form method="post" action="<?= e(pageUrl('admin.php', $params)) ?>" class="form-stack">
                            <?php csrfField(); ?>
                            <input type="hidden" name="request_id" value="<?= $id ?>">
                            <?php field('curator_comment', ['label' => 'Комментарий куратора', 'type' => 'textarea', 'max' => 500, 'optional' => true], [], [], 'request-' . $id); ?>
                            <div class="actions">
                                <button class="button" type="submit" name="decision" value="2">Подтвердить</button>
                                <button class="button button-danger" type="submit" name="decision" value="3">Отклонить</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php pagination('admin.php', $listing, ['type' => $type, 'status' => $status]); ?>
</section>
<?php pageFooter(); ?>
