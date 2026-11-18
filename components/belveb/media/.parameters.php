<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'SEF_FOLDER' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MEDIA_SEF_FOLDER'),
            'TYPE' => 'STRING',
            'DEFAULT' => '/employers/media/',
        ],
    ],
];
