<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

\Bitrix\Main\Page\Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/pages/home.css');
?>
<div class="home">
    <?php
    $heroIblockId = defined('BELVEB_HOME_HERO_IBLOCK_ID') ? (int) BELVEB_HOME_HERO_IBLOCK_ID : 0;
    if ($heroIblockId > 0) {
        $APPLICATION->IncludeComponent(
            'bitrix:news.list',
            'hero',
            [
                'IBLOCK_TYPE' => 'belveb_resources',
                'IBLOCK_ID' => $heroIblockId,
                'NEWS_COUNT' => '20',
                'SORT_BY1' => 'SORT',
                'SORT_ORDER1' => 'ASC',
                'SORT_BY2' => 'ID',
                'SORT_ORDER2' => 'ASC',
                'FILTER_NAME' => '',
                'FIELD_CODE' => ['DETAIL_PICTURE', 'DETAIL_TEXT', 'NAME'],
                'PROPERTY_CODE' => ['LINK', 'VIDEO'],
                'DISPLAY_PICTURE' => 'Y',
                'CHECK_DATES' => 'Y',
                'DETAIL_URL' => '',
                'CACHE_TYPE' => 'A',
                'CACHE_TIME' => '3600',
                'CACHE_FILTER' => 'Y',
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
    }
    ?>

    <?php
    $APPLICATION->IncludeComponent(
	"belveb:news.home", 
	".default", 
	[
		"SECTION_1" => "security",
		"SECTION_1_SORT" => "100",
		"SECTION_2" => "staff",
		"SECTION_2_SORT" => "200",
		"SECTION_3" => "bank",
		"SECTION_3_SORT" => "300",
		"COMPONENT_TEMPLATE" => ".default"
	],
	false
);
    ?>

    <?php
    $APPLICATION->IncludeComponent(
        'belveb:departments.home',
        '',
        [
            'LIST_URL' => '/departments/',
        ],
        false
    );
    ?>

    <?php
    $APPLICATION->IncludeComponent(
        'belveb:home.employees',
        '',
        [
            'BIRTHDAYS_LIMIT' => 4,
            'BIRTHDAYS_URL' => '/employers/birthdays/',
            'AUTH_URL' => '',
        ],
        false
    );
    ?>

    <?php
    $APPLICATION->IncludeComponent(
        'belveb:unions.home',
        '',
        [
            'LIST_URL' => '/about/obedineniya/',
            'CODE_1' => 'profsoyuz',
            'CODE_2' => 'brsm',
            'CODE_3' => 'belaya-rus',
            'CODE_4' => 'bszh',
            'CODE_5' => 'veterany',
        ],
        false
    );
    ?>

    <?php
    $APPLICATION->IncludeComponent(
        'belveb:leisure.home',
        '',
        [
            'LIST_URL' => '/leisure/',
            'CACHE_TIME' => '3600',
            'CACHE_GROUPS' => 'Y',
        ],
        false
    );
    ?>

    <?php
    $APPLICATION->IncludeComponent(
        'belveb:media.home',
        '',
        [
            'LIMIT' => '4',
        ],
        false
    );
    ?>

    <?php
    $APPLICATION->IncludeComponent(
        'belveb:discount.home',
        '',
        [
            'SECTION_1' => 'fitness',
            'SECTION_1_SORT' => '100',
            'SECTION_2' => 'food',
            'SECTION_2_SORT' => '200',
            'SECTION_3' => 'fun',
            'SECTION_3_SORT' => '300',
            'CACHE_TIME' => '3600',
            'CACHE_GROUPS' => 'Y',
        ],
        false
    );
    ?>

    <?php
    $APPLICATION->IncludeComponent('belveb:shop.home', '', [], false);
    ?>
</div>
