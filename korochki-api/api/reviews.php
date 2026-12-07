<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/api.php';

apiMethod('POST');
$customer = apiRequireUser(false);
apiRequireCsrf();
$input = apiBody();
$result = saveRequestReview(
    $customer,
    positiveId($input['zayavka_id'] ?? null),
    inputText($input, 'komentariy'),
    positiveId($input['kolichestvo_zvezd'] ?? null)
);
if (isset($result['error'])) {
    apiJson(['error' => $result['error']], $result['status']);
}
apiJson(['data' => ['id_otziv' => $result['id']]], 201);
