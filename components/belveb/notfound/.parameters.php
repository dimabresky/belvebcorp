<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'CODE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_NOTFOUND_PARAM_CODE'),
            'TYPE' => 'STRING',
            'DEFAULT' => '404',
        ],
        'TITLE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_NOTFOUND_PARAM_TITLE'),
            'TYPE' => 'STRING',
            'DEFAULT' => 'Страница не найдена',
        ],
        'TEXT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_NOTFOUND_PARAM_TEXT'),
            'TYPE' => 'STRING',
            'ROWS' => 3,
            'DEFAULT' => 'Извините, страница, которую вы ищете, не существует или была перемещена. Пожалуйста, вернитесь на главную.',
        ],
        'BUTTON_TEXT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_NOTFOUND_PARAM_BUTTON'),
            'TYPE' => 'STRING',
            'DEFAULT' => 'Вернуться на Главную',
        ],
        'BUTTON_LINK' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_NOTFOUND_PARAM_LINK'),
            'TYPE' => 'STRING',
            'DEFAULT' => '/',
        ],
    ],
];
