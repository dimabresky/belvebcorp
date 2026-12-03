<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

$APPLICATION->SetTitle((string) GetMessage('BELVEB_ABOUT_PAGE_TITLE'));

$APPLICATION->IncludeComponent(
    'bitrix:menu',
    'section',
    [
        'ROOT_MENU_TYPE' => 'left',
        'MAX_LEVEL' => '1',
        'CHILD_MENU_TYPE' => 'left',
        'USE_EXT' => 'N',
        'DELAY' => 'N',
        'ALLOW_MULTI_SELECT' => 'N',
        'MENU_CACHE_TYPE' => 'A',
        'MENU_CACHE_TIME' => '3600',
        'MENU_CACHE_USE_GROUPS' => 'Y',
        'MENU_CACHE_GET_VARS' => [],
    ],
    false
);
