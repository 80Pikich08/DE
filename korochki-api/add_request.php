<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/bootstrap.php';
require_once __DIR__ . '/helpers/requests.php';

$customer = requireCustomer();
$catalogs = requestCatalogs();
$errors = [];
$course = $payment = 0;
$date = $comment = '';
$today = date('Y-m-d');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $fields = requestFields($_POST);
    ['course' => $course, 'payment' => $payment, 'date' => $date, 'comment' => $comment] = $fields;
    $result = createCourseRequest($customer, $fields, $catalogs, $today);
    if (isset($result['id'])) {
        flash('Заявка отправлена');
        redirect('dashboard.php');
    }
    $errors = $result['errors'];
}

pageHeader('Новая заявка', 'add_request.php');
?>
<section class="form-card">
    <h1>Новая заявка</h1>
    <?php formErrors($errors); ?>
    <form method="post" action="add_request.php" novalidate>
        <?php csrfField(); ?>
        <label for="course">Наименование курса</label>
        <select id="course" name="kursi_id" required>
            <option value="">Выберите курс</option>
            <?php catalogOptions($catalogs['kurs'], $course); ?>
        </select>

        <label for="payment">Способ оплаты</label>
        <select id="payment" name="oplati_id" required>
            <option value="">Выберите способ оплаты</option>
            <?php catalogOptions($catalogs['oplata'], $payment); ?>
        </select>

        <label for="date">Дата начала обучения</label>
        <input id="date" name="data_nach" type="date" min="<?= e($today) ?>" required value="<?= e($date) ?>">

        <label for="comment">Комментарий <span class="muted">(необязательно)</span></label>
        <textarea id="comment" name="kommentariy" rows="3" maxlength="500"><?= e($comment) ?></textarea>

        <button class="button full-width" type="submit">Отправить заявку</button>
    </form>
</section>
<?php pageFooter(); ?>
