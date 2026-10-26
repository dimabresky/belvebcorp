<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\ResourcesSearch;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

require_once dirname(__DIR__, 3) . '/php_interface/include/classes/ResourcesSearch.php';

/** @global CMain $APPLICATION */

Loc::loadMessages(__FILE__);

if (!Loader::includeModule('iblock')) {
    echo '<p class="text-[15px] text-muted">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_RESOURCES_UNAVAILABLE')) . '</p>';
    return;
}

$iblock = IblockTable::getList([
    'filter' => ['=CODE' => 'belveb_resources'],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
if (!is_array($iblock)) {
    echo '<p class="text-[15px] text-muted">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_RESOURCES_UNAVAILABLE')) . '</p>';
    return;
}

$APPLICATION->IncludeComponent(
    'bitrix:news.list',
    'resources',
    [
        'IBLOCK_TYPE' => 'belveb_resources',
        'IBLOCK_ID' => (int) $iblock['ID'],
        'NEWS_COUNT' => (string) ResourcesSearch::PAGE_LIMIT,
        'SORT_BY1' => 'SORT',
        'SORT_ORDER1' => 'ASC',
        'SORT_BY2' => 'ID',
        'SORT_ORDER2' => 'ASC',
        'FILTER_NAME' => '',
        'FIELD_CODE' => ['PREVIEW_TEXT', 'CODE'],
        'PROPERTY_CODE' => ['LINK', 'AUTH_REQUIRED', 'MARKER'],
        'CHECK_DATES' => 'N',
        'DETAIL_URL' => '/resources/#ELEMENT_CODE#/',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '3600',
        'CACHE_FILTER' => 'N',
        'CACHE_GROUPS' => 'Y',
        'PREVIEW_TRUNCATE_LEN' => '',
        'ACTIVE_DATE_FORMAT' => 'd.m.Y',
        'SET_TITLE' => 'N',
        'SET_BROWSER_TITLE' => 'N',
        'SET_META_KEYWORDS' => 'N',
        'SET_META_DESCRIPTION' => 'N',
        'SET_LAST_MODIFIED' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'HIDE_LINK_WHEN_NO_DETAIL' => 'N',
        'PARENT_SECTION' => '',
        'PARENT_SECTION_CODE' => '',
        'INCLUDE_SUBSECTIONS' => 'N',
        'DISPLAY_TOP_PAGER' => 'N',
        'DISPLAY_BOTTOM_PAGER' => 'N',
        'PAGER_SHOW_ALWAYS' => 'N',
        'PAGER_TEMPLATE' => '',
        'SET_STATUS_404' => 'N',
        'SHOW_404' => 'N',
        'MESSAGE_404' => '',
    ],
    false
);

$sessid = bitrix_sessid();
if (preg_match('/^[a-f0-9]+$/', $sessid) !== 1) {
    $sessid = '';
}
?>
<div class="hidden" data-resource-sessid="<?= htmlspecialcharsbx($sessid) ?>"></div>
