<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'PAGE_URL' => [
            'NAME' => GetMessage('BELVEB_VACANCIES_PAGE_URL'),
            'TYPE' => 'STRING',
            'DEFAULT' => '/employers/career/',
        ],
        'AUTH_URL' => [
            'NAME' => GetMessage('BELVEB_VACANCIES_AUTH_URL'),
            'TYPE' => 'STRING',
            'DEFAULT' => '/auth/',
        ],
        'CONSENT_URL' => [
            'NAME' => GetMessage('BELVEB_VACANCIES_CONSENT_URL'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'SET_TITLE' => [
            'NAME' => GetMessage('BELVEB_VACANCIES_SET_TITLE'),
            'TYPE' => 'CHECKBOX',
            'DEFAULT' => 'Y',
        ],
    ],
];
