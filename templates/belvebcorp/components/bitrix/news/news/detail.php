<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CMain $APPLICATION */
/** @var array $arResult */
/** @var CBitrixComponent $component */

global $APPLICATION;

$APPLICATION->IncludeComponent(
    'bitrix:news.detail',
    'news',
    [
        'IBLOCK_TYPE' => $arParams['IBLOCK_TYPE'],
        'IBLOCK_ID' => $arParams['IBLOCK_ID'],
        'ELEMENT_ID' => $arResult['VARIABLES']['ELEMENT_ID'] ?? '',
        'ELEMENT_CODE' => $arResult['VARIABLES']['ELEMENT_CODE'] ?? '',
        'SECTION_ID' => $arResult['VARIABLES']['SECTION_ID'] ?? '',
        'SECTION_CODE' => $arResult['VARIABLES']['SECTION_CODE'] ?? '',
        'FIELD_CODE' => $arParams['DETAIL_FIELD_CODE'],
        'PROPERTY_CODE' => $arParams['DETAIL_PROPERTY_CODE'],
        'DETAIL_URL' => $arResult['FOLDER'] . $arResult['URL_TEMPLATES']['detail'],
        'SECTION_URL' => $arResult['FOLDER'] . $arResult['URL_TEMPLATES']['section'],
        'IBLOCK_URL' => $arResult['FOLDER'] . $arResult['URL_TEMPLATES']['news'],
        'SET_TITLE' => 'N',
        'SET_BROWSER_TITLE' => 'Y',
        'BROWSER_TITLE' => '-',
        'SET_META_KEYWORDS' => 'N',
        'SET_META_DESCRIPTION' => 'N',
        'SET_LAST_MODIFIED' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'ADD_ELEMENT_CHAIN' => 'Y',
        'ACTIVE_DATE_FORMAT' => $arParams['DETAIL_ACTIVE_DATE_FORMAT'],
        'CACHE_TYPE' => 'N',
        'CACHE_TIME' => '0',
        'CACHE_GROUPS' => 'Y',
        'DISPLAY_TOP_PAGER' => 'N',
        'DISPLAY_BOTTOM_PAGER' => 'N',
        'CHECK_DATES' => $arParams['CHECK_DATES'],
        'STRICT_SECTION_CHECK' => 'Y',
        'SET_STATUS_404' => 'Y',
        'SHOW_404' => 'N',
        'MESSAGE_404' => $arParams['MESSAGE_404'],
    ],
    $component
);
