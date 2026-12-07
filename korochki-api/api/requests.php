<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/api.php';

$method = apiMethod('GET', 'POST', 'PATCH');
if ($method === 'GET') {
    $user = apiRequireUser();
    $admin = isAdmin();
    $page = requestsPage(requestFilters($admin), positiveId($_GET['page'] ?? null), $admin ? null : $user);
    apiJson([
        'data' => $page['rows'],
        'pagination' => ['page' => $page['page'], 'pages' => $page['pages']],
    ]);
}

if ($method === 'POST') {
    $user = apiRequireUser(false);
    apiRequireCsrf();
    $fields = requestFields(apiBody());
    $result = createCourseRequest($user, $fields, requestCatalogs(), date('Y-m-d'));
    if (isset($result['errors'])) {
        apiJson(['error' => $result['errors'][0], 'errors' => $result['errors']], 422);
    }
    apiJson(['data' => ['id_zayavki' => $result['id'], 'statysi_id' => 1]], 201);
}

apiRequireUser(true);
apiRequireCsrf();
$input = apiBody();
$id = positiveId($_GET['id'] ?? null);
$status = positiveId($input['statysi_id'] ?? null);
$catalogs = requestCatalogs();
if ($id === 0 || !validRequestStatus($status, $catalogs['status'])) {
    apiJson(['error' => 'Укажите ID заявки и допустимый статус'], 422);
}

$changed = setRequestStatus($id, $status);
if ($changed === null) {
    apiJson(['error' => 'Заявка не найдена'], 404);
}
apiJson(['data' => ['id_zayavki' => $id, 'statysi_id' => $status, 'changed' => $changed]]);
