<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

$departments = [
    ['icon' => 'icon-dept-hr.svg', 'width' => '32', 'height' => '30', 'name' => GetMessage('BELVEB_HOME_DEPT_HR'), 'count' => GetMessage('BELVEB_HOME_DEPT_HR_COUNT')],
    ['icon' => 'icon-dept-it.svg', 'width' => '30', 'height' => '30', 'name' => GetMessage('BELVEB_HOME_DEPT_IT'), 'count' => GetMessage('BELVEB_HOME_DEPT_IT_COUNT')],
    ['icon' => 'icon-dept-retail.svg', 'width' => '34', 'height' => '34', 'name' => GetMessage('BELVEB_HOME_DEPT_RETAIL'), 'count' => GetMessage('BELVEB_HOME_DEPT_RETAIL_COUNT')],
    ['icon' => 'icon-dept-security.svg', 'width' => '30', 'height' => '30', 'name' => GetMessage('BELVEB_HOME_SECURITY'), 'count' => GetMessage('BELVEB_HOME_DEPT_SECURITY_COUNT')],
    ['icon' => 'icon-dept-legal.svg', 'width' => '32', 'height' => '32', 'name' => GetMessage('BELVEB_HOME_DEPT_LEGAL'), 'count' => GetMessage('BELVEB_HOME_DEPT_LEGAL_COUNT')],
    ['icon' => 'icon-dept-support.svg', 'width' => '30', 'height' => '30', 'name' => GetMessage('BELVEB_HOME_DEPT_SUPPORT'), 'count' => GetMessage('BELVEB_HOME_DEPT_SUPPORT_COUNT')],
    ['icon' => 'icon-dept-accounting.svg', 'width' => '29', 'height' => '29', 'name' => GetMessage('BELVEB_HOME_DEPT_ACCOUNTING'), 'count' => GetMessage('BELVEB_HOME_DEPT_ACCOUNTING_COUNT')],
    ['icon' => 'icon-dept-marketing.svg', 'width' => '30', 'height' => '30', 'name' => GetMessage('BELVEB_HOME_MARKETING'), 'count' => GetMessage('BELVEB_HOME_DEPT_MARKETING_COUNT')],
];

$shopCategories = [
    GetMessage('BELVEB_HOME_SHOP_ALL'),
    GetMessage('BELVEB_HOME_SHOP_STATIONERY'),
    GetMessage('BELVEB_HOME_SHOP_TECH'),
    GetMessage('BELVEB_HOME_SHOP_SOUVENIRS'),
];

$products = [
    ['image' => 'shop-hoodie.png', 'name' => GetMessage('BELVEB_HOME_PRODUCT_1_NAME'), 'price' => GetMessage('BELVEB_HOME_PRODUCT_1_PRICE')],
    ['image' => 'shop-mug.png', 'name' => GetMessage('BELVEB_HOME_PRODUCT_2_NAME'), 'price' => GetMessage('BELVEB_HOME_PRODUCT_2_PRICE')],
    ['image' => 'shop-powerbank.png', 'name' => GetMessage('BELVEB_HOME_PRODUCT_3_NAME'), 'price' => GetMessage('BELVEB_HOME_PRODUCT_3_PRICE')],
    ['image' => 'shop-notebook.png', 'name' => GetMessage('BELVEB_HOME_PRODUCT_4_NAME'), 'price' => GetMessage('BELVEB_HOME_PRODUCT_4_PRICE')],
];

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

    <section class="card belveb-home-departments" aria-labelledby="departments-title">
        <div class="belveb-home-departments__head">
            <div class="belveb-home-departments__intro">
                <div class="belveb-home-departments__brand">
                    <span class="section-icon"><img src="<?= belvebTemplateImage('icon-users.svg') ?>" width="22" height="22" alt=""></span>
                    <h2 id="departments-title" class="section-title"><?= GetMessage('BELVEB_HOME_DEPARTMENTS') ?></h2>
                </div>
                <form class="belveb-home-departments__search" action="#" method="get">
                    <input type="search" name="q" placeholder="<?= GetMessage('BELVEB_HOME_DEPT_SEARCH_PLACEHOLDER') ?>" aria-label="<?= GetMessage('BELVEB_HOME_DEPT_SEARCH_LABEL') ?>">
                    <button type="submit" aria-label="<?= GetMessage('BELVEB_HOME_DEPT_SEARCH_SUBMIT') ?>">
                        <img src="<?= belvebTemplateImage('icon-search-dept.svg') ?>" width="17" height="17" alt="">
                    </button>
                </form>
            </div>
            <a class="belveb-home-departments__all" href="#"><?= GetMessage('BELVEB_HOME_DEPARTMENTS_ALL') ?></a>
        </div>
        <div class="belveb-home-departments__cards">
            <?php foreach ($departments as $department) { ?>
                <a class="belveb-home-departments__card" href="#">
                    <span class="dept-tile"><img src="<?= belvebTemplateImage($department['icon']) ?>" width="<?= htmlspecialcharsbx($department['width']) ?>" height="<?= htmlspecialcharsbx($department['height']) ?>" alt=""></span>
                    <span class="belveb-home-departments__copy">
                        <span class="belveb-home-departments__name"><?= $department['name'] ?></span>
                        <span class="belveb-home-departments__count"><?= $department['count'] ?></span>
                    </span>
                </a>
            <?php } ?>
        </div>
    </section>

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
            'LIST_URL' => '/resources/obedineniya/',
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

    <section class="card belveb-home-shop" aria-labelledby="shop-title">
        <div class="belveb-home-shop__head">
            <div class="belveb-home-shop__intro">
                <div class="belveb-home-shop__brand">
                    <span class="section-icon"><img src="<?= belvebTemplateImage('icon-bag.svg') ?>" width="24" height="24" alt=""></span>
                    <h2 id="shop-title" class="section-title min-w-0"><?= GetMessage('BELVEB_HOME_SHOP') ?></h2>
                </div>
                <div class="belveb-home-shop__filters">
                    <?php foreach ($shopCategories as $index => $category) { ?>
                        <a class="belveb-home-shop__chip<?= $index === 0 ? ' is-active' : '' ?>" href="#"><?= $category ?></a>
                    <?php } ?>
                </div>
            </div>
            <a class="belveb-home-shop__all" href="#"><?= GetMessage('BELVEB_HOME_SHOP_LINK') ?></a>
        </div>
        <div class="belveb-home-shop__cards">
            <?php foreach ($products as $product) { ?>
                <a class="belveb-home-shop__card" href="#">
                    <img class="belveb-home-shop__photo" src="<?= belvebTemplateImage($product['image']) ?>" width="82" height="82" alt="">
                    <span class="belveb-home-shop__copy">
                        <span class="belveb-home-shop__name"><?= $product['name'] ?></span>
                        <span class="belveb-home-shop__price"><?= $product['price'] ?></span>
                    </span>
                </a>
            <?php } ?>
        </div>
    </section>
</div>
