<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'FOLDER_CODE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MEDIA_LIST_FOLDER_CODE'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
    ],
];
