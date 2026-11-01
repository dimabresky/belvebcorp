<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'THEME' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_BANNER_THEME'),
            'TYPE' => 'LIST',
            'VALUES' => [
                'plain' => GetMessage('BELVEB_RESOURCE_BANNER_THEME_PLAIN'),
                'gradient' => GetMessage('BELVEB_RESOURCE_BANNER_THEME_GRADIENT'),
                'solid' => GetMessage('BELVEB_RESOURCE_BANNER_THEME_SOLID'),
            ],
            'DEFAULT' => 'plain',
        ],
        'BADGE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_BANNER_BADGE'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'TITLE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_BANNER_TITLE'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'TEXT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_BANNER_TEXT'),
            'TYPE' => 'STRING',
            'ROWS' => 3,
            'DEFAULT' => '',
        ],
        'IMAGE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_BANNER_IMAGE'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'BUTTON_TEXT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_BANNER_BUTTON_TEXT'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'BUTTON_LINK' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_BANNER_BUTTON_LINK'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
    ],
];
