<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\DiscountIblockInstaller;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Context;
use Bitrix\Main\Loader;

/** @global CMain $APPLICATION */

if (!Loader::includeModule('iblock')) {
    echo '<p class="belveb-discount__empty">' . GetMessage('BELVEB_DISCOUNT_UNAVAILABLE') . '</p>';
    return;
}

$iblock = IblockTable::getList([
    'filter' => [
        '=CODE' => DiscountIblockInstaller::IBLOCK_CODE,
        '=IBLOCK_TYPE_ID' => DiscountIblockInstaller::TYPE_ID,
        '=ACTIVE' => 'Y',
    ],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
if (!is_array($iblock)) {
    echo '<p class="belveb-discount__empty">' . GetMessage('BELVEB_DISCOUNT_UNAVAILABLE') . '</p>';
    return;
}

$APPLICATION->SetTitle(GetMessage('BELVEB_DISCOUNT_TITLE'));

$sort = (string) Context::getCurrent()->getRequest()->get('sort');
if ($sort !== 'old') {
    $sort = 'new';
}

$APPLICATION->IncludeComponent(
    'bitrix:news',
    'discount',
    [
        'IBLOCK_TYPE' => DiscountIblockInstaller::TYPE_ID,
        'IBLOCK_ID' => (int) $iblock['ID'],
        'NEWS_COUNT' => '12',
        'USE_SEARCH' => 'N',
        'USE_RSS' => 'N',
        'USE_RATING' => 'N',
        'USE_CATEGORIES' => 'N',
        'USE_FILTER' => 'N',
        'SORT_BY1' => 'ACTIVE_FROM',
        'SORT_ORDER1' => $sort === 'old' ? 'ASC' : 'DESC',
        'SORT_BY2' => 'SORT',
        'SORT_ORDER2' => 'ASC',
        'CHECK_DATES' => 'Y',
        'SEF_MODE' => 'Y',
        'SEF_FOLDER' => '/discount/',
        'SEF_URL_TEMPLATES' => [
            'news' => '',
            'section' => '#SECTION_CODE#/',
            'detail' => '#SECTION_CODE#/#ELEMENT_CODE#/',
        ],
        'LIST_FIELD_CODE' => ['PREVIEW_PICTURE', 'DETAIL_PICTURE', 'ACTIVE_FROM'],
        'LIST_PROPERTY_CODE' => ['DISCOUNT', 'VALID_TO', 'ADDRESS', 'PROMO'],
        'DETAIL_FIELD_CODE' => ['DETAIL_PICTURE', 'DETAIL_TEXT', 'PREVIEW_PICTURE'],
        'DETAIL_PROPERTY_CODE' => ['DISCOUNT', 'VALID_TO', 'ADDRESS', 'PROMO'],
        'LIST_ACTIVE_DATE_FORMAT' => 'd.m.Y',
        'DETAIL_ACTIVE_DATE_FORMAT' => 'd.m.Y',
        'BELVEB_SORT' => $sort,
        'SET_TITLE' => 'N',
        'SET_BROWSER_TITLE' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'ADD_ELEMENT_CHAIN' => 'Y',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '3600',
        'CACHE_FILTER' => 'Y',
        'CACHE_GROUPS' => 'Y',
        'DISPLAY_BOTTOM_PAGER' => 'Y',
        'PAGER_TEMPLATE' => 'news',
        'PAGER_TITLE' => GetMessage('BELVEB_DISCOUNT_TITLE'),
        'PAGER_SHOW_ALWAYS' => 'N',
        'PAGER_DESC_NUMBERING' => 'N',
        'PAGER_SHOW_ALL' => 'N',
        'SET_STATUS_404' => 'Y',
        'SHOW_404' => 'N',
        'MESSAGE_404' => '',
        'STRICT_SECTION_CHECK' => 'Y',
    ],
    false
);
