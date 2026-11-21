<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'REFRESH_SECONDS' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_BOOKING_REFRESH_SECONDS'),
            'TYPE' => 'STRING',
            'DEFAULT' => '10',
        ],
    ],
];
