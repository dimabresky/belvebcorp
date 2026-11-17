<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'LIMIT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_EMPLOYEES_HOME_LIMIT'),
            'TYPE' => 'STRING',
            'DEFAULT' => '4',
        ],
        'LIST_URL' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_EMPLOYEES_HOME_LIST_URL'),
            'TYPE' => 'STRING',
            'DEFAULT' => '/employers/birthdays/',
        ],
        'AUTH_URL' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_EMPLOYEES_HOME_AUTH_URL'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
    ],
];
