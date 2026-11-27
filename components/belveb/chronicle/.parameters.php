<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'DOCUMENT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_CHRONICLE_PARAM_DOCUMENT'),
            'TYPE' => 'FILE',
            'FD_TARGET' => 'F',
            'FD_EXT' => 'pdf',
            'FD_UPLOAD' => true,
            'FD_USE_MEDIALIB' => false,
            'DEFAULT' => '',
        ],
    ],
];
