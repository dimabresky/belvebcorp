<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

/** @global CMain $APPLICATION */

\Bitrix\Main\Localization\Loc::loadMessages(__FILE__);

$iblockId = 0;
if (Loader::includeModule('iblock')) {
    $iblock = IblockTable::getList([
        'filter' => [
            '=CODE' => \Belveb\SupervisoryIblockInstaller::IBLOCK_CODE,
            '=IBLOCK_TYPE_ID' => \Belveb\SupervisoryIblockInstaller::TYPE_ID,
            '=ACTIVE' => 'Y',
        ],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    if (is_array($iblock)) {
        $iblockId = (int) $iblock['ID'];
    }
}

if ($iblockId === 0) {
    echo '<p class="belveb-board__empty">' . GetMessage('BELVEB_SUPERVISORY_UNAVAILABLE') . '</p>';
    return;
}

$APPLICATION->IncludeComponent(
    'bitrix:news.list',
    'board',
    [
        'IBLOCK_TYPE' => \Belveb\SupervisoryIblockInstaller::TYPE_ID,
        'IBLOCK_ID' => $iblockId,
        'NEWS_COUNT' => '50',
        'SORT_BY1' => 'SORT',
        'SORT_ORDER1' => 'ASC',
        'SORT_BY2' => 'ID',
        'SORT_ORDER2' => 'ASC',
        'FILTER_NAME' => '',
        'FIELD_CODE' => ['PREVIEW_PICTURE', 'DETAIL_TEXT'],
        'PROPERTY_CODE' => ['POST'],
        'CHECK_DATES' => 'N',
        'DETAIL_URL' => '',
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
        'HIDE_LINK_WHEN_NO_DETAIL' => 'Y',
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
