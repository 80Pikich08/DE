<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/bootstrap.php';
require_once __DIR__ . '/helpers/requests.php';
require_once __DIR__ . '/helpers/documents.php';

$customer = requireCustomer();
$filters = requestFilters(false);
$catalogs = requestCatalogs();
$result = requestsPage($filters, positiveId($_GET['page'] ?? null), $customer);

pageHeader('Мои заявки', 'dashboard.php');
?>
<div class="page-heading">
    <h1>Мои заявки</h1>
    <a class="button" href="add_request.php">Добавить заявку</a>
</div>
<?php requestFilterForm('dashboard.php', $filters, $catalogs); ?>

<?php if ($result['rows'] === []): ?>
    <p class="empty-state">Заявок пока нет.</p>
<?php else: ?>
    <section class="request-grid" aria-label="Список заявок">
        <?php foreach ($result['rows'] as $request): ?>
            <?php $id = (int) $request['id_zayavki']; $status = (int) $request['statysi_id']; ?>
            <article class="request-card status-<?= $status ?>">
                <div class="request-meta">
                    <span>Заявка №<?= $id ?></span>
                    <span class="status-pill"><?= e($request['nazvanie_status']) ?></span>
                </div>
                <h2><?= e($request['nazvanie_kursa']) ?></h2>
                <dl>
                    <div><dt>Начало обучения</dt><dd><?= e(displayDate($request['data_nach'])) ?></dd></div>
                    <div><dt>Способ оплаты</dt><dd><?= e($request['sposob_oplati']) ?></dd></div>
                </dl>
                <?php if ($request['kommentariy'] !== ''): ?>
                    <p class="request-comment"><?= e($request['kommentariy']) ?></p>
                <?php endif; ?>
                <?php $documents = requestDocuments($status); ?>
                <?php if ($documents !== []): ?>
                    <div class="request-documents" role="group" aria-label="Документы по заявке №<?= $id ?>">
                        <?php foreach ($documents as $type => $label): ?>
                            <?php $url = 'download_document.php?' . http_build_query([
                                'id' => $id,
                                'type' => $type,
                            ]); ?>
                            <a class="button button-small button-outline" href="<?= e($url) ?>">
                                <?= e($label) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($request['otziv_id'] !== null): ?>
                    <div class="saved-review">
                        <strong>Ваш отзыв · <?= (int) $request['kolichestvo_zvezd'] ?> из 5</strong>
                        <p><?= e($request['komentariy']) ?></p>
                    </div>
                <?php elseif ($status === 3): ?>
                    <details class="review-box">
                        <summary>Оставить отзыв</summary>
                        <form method="post" action="<?= e(requestUrl('otziv.php', $filters, $result['page'])) ?>">
                            <?php csrfField(); ?>
                            <input type="hidden" name="zayavka_id" value="<?= $id ?>">
                            <label for="rating-<?= $id ?>">Оценка</label>
                            <select id="rating-<?= $id ?>" name="kolichestvo_zvezd" required>
                                <option value="">Выберите оценку</option>
                                <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                                    <option value="<?= $rating ?>"><?= $rating ?> из 5</option>
                                <?php endfor; ?>
                            </select>
                            <label for="review-<?= $id ?>">Отзыв</label>
                            <textarea id="review-<?= $id ?>" name="komentariy" rows="3" required maxlength="255"></textarea>
                            <button type="submit" class="button button-small">Сохранить отзыв</button>
                        </form>
                    </details>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
    <?php pagination('dashboard.php', $filters, $result['page'], $result['pages']); ?>
<?php endif; ?>
<?php pageFooter(); ?>

