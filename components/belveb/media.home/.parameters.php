<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'LIMIT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MEDIA_HOME_LIMIT'),
            'TYPE' => 'STRING',
            'DEFAULT' => '4',
        ],
    ],
];
