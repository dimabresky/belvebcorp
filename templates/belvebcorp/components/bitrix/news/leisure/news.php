<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CMain $APPLICATION */
/** @var array $arResult */
/** @var array $arParams */
/** @var CBitrixComponent $component */

$sectionCode = (string) ($arResult['VARIABLES']['SECTION_CODE'] ?? '');
if ($sectionCode !== '' && preg_match('/^[a-z0-9-]{1,100}$/', $sectionCode) !== 1) {
    $sectionCode = '';
}

$APPLICATION->IncludeComponent(
    'bitrix:news.list',
    'leisure',
    [
        'IBLOCK_TYPE' => $arParams['IBLOCK_TYPE'],
        'IBLOCK_ID' => $arParams['IBLOCK_ID'],
        'NEWS_COUNT' => $arParams['NEWS_COUNT'],
        'SORT_BY1' => $arParams['SORT_BY1'],
        'SORT_ORDER1' => $arParams['SORT_ORDER1'],
        'SORT_BY2' => $arParams['SORT_BY2'],
        'SORT_ORDER2' => $arParams['SORT_ORDER2'],
        'FIELD_CODE' => $arParams['LIST_FIELD_CODE'],
        'PROPERTY_CODE' => $arParams['LIST_PROPERTY_CODE'],
        'DETAIL_URL' => $arResult['FOLDER'] . $arResult['URL_TEMPLATES']['detail'],
        'SECTION_URL' => $arResult['FOLDER'] . $arResult['URL_TEMPLATES']['section'],
        'IBLOCK_URL' => $arResult['FOLDER'],
        'SET_TITLE' => 'N',
        'SET_BROWSER_TITLE' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'CACHE_TYPE' => $arParams['CACHE_TYPE'],
        'CACHE_TIME' => $arParams['CACHE_TIME'],
        'CACHE_FILTER' => $arParams['CACHE_FILTER'],
        'CACHE_GROUPS' => $arParams['CACHE_GROUPS'],
        'DISPLAY_TOP_PAGER' => 'N',
        'DISPLAY_BOTTOM_PAGER' => $arParams['DISPLAY_BOTTOM_PAGER'],
        'PAGER_TITLE' => $arParams['PAGER_TITLE'],
        'PAGER_TEMPLATE' => $arParams['PAGER_TEMPLATE'],
        'PAGER_SHOW_ALWAYS' => $arParams['PAGER_SHOW_ALWAYS'],
        'PAGER_DESC_NUMBERING' => $arParams['PAGER_DESC_NUMBERING'],
        'PAGER_SHOW_ALL' => $arParams['PAGER_SHOW_ALL'],
        'DISPLAY_DATE' => 'N',
        'DISPLAY_NAME' => 'Y',
        'DISPLAY_PICTURE' => 'Y',
        'DISPLAY_PREVIEW_TEXT' => 'N',
        'ACTIVE_DATE_FORMAT' => $arParams['LIST_ACTIVE_DATE_FORMAT'],
        'FILTER_NAME' => 'belvebLeisureFilter',
        'HIDE_LINK_WHEN_NO_DETAIL' => 'N',
        'CHECK_DATES' => $arParams['CHECK_DATES'],
        'PARENT_SECTION' => '',
        'PARENT_SECTION_CODE' => $sectionCode,
        'INCLUDE_SUBSECTIONS' => 'Y',
        'SET_STATUS_404' => 'N',
        'SHOW_404' => 'N',
        'MESSAGE_404' => '',
        'BELVEB_DATE_FROM' => $arParams['BELVEB_DATE_FROM'] ?? '',
        'BELVEB_DATE_TO' => $arParams['BELVEB_DATE_TO'] ?? '',
    ],
    $component
);
