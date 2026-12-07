<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/api.php';

apiMethod('POST');
apiRequireUser();
apiRequireCsrf();
signOut();
apiJson(['data' => ['logged_out' => true]]);
