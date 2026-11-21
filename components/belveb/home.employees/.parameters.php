<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'BIRTHDAYS_LIMIT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_HOME_EMPLOYEES_BIRTHDAYS_LIMIT'),
            'TYPE' => 'STRING',
            'DEFAULT' => '4',
        ],
        'BIRTHDAYS_URL' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_HOME_EMPLOYEES_BIRTHDAYS_URL'),
            'TYPE' => 'STRING',
            'DEFAULT' => '/employers/birthdays/',
        ],
        'AUTH_URL' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_HOME_EMPLOYEES_AUTH_URL'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
    ],
];
