<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'SUBJECT_USER_ID' => [
            'PARENT' => 'BASE',
            'NAME' => 'ID просматриваемого сотрудника (0 — текущий пользователь)',
            'TYPE' => 'STRING',
            'DEFAULT' => '0',
        ],
    ],
];