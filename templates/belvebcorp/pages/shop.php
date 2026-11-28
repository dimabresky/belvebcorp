<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

$APPLICATION->IncludeComponent(
    'belveb:shop',
    '',
    [
        'CODE' => (string) ($_REQUEST['ELEMENT_CODE'] ?? ''),
    ],
    false
);
