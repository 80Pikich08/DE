<?php
declare(strict_types=1);

return [
    'title' => 'Сертификат',
    'fields' => [
        'Наименование курса' => $request['nazvanie_kursa'],
        'Начало обучения' => displayDate($request['data_nach']),
    ],
    'sections' => [
        'Образовательная организация' => 'ООО "Корочки.есть"',
    ],
    'footer' => 'Учебный сертификат · Портал «Корочки.есть»',
];
