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
    $course = positiveId($_POST['kursi_id'] ?? null);
    $payment = positiveId($_POST['oplati_id'] ?? null);
    $date = postText('data_nach');
    $comment = postText('kommentariy');

    if ($course === 0 || $payment === 0 || $date === '') {
        $errors[] = 'Заполните все поля';
    } else {
        if (!in_array($course, array_column($catalogs['kurs'], 'id'), false)) {
            $errors[] = 'Выберите курс из списка';
        }
        if (!in_array($payment, array_column($catalogs['oplata'], 'id'), false)) {
            $errors[] = 'Выберите способ оплаты из списка';
        }
        $validDate = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date) === 1
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        if ($validDate === false || $validDate->format('Y-m-d') !== $date || $date < $today) {
            $errors[] = 'Выберите корректную дату начала обучения';
        }
        if (mb_strlen($comment, 'UTF-8') > 500) {
            $errors[] = 'Комментарий должен содержать не более 500 символов';
        }
    }

    if ($errors === []) {
        $insert = db()->prepare(
            'INSERT INTO zayavki (kursi_id, data_nach, kommentariy, oplati_id, statysi_id, polzovateli_id)
             VALUES (?, ?, ?, ?, 1, ?)'
        );
        $insert->execute([$course, $date, $comment, $payment, $customer]);
        flash('Заявка отправлена');
        redirect('dashboard.php');
    }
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

