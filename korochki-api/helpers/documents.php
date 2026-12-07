<?php
declare(strict_types=1);

const REQUEST_DOCUMENT_LABELS = [
    'receipt' => 'Квитанция',
    'contract' => 'Договор',
    'certificate' => 'Сертификат',
];

function requestDocuments(int $status): array
{
    return match ($status) {
        1 => ['receipt' => REQUEST_DOCUMENT_LABELS['receipt']],
        2 => [
            'receipt' => REQUEST_DOCUMENT_LABELS['receipt'],
            'contract' => REQUEST_DOCUMENT_LABELS['contract'],
        ],
        3 => REQUEST_DOCUMENT_LABELS,
        default => [],
    };
}

function findRequestForDocument(int $id, int $customer): ?array
{
    $statement = db()->prepare(
        'SELECT z.id_zayavki, z.data_nach, z.statysi_id,
                p.fio, k.nazvanie_kursa, o.sposob_oplati
         FROM zayavki z
         JOIN polzovateli p ON p.id_polzovateli = z.polzovateli_id
         JOIN kursi k ON k.id_kursi = z.kursi_id
         JOIN oplati o ON o.id_oplati = z.oplati_id
         WHERE z.id_zayavki = ? AND z.polzovateli_id = ?'
    );
    $statement->execute([$id, $customer]);
    $request = $statement->fetch();
    return $request === false ? null : $request;
}

function renderRequestDocument(string $type, array $request): string
{
    if (!extension_loaded('curl')) {
        throw new RuntimeException('Для TCPDF требуется расширение PHP curl.');
    }
    require_once __DIR__ . '/../vendor/tcpdf/tcpdf.php';

    $template = match ($type) {
        'receipt' => 'receipt.php',
        'contract' => 'contract.php',
        'certificate' => 'certificate.php',
    };
    $document = require __DIR__ . '/../templates/documents/' . $template;

    $certificate = $type === 'certificate';
    $align = $certificate ? 'C' : 'L';
    $accent = $certificate ? [151, 98, 30] : [89, 39, 85];

    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->setFontSubsetting(true);
    $pdf->SetCreator('Корочки.есть');
    $pdf->SetTitle($document['title']);
    $pdf->SetMargins(23, 25, 23);
    $pdf->SetAutoPageBreak(true, 22);
    $pdf->AddPage();

    $pdf->SetFillColor(...$accent);
    $pdf->Rect(0, 0, 210, 5, 'F');
    if ($certificate) {
        $pdf->SetDrawColor(...$accent);
        $pdf->SetLineWidth(0.55);
        $pdf->Rect(11, 12, 188, 273, 'D');
    }

    $pdf->SetTextColor(...$accent);
    $pdf->SetFont('dejavusans', 'B', 11);
    $pdf->MultiCell(0, 6, 'Корочки.есть', 0, $align);
    $pdf->Ln(7);

    $pdf->SetTextColor(44, 35, 47);
    $pdf->SetFont('dejavusans', 'B', $certificate ? 25 : 22);
    $pdf->MultiCell(0, 11, $document['title'], 0, $align);
    $pdf->Ln(3);

    $formedAt = new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul'));
    $pdf->SetTextColor(99, 88, 104);
    $pdf->SetFont('dejavusans', '', 10);
    $pdf->MultiCell(
        0,
        6,
        'Заявка №' . $request['id_zayavki'] . ' · Сформировано ' . $formedAt->format('d.m.Y'),
        0,
        $align
    );
    $pdf->Ln(11);

    if ($certificate) {
        $pdf->SetFont('dejavusans', '', 12);
        $pdf->MultiCell(0, 6, 'Настоящий сертификат выдан', 0, 'C');
        $pdf->Ln(3);
        $pdf->SetTextColor(...$accent);
        $pdf->SetFont('dejavusans', 'B', 19);
        $pdf->MultiCell(0, 10, $request['fio'], 0, 'C');
        $pdf->Ln(5);
        $pdf->SetFont('dejavusans', '', 12);
        $pdf->SetTextColor(44, 35, 47);
        $pdf->MultiCell(0, 7, 'в подтверждение прохождения обучения по курсу', 0, 'C');
        $pdf->Ln(5);
    }

    foreach ($document['fields'] as $label => $value) {
        $pdf->SetTextColor(99, 88, 104);
        $pdf->SetFont('dejavusans', '', 9);
        $pdf->MultiCell(0, 5, $label, 0, $align);
        $pdf->SetTextColor(44, 35, 47);
        $pdf->SetFont('dejavusans', '', 12);
        $pdf->MultiCell(0, 6, $value, 0, $align);
        $pdf->Ln(4);
    }


    foreach ($document['sections'] as $heading => $text) {
        $pdf->Ln(4);
        $pdf->SetTextColor(...$accent);
        $pdf->SetFont('dejavusans', 'B', 11);
        $pdf->MultiCell(0, 6, $heading, 0, $align);
        $pdf->SetTextColor(44, 35, 47);
        $pdf->SetFont('dejavusans', '', 10);
        $pdf->MultiCell(0, 6, $text, 0, $align);
    }

    $pdf->Ln(9);
    $pdf->SetTextColor(99, 88, 104);
    $pdf->SetFont('dejavusans', '', 9);
    $pdf->MultiCell(0, 6, $document['footer'], 0, $align);

    return $pdf->Output('document.pdf', 'S');
}
