<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'THEME' => [
            'PARENT' => 'BASE',
            'NAME' => 'Вид',
            'TYPE' => 'LIST',
            'VALUES' => ['hero' => 'Герой', 'strip' => 'Полоса', 'qr' => 'QR'],
            'DEFAULT' => 'hero',
        ],
        'BADGE' => ['PARENT' => 'BASE', 'NAME' => 'Плашка', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'TITLE' => ['PARENT' => 'BASE', 'NAME' => 'Заголовок', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'ACCENT' => ['PARENT' => 'BASE', 'NAME' => 'Акцент в заголовке', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'TEXT' => ['PARENT' => 'BASE', 'NAME' => 'Текст', 'TYPE' => 'STRING', 'ROWS' => 3, 'DEFAULT' => ''],
        'VALUE' => ['PARENT' => 'BASE', 'NAME' => 'Крупное значение', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'ASIDE' => ['PARENT' => 'BASE', 'NAME' => 'Текст справа', 'TYPE' => 'STRING', 'ROWS' => 3, 'DEFAULT' => ''],
        'BUTTON_TEXT' => ['PARENT' => 'BASE', 'NAME' => 'Кнопка', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'BUTTON_LINK' => ['PARENT' => 'BASE', 'NAME' => 'Ссылка кнопки', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'IMAGE' => ['PARENT' => 'BASE', 'NAME' => 'Картинка, путь от корня', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'ICON' => ['PARENT' => 'BASE', 'NAME' => 'Иконка слева, путь от корня', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'ASIDE_ICON' => ['PARENT' => 'BASE', 'NAME' => 'Иконка справа, путь от корня', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'QR' => ['PARENT' => 'BASE', 'NAME' => 'QR, путь от корня', 'TYPE' => 'STRING', 'DEFAULT' => ''],
    ],
];
