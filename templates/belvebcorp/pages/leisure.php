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
	"bitrix:news", 
	"leisure", 
	[
		"IBLOCK_TYPE" => "belveb_news",
		"IBLOCK_ID" => (int)$iblock["ID"],
		"NEWS_COUNT" => "12",
		"USE_SEARCH" => "N",
		"USE_RSS" => "N",
		"USE_RATING" => "N",
		"USE_CATEGORIES" => "N",
		"USE_FILTER" => "N",
		"SORT_BY1" => "ACTIVE_FROM",
		"SORT_ORDER1" => "DESC",
		"SORT_BY2" => "SORT",
		"SORT_ORDER2" => "ASC",
		"CHECK_DATES" => "Y",
		"SEF_MODE" => "Y",
		"SEF_FOLDER" => "/leisure/",
		"LIST_FIELD_CODE" => [
			0 => "PREVIEW_PICTURE",
			1 => "DETAIL_PICTURE",
			2 => "",
		],
		"LIST_PROPERTY_CODE" => [
			0 => "",
			1 => "DATE_START",
			2 => "DATE_END",
			3 => "PLACE",
			4 => "PRICE",
			5 => "AGE",
			6 => "URL",
			7 => "",
		],
		"DETAIL_FIELD_CODE" => [
			0 => "PREVIEW_PICTURE",
			1 => "DETAIL_TEXT",
			2 => "DETAIL_PICTURE",
			3 => "",
		],
		"DETAIL_PROPERTY_CODE" => [
			0 => "",
			1 => "DATE_START",
			2 => "DATE_END",
			3 => "PLACE",
			4 => "PRICE",
			5 => "AGE",
			6 => "URL",
			7 => "",
		],
		"LIST_ACTIVE_DATE_FORMAT" => "d.m.Y",
		"DETAIL_ACTIVE_DATE_FORMAT" => "d.m.Y",
		"FILTER_NAME" => "belvebLeisureFilter",
		"BELVEB_DATE_FROM" => $from,
		"BELVEB_DATE_TO" => $to,
		"SET_TITLE" => "N",
		"SET_BROWSER_TITLE" => "N",
		"INCLUDE_IBLOCK_INTO_CHAIN" => "N",
		"ADD_SECTIONS_CHAIN" => "N",
		"ADD_ELEMENT_CHAIN" => "Y",
		"CACHE_TYPE" => "A",
		"CACHE_TIME" => "3600",
		"CACHE_FILTER" => "Y",
		"CACHE_GROUPS" => "Y",
		"DISPLAY_BOTTOM_PAGER" => "Y",
		"PAGER_TEMPLATE" => "news",
		"PAGER_TITLE" => GetMessage("BELVEB_LEISURE_TITLE"),
		"PAGER_SHOW_ALWAYS" => "N",
		"PAGER_DESC_NUMBERING" => "N",
		"PAGER_SHOW_ALL" => "N",
		"SET_STATUS_404" => "Y",
		"SHOW_404" => "N",
		"MESSAGE_404" => "",
		"STRICT_SECTION_CHECK" => "Y",
		"COMPONENT_TEMPLATE" => "leisure",
		"USE_REVIEW" => "N",
		"AJAX_MODE" => "N",
		"AJAX_OPTION_JUMP" => "N",
		"AJAX_OPTION_STYLE" => "Y",
		"AJAX_OPTION_HISTORY" => "N",
		"AJAX_OPTION_ADDITIONAL" => "",
		"SET_LAST_MODIFIED" => "N",
		"USE_PERMISSIONS" => "N",
		"PREVIEW_TRUNCATE_LEN" => "",
		"HIDE_LINK_WHEN_NO_DETAIL" => "N",
		"DISPLAY_NAME" => "Y",
		"META_KEYWORDS" => "-",
		"META_DESCRIPTION" => "-",
		"BROWSER_TITLE" => "-",
		"DETAIL_SET_CANONICAL_URL" => "N",
		"DETAIL_DISPLAY_TOP_PAGER" => "N",
		"DETAIL_DISPLAY_BOTTOM_PAGER" => "Y",
		"DETAIL_PAGER_TITLE" => "Страница",
		"DETAIL_PAGER_TEMPLATE" => "",
		"DETAIL_PAGER_SHOW_ALL" => "Y",
		"DISPLAY_TOP_PAGER" => "N",
		"PAGER_DESC_NUMBERING_CACHE_TIME" => "36000",
		"PAGER_BASE_LINK_ENABLE" => "N",
		"SEF_URL_TEMPLATES" => [
			"news" => "",
			"section" => "#SECTION_CODE#/",
			"detail" => "#SECTION_CODE#/#ELEMENT_CODE#/",
		]
	],
	false
);
