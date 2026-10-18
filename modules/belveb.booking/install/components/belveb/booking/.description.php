<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentDescription = [
    'NAME' => GetMessage('BELVEB_BOOKING_COMPONENT_NAME'),
    'DESCRIPTION' => GetMessage('BELVEB_BOOKING_COMPONENT_DESCRIPTION'),
    'COMPLEX' => 'Y',
    'PATH' => [
        'ID' => 'belveb',
        'NAME' => 'belveb',
    ],
];
