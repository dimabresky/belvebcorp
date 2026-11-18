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

$outlineButton = 'btn h-auto min-h-10 rounded-md border border-accent/60 px-3 py-1 text-[20px] font-medium leading-5 tracking-[-0.8px] text-[var(--color-heading)]';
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

    <section class="card pt-[26px] pr-[41px] pb-[22px] pl-7" aria-labelledby="departments-title">
        <div class="flex min-w-0 flex-wrap items-center gap-5 xl:flex-nowrap xl:gap-[95px]">
            <div class="flex shrink-0 items-center gap-5">
                <div class="flex items-center gap-[15px]">
                    <span class="section-icon size-[45px] rounded-sm"><img src="<?= belvebTemplateImage('icon-users.svg') ?>" width="31" height="31" alt=""></span>
                    <h2 id="departments-title" class="section-title"><?= GetMessage('BELVEB_HOME_DEPARTMENTS') ?></h2>
                </div>
                <form class="relative h-[51px] w-[383px] shrink-0" action="#" method="get">
                    <input class="h-[51px] w-full rounded-md border border-[var(--color-border-soft)] bg-[#fdfdfd] pr-16 pl-[17px] text-[18px] leading-normal text-[var(--color-muted)] placeholder:text-[var(--color-muted)]" type="search" name="q" placeholder="<?= GetMessage('BELVEB_HOME_DEPT_SEARCH_PLACEHOLDER') ?>" aria-label="<?= GetMessage('BELVEB_HOME_DEPT_SEARCH_LABEL') ?>">
                    <button class="absolute top-1/2 right-[11px] inline-flex h-10 w-[45px] -translate-y-1/2 items-center justify-center rounded-[8px] bg-[#4470e2]" type="submit" aria-label="<?= GetMessage('BELVEB_HOME_DEPT_SEARCH_SUBMIT') ?>">
                        <img src="<?= belvebTemplateImage('icon-search-dept.svg') ?>" width="17" height="17" alt="">
                    </button>
                </form>
            </div>
            <a class="<?= $outlineButton ?> ml-auto h-[50px]! w-[257px] shrink-0 text-[25px]! text-[var(--color-foreground)]!" href="#"><?= GetMessage('BELVEB_HOME_DEPARTMENTS_ALL') ?></a>
        </div>
        <div class="mt-[17px] grid grid-cols-1 gap-x-[10px] gap-y-[15px] sm:grid-cols-2 xl:grid-cols-4">
            <?php foreach ($departments as $department) { ?>
                <a class="flex h-[90px] w-full items-center gap-[15px] rounded-sm border border-[var(--color-border-soft)] px-[13px]" href="#">
                    <span class="dept-tile"><img src="<?= belvebTemplateImage($department['icon']) ?>" width="<?= htmlspecialcharsbx($department['width']) ?>" height="<?= htmlspecialcharsbx($department['height']) ?>" alt=""></span>
                    <span>
                        <span class="block text-[25px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-foreground)]"><?= $department['name'] ?></span>
                        <span class="mt-[5px] block text-[15px] leading-[12px] tracking-[-0.18px] text-[#89898f]"><?= $department['count'] ?></span>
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

    <section class="card px-8 pt-5 pb-[30px]" aria-labelledby="shop-title">
        <div class="flex min-w-0 flex-wrap items-center justify-between gap-5">
            <div class="flex min-w-0 flex-wrap items-center gap-[25px]">
                <div class="flex items-center gap-[25px]">
                    <span class="section-icon"><img src="<?= belvebTemplateImage('icon-bag.svg') ?>" width="24" height="24" alt=""></span>
                    <h2 id="shop-title" class="section-title min-w-0"><?= GetMessage('BELVEB_HOME_SHOP') ?></h2>
                </div>
                <div class="flex min-w-0 flex-wrap items-center gap-[10px]">
                    <?php foreach ($shopCategories as $index => $category) { ?>
                        <a class="chip<?= $index === 0 ? ' chip-active' : '' ?>" href="#"><?= $category ?></a>
                    <?php } ?>
                </div>
            </div>
            <a class="<?= $outlineButton ?> shrink-0" href="#"><?= GetMessage('BELVEB_HOME_SHOP_LINK') ?></a>
        </div>
        <div class="mt-[25px] grid grid-cols-1 gap-[14px] md:grid-cols-2 xl:grid-cols-4">
            <?php foreach ($products as $product) { ?>
                <a class="flex min-h-[97px] min-w-0 flex-1 items-center gap-2 rounded-sm border border-[var(--color-border-soft)] px-[5px] py-2" href="#">
                    <img class="size-[82px] shrink-0 object-contain" src="<?= belvebTemplateImage($product['image']) ?>" width="82" height="82" alt="">
                    <span class="min-w-0">
                        <span class="block text-[20px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-heading)]"><?= $product['name'] ?></span>
                        <span class="block text-[15px] leading-5 tracking-[-0.18px] text-[var(--color-caption)]"><?= $product['price'] ?></span>
                    </span>
                </a>
            <?php } ?>
        </div>
    </section>
</div>
