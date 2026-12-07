<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers/bootstrap.php';
require_once __DIR__ . '/helpers/requests.php';
require_once __DIR__ . '/helpers/documents.php';

$customer = requireCustomer();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

$id = positiveId($_GET['id'] ?? null);
$type = $_GET['type'] ?? null;

if ($id === 0 || !is_string($type) || !isset(REQUEST_DOCUMENT_LABELS[$type])) {
    http_response_code(404);
    pageHeader('Документ не найден');
    echo '<p>Откройте документ из карточки заявки.</p>';
    pageFooter();
    exit;
}

$request = findRequestForDocument($id, $customer);
if ($request === null) {
    http_response_code(404);
    pageHeader('Заявка не найдена');
    echo '<p>Проверьте заявку в личном кабинете.</p>';
    pageFooter();
    exit;
}

if (!isset(requestDocuments((int) $request['statysi_id'])[$type])) {
    http_response_code(403);
    pageHeader('Документ пока недоступен');
    echo '<p>Доступные документы указаны в карточке заявки.</p>';
    pageFooter();
    exit;
}

try {
    $pdf = renderRequestDocument($type, $request);
} catch (Throwable $exception) {
    error_log('PDF document: ' . $exception->getMessage());
    http_response_code(500);
    pageHeader('Ошибка подготовки документа');
    echo '<p>Не удалось сформировать PDF.</p>';
    pageFooter();
    exit;
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $type . '-' . $id . '.pdf"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo $pdf;
