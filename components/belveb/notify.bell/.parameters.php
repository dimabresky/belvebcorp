<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'LIST_URL' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_NOTIFY_BELL_LIST_URL'),
            'TYPE' => 'STRING',
            'DEFAULT' => '/profile/notifications/',
        ],
    ],
];
