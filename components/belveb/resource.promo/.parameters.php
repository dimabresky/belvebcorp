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
            'VALUES' => ['hero' => 'Главный баннер', 'strip' => 'Полоса', 'qr' => 'QR'],
            'DEFAULT' => 'hero',
        ],
        'FILL' => [
            'PARENT' => 'BASE',
            'NAME' => 'Фон главного баннера',
            'TYPE' => 'LIST',
            'VALUES' => ['cover' => 'Картинка на весь баннер', 'gradient' => 'Градиент'],
            'DEFAULT' => 'cover',
        ],
        'TITLE_COLOR' => [
            'PARENT' => 'BASE',
            'NAME' => 'Цвет заголовка',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'TEXT_COLOR' => [
            'PARENT' => 'BASE',
            'NAME' => 'Цвет текста',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'BACKGROUND' => [
            'PARENT' => 'BASE',
            'NAME' => 'Фон QR-баннера',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'BUTTON_VARIANT' => [
            'PARENT' => 'BASE',
            'NAME' => 'Кнопка',
            'TYPE' => 'LIST',
            'VALUES' => [
                'default' => 'По умолчанию',
                'white' => 'Белая',
                'black' => 'Чёрная',
                'dark' => 'Тёмная',
            ],
            'DEFAULT' => 'default',
        ],
        'BADGE' => ['PARENT' => 'BASE', 'NAME' => 'Плашка', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'REGISTRATION_OPEN' => [
            'PARENT' => 'BASE',
            'NAME' => 'Регистрация открыта',
            'TYPE' => 'CHECKBOX',
            'DEFAULT' => 'Y',
        ],
        'REGISTRATION_CLOSED' => [
            'PARENT' => 'BASE',
            'NAME' => 'Текст, если регистрация закрыта',
            'TYPE' => 'STRING',
            'DEFAULT' => 'Регистрация закрыта',
        ],
        'TITLE' => ['PARENT' => 'BASE', 'NAME' => 'Заголовок', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'ACCENT' => ['PARENT' => 'BASE', 'NAME' => 'Акцент в заголовке', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'TEXT' => ['PARENT' => 'BASE', 'NAME' => 'Текст', 'TYPE' => 'STRING', 'ROWS' => 3, 'DEFAULT' => ''],
        'VALUE' => ['PARENT' => 'BASE', 'NAME' => 'Крупное значение', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'ASIDE' => ['PARENT' => 'BASE', 'NAME' => 'Текст справа', 'TYPE' => 'STRING', 'ROWS' => 3, 'DEFAULT' => ''],
        'BUTTON_TEXT' => ['PARENT' => 'BASE', 'NAME' => 'Кнопка', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'BUTTON_LINK' => ['PARENT' => 'BASE', 'NAME' => 'Ссылка кнопки', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'IMAGE' => ['PARENT' => 'BASE', 'NAME' => 'Картинка, путь от корня', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'IMAGE_ALT' => ['PARENT' => 'BASE', 'NAME' => 'Подпись картинки на градиенте', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'LOGO' => ['PARENT' => 'BASE', 'NAME' => 'Знак справа на баннере, путь от корня', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'ICON' => ['PARENT' => 'BASE', 'NAME' => 'Иконка слева, путь от корня', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'ASIDE_ICON' => ['PARENT' => 'BASE', 'NAME' => 'Иконка справа, путь от корня', 'TYPE' => 'STRING', 'DEFAULT' => ''],
        'QR' => ['PARENT' => 'BASE', 'NAME' => 'QR, путь от корня', 'TYPE' => 'STRING', 'DEFAULT' => ''],
    ],
];
