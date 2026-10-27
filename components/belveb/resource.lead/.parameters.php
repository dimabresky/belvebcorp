<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'TITLE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_LEAD_TITLE'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'TEXT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_LEAD_TEXT'),
            'TYPE' => 'STRING',
            'ROWS' => 6,
            'DEFAULT' => '',
        ],
        'MORE_LABEL' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_LEAD_MORE'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'LESS_LABEL' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_LEAD_LESS'),
            'TYPE' => 'STRING',
            'DEFAULT' => 'Меньше',
        ],
    ],
];
