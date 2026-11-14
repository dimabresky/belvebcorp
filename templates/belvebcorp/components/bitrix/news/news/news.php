<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CMain $APPLICATION */
/** @var array $arResult */
/** @var CBitrixComponent $component */

global $APPLICATION;

use Belveb\News\Period;
use Bitrix\Main\Context;

$request = Context::getCurrent()->getRequest();
$ajax = (string) $request->get('belveb_news_ajax') === 'Y';
$date = Period::code((string) $request->get('date'));
$GLOBALS['belvebNewsFilter'] = Period::filter($date);

$knownAreas = [];
if ($ajax) {
    $APPLICATION->RestartBuffer();
    header('Content-Type: text/html; charset=UTF-8');
    if (is_object($APPLICATION->editArea) && is_array($APPLICATION->editArea->arEditAreas)) {
        $knownAreas = array_keys($APPLICATION->editArea->arEditAreas);
    }
}

$APPLICATION->IncludeComponent(
    'bitrix:news.list',
    'news',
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
        'IBLOCK_URL' => $arResult['FOLDER'] . $arResult['URL_TEMPLATES']['news'],
        'SET_TITLE' => 'N',
        'SET_BROWSER_TITLE' => 'N',
        'SET_META_KEYWORDS' => 'N',
        'SET_META_DESCRIPTION' => 'N',
        'SET_LAST_MODIFIED' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'CACHE_TYPE' => 'N',
        'CACHE_TIME' => '0',
        'CACHE_FILTER' => 'N',
        'CACHE_GROUPS' => 'Y',
        'DISPLAY_TOP_PAGER' => 'N',
        'DISPLAY_BOTTOM_PAGER' => 'Y',
        'PAGER_TITLE' => $arParams['PAGER_TITLE'],
        'PAGER_TEMPLATE' => 'news',
        'PAGER_SHOW_ALWAYS' => 'N',
        'PAGER_DESC_NUMBERING' => 'N',
        'PAGER_SHOW_ALL' => 'N',
        'DISPLAY_DATE' => 'Y',
        'DISPLAY_NAME' => 'Y',
        'DISPLAY_PICTURE' => 'Y',
        'DISPLAY_PREVIEW_TEXT' => 'N',
        'ACTIVE_DATE_FORMAT' => $arParams['LIST_ACTIVE_DATE_FORMAT'],
        'FILTER_NAME' => 'belvebNewsFilter',
        'HIDE_LINK_WHEN_NO_DETAIL' => 'N',
        'CHECK_DATES' => $arParams['CHECK_DATES'],
        'PARENT_SECTION' => '',
        'PARENT_SECTION_CODE' => (string) ($arResult['VARIABLES']['SECTION_CODE'] ?? ''),
        'INCLUDE_SUBSECTIONS' => 'Y',
        'SET_STATUS_404' => $arParams['SET_STATUS_404'],
        'SHOW_404' => $arParams['SHOW_404'],
        'MESSAGE_404' => $arParams['MESSAGE_404'],
    ],
    $component
);

if (!$ajax) {
    return;
}

if (is_object($APPLICATION->editArea) && is_array($APPLICATION->editArea->arEditAreas)) {
    $fresh = [];
    foreach ($APPLICATION->editArea->arEditAreas as $areaId => $icons) {
        if (!in_array($areaId, $knownAreas, true)) {
            $fresh[$areaId] = $icons;
        }
    }
    if ($fresh !== []) {
        $APPLICATION->editArea->arEditAreas = $fresh;
        $APPLICATION->editArea->__GetEditAreas();
    }
}

die();
