<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'PAGE_SIZE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_DOC_PAGE_SIZE'),
            'TYPE' => 'STRING',
            'DEFAULT' => '6',
        ],
    ],
];
