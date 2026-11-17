<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'BIRTHDAYS_URL' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_HOME_EVENTS_BIRTHDAYS_URL'),
            'TYPE' => 'STRING',
            'DEFAULT' => '/employers/birthdays/',
        ],
    ],
];
