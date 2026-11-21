<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'ELEMENT_CODE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MEDIA_ALBUM_ELEMENT_CODE'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
    ],
];
