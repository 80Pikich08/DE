<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/api.php';

apiMethod('POST');
$result = registerAccount(apiBody());
if (isset($result['errors'])) {
    apiJson(['error' => $result['errors'][0], 'errors' => $result['errors']], 422);
}

apiStartSession($result['account'], 201);
