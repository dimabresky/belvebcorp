<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\LeisureDates;
use Belveb\LeisureIblockInstaller;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Context;
use Bitrix\Main\Loader;

/** @global CMain $APPLICATION */

if (!Loader::includeModule('iblock')) {
    echo '<p class="belveb-leisure__empty">' . GetMessage('BELVEB_LEISURE_UNAVAILABLE') . '</p>';
    return;
}

$iblock = IblockTable::getList([
    'filter' => [
        '=CODE' => LeisureIblockInstaller::IBLOCK_CODE,
        '=IBLOCK_TYPE_ID' => LeisureIblockInstaller::TYPE_ID,
        '=ACTIVE' => 'Y',
    ],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
if (!is_array($iblock)) {
    echo '<p class="belveb-leisure__empty">' . GetMessage('BELVEB_LEISURE_UNAVAILABLE') . '</p>';
    return;
}

$APPLICATION->SetTitle(GetMessage('BELVEB_LEISURE_TITLE'));

$request = Context::getCurrent()->getRequest();
$from = LeisureDates::day((string) $request->get('from'));
$to = LeisureDates::day((string) $request->get('to'));
if ($from !== '' && $to !== '' && $from > $to) {
    [$from, $to] = [$to, $from];
}
$GLOBALS['belvebLeisureFilter'] = LeisureDates::elementFilter($from, $to);

$APPLICATION->IncludeComponent(
    'bitrix:news',
    'leisure',
    [
        'IBLOCK_TYPE' => LeisureIblockInstaller::TYPE_ID,
        'IBLOCK_ID' => (int) $iblock['ID'],
        'NEWS_COUNT' => '24',
        'USE_SEARCH' => 'N',
        'USE_RSS' => 'N',
        'USE_RATING' => 'N',
        'USE_CATEGORIES' => 'N',
        'USE_FILTER' => 'N',
        'SORT_BY1' => 'ACTIVE_FROM',
        'SORT_ORDER1' => 'DESC',
        'SORT_BY2' => 'SORT',
        'SORT_ORDER2' => 'ASC',
        'CHECK_DATES' => 'Y',
        'SEF_MODE' => 'Y',
        'SEF_FOLDER' => '/leisure/',
        'SEF_URL_TEMPLATES' => [
            'news' => '',
            'section' => '#SECTION_CODE#/',
            'detail' => '#SECTION_CODE#/#ELEMENT_CODE#/',
        ],
        'LIST_FIELD_CODE' => ['PREVIEW_PICTURE', 'DETAIL_PICTURE'],
        'LIST_PROPERTY_CODE' => ['DATE_START', 'DATE_END', 'PLACE', 'PRICE', 'AGE', 'URL'],
        'DETAIL_FIELD_CODE' => ['DETAIL_PICTURE', 'DETAIL_TEXT', 'PREVIEW_PICTURE'],
        'DETAIL_PROPERTY_CODE' => ['DATE_START', 'DATE_END', 'PLACE', 'PRICE', 'AGE', 'URL'],
        'LIST_ACTIVE_DATE_FORMAT' => 'd.m.Y',
        'DETAIL_ACTIVE_DATE_FORMAT' => 'd.m.Y',
        'FILTER_NAME' => 'belvebLeisureFilter',
        'BELVEB_DATE_FROM' => $from,
        'BELVEB_DATE_TO' => $to,
        'SET_TITLE' => 'N',
        'SET_BROWSER_TITLE' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'ADD_ELEMENT_CHAIN' => 'Y',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '3600',
        'CACHE_FILTER' => 'Y',
        'CACHE_GROUPS' => 'Y',
        'DISPLAY_BOTTOM_PAGER' => 'N',
        'SET_STATUS_404' => 'Y',
        'SHOW_404' => 'N',
        'MESSAGE_404' => '',
        'STRICT_SECTION_CHECK' => 'Y',
    ],
    false
);
