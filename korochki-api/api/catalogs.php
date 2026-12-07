<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/api.php';

apiMethod('GET');
apiRequireUser();
apiJson(['data' => requestCatalogs()]);
