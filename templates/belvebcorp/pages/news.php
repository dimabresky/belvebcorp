<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

/** @global CMain $APPLICATION */

if (!Loader::includeModule('iblock')) {
    echo '<p class="belveb-news__empty">' . GetMessage('BELVEB_NEWS_UNAVAILABLE') . '</p>';
    return;
}

$iblock = IblockTable::getList([
    'filter' => [
        '=CODE' => \Belveb\NewsIblockInstaller::IBLOCK_CODE,
        '=IBLOCK_TYPE_ID' => \Belveb\NewsIblockInstaller::TYPE_ID,
        '=ACTIVE' => 'Y',
    ],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
if (!is_array($iblock)) {
    echo '<p class="belveb-news__empty">' . GetMessage('BELVEB_NEWS_UNAVAILABLE') . '</p>';
    return;
}

$APPLICATION->IncludeComponent(
    'bitrix:news',
    'news',
    [
        'IBLOCK_TYPE' => \Belveb\NewsIblockInstaller::TYPE_ID,
        'IBLOCK_ID' => (int) $iblock['ID'],
        'NEWS_COUNT' => '6',
        'USE_SEARCH' => 'N',
        'USE_RSS' => 'N',
        'USE_RATING' => 'N',
        'USE_CATEGORIES' => 'N',
        'USE_FILTER' => 'N',
        'SORT_BY1' => 'ACTIVE_FROM',
        'SORT_ORDER1' => 'DESC',
        'SORT_BY2' => 'ID',
        'SORT_ORDER2' => 'DESC',
        'CHECK_DATES' => 'Y',
        'SEF_MODE' => 'Y',
        'SEF_FOLDER' => '/news/',
        'SEF_URL_TEMPLATES' => [
            'news' => '',
            'section' => '#SECTION_CODE#/',
            'detail' => '#SECTION_CODE#/#ELEMENT_CODE#/',
        ],
        'LIST_FIELD_CODE' => ['PREVIEW_PICTURE', 'SHOW_COUNTER', 'DATE_ACTIVE_FROM'],
        'LIST_PROPERTY_CODE' => ['AUTHOR'],
        'DETAIL_FIELD_CODE' => ['DETAIL_PICTURE', 'DETAIL_TEXT', 'PREVIEW_PICTURE', 'SHOW_COUNTER'],
        'DETAIL_PROPERTY_CODE' => ['AUTHOR', 'GALLERY', 'GALLERY_PER_ROW', 'GALLERY_PLACE'],
        'LIST_ACTIVE_DATE_FORMAT' => 'd.m.Y',
        'DETAIL_ACTIVE_DATE_FORMAT' => 'd.m.Y',
        'SET_TITLE' => 'N',
        'SET_BROWSER_TITLE' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'ADD_ELEMENT_CHAIN' => 'Y',
        'CACHE_TYPE' => 'N',
        'CACHE_TIME' => '0',
        'CACHE_FILTER' => 'N',
        'CACHE_GROUPS' => 'Y',
        'DISPLAY_BOTTOM_PAGER' => 'Y',
        'PAGER_TITLE' => GetMessage('BELVEB_NEWS_TITLE'),
        'PAGER_TEMPLATE' => 'news',
        'SET_STATUS_404' => 'Y',
        'SHOW_404' => 'N',
        'MESSAGE_404' => '',
        'STRICT_SECTION_CHECK' => 'Y',
    ],
    false
);
