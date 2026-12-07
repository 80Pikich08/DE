<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/bootstrap.php';
require_once __DIR__ . '/helpers/requests.php';

requireAdmin();
$filters = requestFilters(true);
$page = positiveId($_GET['page'] ?? null);
$catalogs = requestCatalogs();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $id = positiveId($_POST['zayavka_id'] ?? null);
    $status = positiveId($_POST['statysi_id'] ?? null);
    if ($id === 0 || !validRequestStatus($status, $catalogs['status'])) {
        flash('Выберите допустимый статус заявки', 'error');
    } else {
        $changed = setRequestStatus($id, $status);
        flash($changed ? 'Статус обновлён' : 'Заявок с изменённым статусом нет');
    }
    redirect(requestUrl('admin.php', $filters, $page));
}

$result = requestsPage($filters, $page);
pageHeader('Панель администратора', 'admin.php');
?>
<div class="page-heading">
    <h1>Панель администратора</h1>
</div>
<div class="filter-box">
    <form class="filter-form" method="post" action="admin_csv.php"
          enctype="multipart/form-data"
          onsubmit="return confirm('Заменить все заявки и отзывы данными из CSV?');">
        <?php csrfField(); ?>

        <a class="button button-small" href="admin_csv.php">Экспорт CSV</a>

        <div class="field">
            <label for="csv-file">CSV с заявками</label>
            <input type="file" id="csv-file" name="csv_file" accept=".csv,text/csv" required>
        </div>

        <button type="submit" class="button button-small">Импорт CSV</button>
    </form>
</div>
<?php requestFilterForm('admin.php', $filters, $catalogs); ?>

<?php if ($result['rows'] === []): ?>
    <p class="empty-state">Заявок по выбранным условиям нет.</p>
<?php else: ?>
    <div class="table-panel">
        <table class="request-table" aria-label="Заявки пользователей">
            <thead>
                <tr>
                    <th scope="col">№</th>
                    <th scope="col">Пользователь</th>
                    <th scope="col">Курс</th>
                    <th scope="col">Начало и оплата</th>
                    <th scope="col">Статус</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['rows'] as $request): ?>
                    <?php $id = (int) $request['id_zayavki']; $status = (int) $request['statysi_id']; ?>
                    <tr class="status-<?= $status ?>">
                        <td data-label="Заявка">№<?= $id ?></td>
                        <td data-label="Пользователь">
                            <strong><?= e($request['fio']) ?></strong>
                            <span class="table-detail"><?= e($request['telefon']) ?></span>
                            <span class="table-detail"><?= e($request['pochta']) ?></span>
                        </td>
                        <td data-label="Курс">
                            <?= e($request['nazvanie_kursa']) ?>
                            <?php if ($request['kommentariy'] !== ''): ?>
                                <span class="table-detail"><?= e($request['kommentariy']) ?></span>
                            <?php endif; ?>
                            <?php if ($request['otziv_id'] !== null): ?>
                                <details class="table-review">
                                    <summary>Отзыв · <?= (int) $request['kolichestvo_zvezd'] ?> из 5</summary>
                                    <p><?= e($request['komentariy']) ?></p>
                                </details>
                            <?php endif; ?>
                        </td>
                        <td data-label="Начало и оплата">
                            <?= e(displayDate($request['data_nach'])) ?>
                            <span class="table-detail"><?= e($request['sposob_oplati']) ?></span>
                        </td>
                        <td data-label="Статус">
                            <span class="status-pill"><?= e($request['nazvanie_status']) ?></span>
                            <form method="post" action="<?= e(requestUrl('admin.php', $filters, $result['page'])) ?>" class="status-form">
                                <?php csrfField(); ?>
                                <input type="hidden" name="zayavka_id" value="<?= $id ?>">
                                <label for="status-<?= $id ?>" class="sr-only">Новый статус заявки №<?= $id ?></label>
                                <select id="status-<?= $id ?>" name="statysi_id" required>
                                    <?php catalogOptions($catalogs['status'], $status); ?>
                                </select>
                                <button type="submit" class="button button-outline button-small">Сохранить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php pagination('admin.php', $filters, $result['page'], $result['pages']); ?>
<?php endif; ?>
<?php pageFooter(); ?>

