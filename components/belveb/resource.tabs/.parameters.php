<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'TAB_NAME' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_TABS_TAB_NAME'),
            'TYPE' => 'STRING',
            'MULTIPLE' => 'Y',
            'DEFAULT' => '',
        ],
        'TABS_DIR' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_TABS_DIR'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'INCLUDE_PANELS' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_RESOURCE_TABS_INCLUDE_PANELS'),
            'TYPE' => 'CHECKBOX',
            'DEFAULT' => 'Y',
        ],
    ],
];
