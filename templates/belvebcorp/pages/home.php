<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

/** @global CMain $APPLICATION */

$newsCategories = [
    GetMessage('BELVEB_HOME_NEWS_ALL'),
    GetMessage('BELVEB_HOME_SECURITY'),
    GetMessage('BELVEB_HOME_MARKETING'),
    GetMessage('BELVEB_HOME_FINANCE'),
];

$newsCards = [
    [
        'image' => 'news-security.png',
        'tag' => GetMessage('BELVEB_HOME_SECURITY'),
        'date' => GetMessage('BELVEB_HOME_NEWS_1_DATE'),
        'title' => GetMessage('BELVEB_HOME_NEWS_1_TITLE'),
        'author' => GetMessage('BELVEB_HOME_NEWS_1_AUTHOR'),
        'avatar' => 'avatar-elena.png',
        'likes' => '84',
        'comments' => '4',
        'views' => '127',
    ],
    [
        'image' => 'news-marketing.png',
        'tag' => GetMessage('BELVEB_HOME_MARKETING'),
        'date' => GetMessage('BELVEB_HOME_NEWS_2_DATE'),
        'title' => GetMessage('BELVEB_HOME_NEWS_2_TITLE'),
        'author' => GetMessage('BELVEB_HOME_NEWS_2_AUTHOR'),
        'avatar' => 'avatar-andrey.png',
        'likes' => '84',
        'comments' => '4',
        'views' => '127',
    ],
];

$popularNews = [
    ['title' => GetMessage('BELVEB_HOME_POPULAR_1_TITLE'), 'date' => GetMessage('BELVEB_HOME_POPULAR_1_DATE')],
    ['title' => GetMessage('BELVEB_HOME_POPULAR_2_TITLE'), 'date' => GetMessage('BELVEB_HOME_POPULAR_2_DATE')],
    ['title' => GetMessage('BELVEB_HOME_POPULAR_2_TITLE'), 'date' => GetMessage('BELVEB_HOME_POPULAR_2_DATE')],
];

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

$employees = [
    ['photo' => 'employee-sofia.png', 'name' => GetMessage('BELVEB_HOME_EMPLOYEE_1_NAME'), 'role' => GetMessage('BELVEB_HOME_EMPLOYEE_1_ROLE'), 'unit' => GetMessage('BELVEB_HOME_EMPLOYEE_1_UNIT')],
    ['photo' => 'employee-ksenia.png', 'name' => GetMessage('BELVEB_HOME_EMPLOYEE_2_NAME'), 'role' => GetMessage('BELVEB_HOME_EMPLOYEE_2_ROLE'), 'unit' => GetMessage('BELVEB_HOME_EMPLOYEE_1_UNIT')],
    ['photo' => 'employee-dmitry.png', 'name' => GetMessage('BELVEB_HOME_EMPLOYEE_3_NAME'), 'role' => GetMessage('BELVEB_HOME_EMPLOYEE_3_ROLE'), 'unit' => GetMessage('BELVEB_HOME_EMPLOYEE_3_UNIT')],
    ['photo' => 'employee-alexey.png', 'name' => GetMessage('BELVEB_HOME_EMPLOYEE_4_NAME'), 'role' => GetMessage('BELVEB_HOME_EMPLOYEE_4_ROLE'), 'unit' => GetMessage('BELVEB_HOME_EMPLOYEE_4_UNIT')],
];

$events = [
    ['icon' => 'icon-birthday.svg', 'width' => '19', 'height' => '19', 'title' => GetMessage('BELVEB_HOME_EVENT_BIRTHDAY'), 'meta' => GetMessage('BELVEB_HOME_EVENT_BIRTHDAY_META')],
    ['icon' => 'icon-person.svg', 'width' => '19', 'height' => '19', 'title' => GetMessage('BELVEB_HOME_EVENT_NEW'), 'meta' => GetMessage('BELVEB_HOME_EVENT_NEW_META')],
    ['icon' => 'icon-palm.svg', 'width' => '20', 'height' => '20', 'title' => GetMessage('BELVEB_HOME_EVENT_VACATION'), 'meta' => GetMessage('BELVEB_HOME_EVENT_VACATION_META')],
];

$unions = [
    ['logo' => '', 'icon' => 'icon-heart-hands.svg', 'name' => GetMessage('BELVEB_HOME_UNION_1_NAME'), 'text' => GetMessage('BELVEB_HOME_UNION_1_TEXT')],
    ['logo' => 'union-brsm.png', 'icon' => '', 'name' => GetMessage('BELVEB_HOME_UNION_2_NAME'), 'text' => GetMessage('BELVEB_HOME_UNION_2_TEXT')],
    ['logo' => 'union-belaya-rus.png', 'icon' => '', 'name' => GetMessage('BELVEB_HOME_UNION_3_NAME'), 'text' => GetMessage('BELVEB_HOME_UNION_3_TEXT')],
    ['logo' => 'union-bszh.png', 'icon' => '', 'name' => GetMessage('BELVEB_HOME_UNION_4_NAME'), 'text' => GetMessage('BELVEB_HOME_UNION_4_TEXT')],
    ['logo' => 'union-boov.png', 'icon' => '', 'name' => GetMessage('BELVEB_HOME_UNION_5_NAME'), 'text' => GetMessage('BELVEB_HOME_UNION_5_TEXT')],
];

$leisure = [
    ['image' => 'leisure-play.png', 'tag' => GetMessage('BELVEB_HOME_PLAY'), 'title' => GetMessage('BELVEB_HOME_LEISURE_1_TITLE'), 'date' => GetMessage('BELVEB_HOME_LEISURE_DATE'), 'place' => GetMessage('BELVEB_HOME_LEISURE_1_PLACE')],
    ['image' => 'leisure-tour.png', 'tag' => GetMessage('BELVEB_HOME_TOUR'), 'title' => GetMessage('BELVEB_HOME_LEISURE_2_TITLE'), 'date' => GetMessage('BELVEB_HOME_LEISURE_DATE'), 'place' => GetMessage('BELVEB_HOME_LEISURE_2_PLACE')],
    ['image' => 'leisure-sport.png', 'tag' => GetMessage('BELVEB_HOME_SPORT'), 'title' => GetMessage('BELVEB_HOME_LEISURE_3_TITLE'), 'date' => GetMessage('BELVEB_HOME_LEISURE_DATE'), 'place' => GetMessage('BELVEB_HOME_LEISURE_3_PLACE')],
    ['image' => 'leisure-love.png', 'tag' => GetMessage('BELVEB_HOME_PLAY'), 'title' => GetMessage('BELVEB_HOME_LEISURE_4_TITLE'), 'date' => GetMessage('BELVEB_HOME_LEISURE_DATE'), 'place' => GetMessage('BELVEB_HOME_LEISURE_4_PLACE')],
];

$photos = [
    ['image' => 'photo-training.png', 'tag' => GetMessage('BELVEB_HOME_PHOTO_TRAINING'), 'title' => GetMessage('BELVEB_HOME_PHOTO_1_TITLE'), 'date' => GetMessage('BELVEB_HOME_PHOTO_1_DATE'), 'place' => GetMessage('BELVEB_HOME_PHOTO_1_PLACE')],
    ['image' => 'photo-team.png', 'tag' => GetMessage('BELVEB_HOME_PHOTO_TEAM'), 'title' => GetMessage('BELVEB_HOME_PHOTO_2_TITLE'), 'date' => GetMessage('BELVEB_HOME_PHOTO_2_DATE'), 'place' => GetMessage('BELVEB_HOME_PHOTO_2_PLACE')],
    ['image' => 'photo-expo.png', 'tag' => GetMessage('BELVEB_HOME_PHOTO_EXPO'), 'title' => GetMessage('BELVEB_HOME_PHOTO_3_TITLE'), 'date' => GetMessage('BELVEB_HOME_PHOTO_3_DATE'), 'place' => GetMessage('BELVEB_HOME_PHOTO_3_PLACE')],
    ['image' => 'photo-party.png', 'tag' => GetMessage('BELVEB_HOME_PHOTO_PARTY'), 'title' => GetMessage('BELVEB_HOME_PHOTO_4_TITLE'), 'date' => GetMessage('BELVEB_HOME_PHOTO_4_DATE'), 'place' => GetMessage('BELVEB_HOME_PHOTO_4_PLACE')],
];

$discountCategories = [
    GetMessage('BELVEB_HOME_DISCOUNTS_ALL'),
    GetMessage('BELVEB_HOME_FOOD'),
    GetMessage('BELVEB_HOME_SPORT'),
    GetMessage('BELVEB_HOME_ENTERTAINMENT'),
];

$discounts = [
    ['image' => 'discount-burger.png', 'name' => GetMessage('BELVEB_HOME_DISCOUNT_1_NAME'), 'offer' => GetMessage('BELVEB_HOME_DISCOUNT_1_OFFER'), 'until' => GetMessage('BELVEB_HOME_DISCOUNT_UNTIL_AUG_31')],
    ['image' => 'discount-ozon.png', 'name' => GetMessage('BELVEB_HOME_DISCOUNT_2_NAME'), 'offer' => GetMessage('BELVEB_HOME_DISCOUNT_2_OFFER'), 'until' => GetMessage('BELVEB_HOME_DISCOUNT_UNTIL_AUG_31')],
    ['image' => 'discount-sport.png', 'name' => GetMessage('BELVEB_HOME_DISCOUNT_3_NAME'), 'offer' => GetMessage('BELVEB_HOME_DISCOUNT_3_OFFER'), 'until' => GetMessage('BELVEB_HOME_DISCOUNT_3_UNTIL')],
    ['image' => 'discount-gym.png', 'name' => GetMessage('BELVEB_HOME_DISCOUNT_4_NAME'), 'offer' => GetMessage('BELVEB_HOME_DISCOUNT_2_OFFER'), 'until' => GetMessage('BELVEB_HOME_DISCOUNT_4_UNTIL')],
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
<link rel="stylesheet" href="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH) ?>/js/swiper/swiper-bundle.min.css">
<div class="home">
    <?php
    $heroIblockId = 0;
    if (Loader::includeModule('iblock')) {
        $heroIblock = IblockTable::getList([
            'filter' => ['=CODE' => 'home_hero', '=IBLOCK_TYPE_ID' => 'belveb_resources'],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (is_array($heroIblock)) {
            $heroIblockId = (int) $heroIblock['ID'];
        }
    }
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
                'PROPERTY_CODE' => ['LINK'],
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

    <section class="card flex flex-col gap-[25px] px-[21px] pt-[27px] pb-[29px] xl:flex-row" aria-labelledby="news-title">
        <div class="min-w-0 flex-1">
            <div class="flex min-w-0 flex-wrap items-center gap-[50px]">
                <h2 id="news-title" class="section-title min-w-0"><?= GetMessage('BELVEB_HOME_NEWS_TITLE') ?></h2>
                <div class="flex min-w-0 flex-wrap items-center gap-[10px]">
                    <?php foreach ($newsCategories as $index => $category) { ?>
                        <a class="chip<?= $index === 0 ? ' chip-active h-[35px] min-h-[35px]' : ' min-h-0 px-0 py-0' ?>" href="#"><?= $category ?></a>
                    <?php } ?>
                </div>
            </div>
            <div class="mt-[18px] grid grid-cols-1 gap-[15px] md:grid-cols-2">
                <?php foreach ($newsCards as $card) { ?>
                    <article class="news-card">
                        <img src="<?= belvebTemplateImage($card['image']) ?>" alt="">
                        <span class="absolute top-[9px] right-3 z-[1] inline-flex h-[30px] items-center rounded-md bg-white px-4 text-[15px] leading-5 tracking-[-0.8px] text-[var(--color-accent)]"><?= $card['tag'] ?></span>
                        <div class="news-card-body">
                            <p class="text-[20px] font-medium leading-5 tracking-[-0.8px] text-white/60"><?= $card['date'] ?></p>
                            <h4 class="mt-[5px] text-[25px] font-bold leading-[22px] tracking-[-0.8px]"><?= $card['title'] ?></h4>
                            <div class="mt-[15px] flex items-center justify-between gap-3">
                                <p class="flex items-center gap-[10px] text-[20px] font-medium leading-5 tracking-[-0.8px]">
                                    <img class="size-[25px] rounded-full object-cover" src="<?= belvebTemplateImage($card['avatar']) ?>" width="25" height="25" alt="">
                                    <?= $card['author'] ?>
                                </p>
                                <p class="flex items-center gap-[3px] text-[15px] font-medium leading-5 tracking-[-0.8px] text-[var(--color-border)]">
                                    <img src="<?= belvebTemplateImage('icon-like.svg') ?>" width="15" height="15" alt="">
                                    <?= htmlspecialcharsbx($card['likes']) ?>
                                    <img src="<?= belvebTemplateImage('icon-comment.svg') ?>" width="15" height="15" alt="">
                                    <?= htmlspecialcharsbx($card['comments']) ?>
                                    <img src="<?= belvebTemplateImage('icon-eye.svg') ?>" width="15" height="15" alt="">
                                    <?= htmlspecialcharsbx($card['views']) ?>
                                </p>
                            </div>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </div>
        <div class="flex w-full shrink-0 flex-col border-t border-[var(--color-border-soft)] pt-5 xl:w-[260px] xl:border-t-0 xl:border-l xl:pt-0">
            <h3 class="text-[30px] font-bold leading-[32px] tracking-[-0.8px] text-[var(--color-heading)]"><?= GetMessage('BELVEB_HOME_NEWS_POPULAR') ?></h3>
            <div class="mt-[15px] flex flex-col gap-[15px]">
                <?php foreach ($popularNews as $item) { ?>
                    <a href="#">
                        <p class="text-[20px] font-medium leading-[21px] tracking-[-0.8px] text-[var(--color-heading)]"><?= $item['title'] ?></p>
                        <p class="mt-[5px] text-[15px] font-medium leading-5 tracking-[-0.8px] text-[var(--color-muted)]"><?= $item['date'] ?></p>
                    </a>
                <?php } ?>
            </div>
            <a class="<?= $outlineButton ?> mt-4 w-[222px] text-[var(--color-foreground)]!" href="#"><?= GetMessage('BELVEB_HOME_NEWS_ALL') ?></a>
        </div>
    </section>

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
            <a class="<?= $outlineButton ?> h-[50px]! w-[257px] shrink-0 text-[25px]! text-[var(--color-foreground)]!" href="#"><?= GetMessage('BELVEB_HOME_DEPARTMENTS_ALL') ?></a>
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

    <div class="flex flex-col items-stretch gap-[17px] xl:flex-row xl:items-start">
        <section class="card h-[382px] min-w-0 flex-1 pt-[14px] pr-4 pb-[27px] pl-8" aria-labelledby="employees-title">
            <div class="flex items-center gap-5">
                <span class="section-icon rounded-sm"><img src="<?= belvebTemplateImage('icon-user.svg') ?>" width="22" height="22" alt=""></span>
                <h2 id="employees-title" class="section-title leading-[38px]"><?= GetMessage('BELVEB_HOME_EMPLOYEES') ?></h2>
            </div>
            <p class="mt-[6px] text-[20px] leading-[18px] tracking-[-0.8px] text-[rgba(13,12,84,0.7)]"><?= GetMessage('BELVEB_HOME_EMPLOYEES_NOTE') ?></p>
            <div class="mt-[15px] grid grid-cols-1 gap-x-[30px] gap-y-[26px] lg:grid-cols-2">
                <?php foreach ($employees as $employee) { ?>
                    <article class="flex items-center gap-[21px]">
                        <img class="size-[110px] shrink-0 rounded-full object-cover" src="<?= belvebTemplateImage($employee['photo']) ?>" width="110" height="110" alt="">
                        <div class="min-w-0">
                            <h3 class="text-[20px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-foreground)]"><?= $employee['name'] ?></h3>
                            <p class="mt-[5px] text-[15px] leading-[12px] tracking-[-0.18px] text-[var(--color-foreground)]"><?= $employee['role'] ?></p>
                            <p class="mt-[10px] text-[18px] leading-[12px] tracking-[-0.18px] text-[var(--color-muted)]"><?= $employee['unit'] ?></p>
                            <div class="mt-5 flex items-center gap-[22px]">
                                <span class="flex items-center gap-[9px]">
                                    <a href="#" aria-label="<?= GetMessage('BELVEB_HOME_MAIL') ?>"><img src="<?= belvebTemplateImage('icon-mail.svg') ?>" width="23" height="23" alt=""></a>
                                    <a href="#" aria-label="<?= GetMessage('BELVEB_HOME_CHAT') ?>"><img src="<?= belvebTemplateImage('icon-chat.svg') ?>" width="23" height="23" alt=""></a>
                                    <a href="#" aria-label="<?= GetMessage('BELVEB_HOME_PHONE') ?>"><img src="<?= belvebTemplateImage('icon-phone-outline.svg') ?>" width="23" height="23" alt=""></a>
                                </span>
                                <a class="btn btn-primary-sm w-[105px] shrink-0 text-[15px]! leading-[12px] tracking-[-0.18px]!" href="#"><?= GetMessage('BELVEB_HOME_CONGRATULATE') ?></a>
                            </div>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </section>
        <section class="card flex h-[382px] w-full shrink-0 flex-col pt-[26px] pr-[13px] pb-[21px] pl-[17px] xl:w-[310px]" aria-labelledby="events-title">
            <div class="flex items-center gap-10 text-[25px] font-medium leading-[20px] tracking-[-0.8px] text-[var(--color-heading)]">
                <h2 id="events-title"><?= GetMessage('BELVEB_HOME_EVENTS') ?></h2>
                <a href="#"><?= GetMessage('BELVEB_HOME_CALENDAR') ?></a>
            </div>
            <div class="mt-[9px] h-px bg-[var(--color-border)]">
                <span class="block h-0.5 w-[118px] bg-[var(--color-accent)]"></span>
            </div>
            <ul class="mt-5 flex flex-col gap-5">
                <?php foreach ($events as $event) { ?>
                    <li class="flex items-center gap-[10px]">
                        <span class="inline-flex size-[30px] shrink-0 items-center justify-center rounded-sm bg-[var(--color-border-soft)]">
                            <img src="<?= belvebTemplateImage($event['icon']) ?>" width="<?= htmlspecialcharsbx($event['width']) ?>" height="<?= htmlspecialcharsbx($event['height']) ?>" alt="">
                        </span>
                        <span class="min-w-0 flex-1 text-[18px] font-medium leading-5 tracking-[-0.18px] text-[var(--color-heading)]"><?= $event['title'] ?></span>
                        <span class="shrink-0 text-[15px] font-medium leading-5 tracking-[-0.18px] text-[var(--color-accent)]"><?= $event['meta'] ?></span>
                    </li>
                <?php } ?>
            </ul>
            <a class="<?= $outlineButton ?> mt-auto w-full" href="#"><?= GetMessage('BELVEB_HOME_EVENTS_ALL') ?></a>
        </section>
    </div>

    <section class="card border-[var(--color-border)] pt-[22px] pr-5 pb-[38px] pl-[35px]" aria-labelledby="unions-title">
        <div class="flex min-w-0 flex-wrap items-center justify-between gap-5">
            <div class="flex min-w-0 items-center gap-5">
                <span class="section-icon rounded-[8px]"><img src="<?= belvebTemplateImage('icon-union.svg') ?>" width="21" height="21" alt=""></span>
                <h2 id="unions-title" class="section-title min-w-0 text-[25px] leading-[24px]"><?= GetMessage('BELVEB_HOME_UNIONS') ?></h2>
            </div>
            <a class="btn h-[45px] shrink-0 gap-[6px] rounded-[8px] border border-[#e2e8f0] px-3 py-1 text-[18px] font-medium leading-5 text-[#6366f1]" href="#">
                <img src="<?= belvebTemplateImage('icon-help-circle.svg') ?>" width="15" height="15" alt="">
                <?= GetMessage('BELVEB_HOME_HOW_TO_JOIN') ?>
            </a>
        </div>
        <div class="mt-[25px] grid grid-cols-1 gap-[15px] md:grid-cols-2 xl:grid-cols-5">
            <?php foreach ($unions as $union) { ?>
                <a class="flex h-[200px] min-w-0 flex-1 flex-col rounded-xl border border-[var(--color-border)] bg-[var(--color-canvas)] p-4" href="#">
                    <span class="inline-flex size-[55px] items-center justify-center overflow-hidden rounded-xl bg-white">
                        <?php if ($union['logo'] !== '') { ?>
                            <img src="<?= belvebTemplateImage($union['logo']) ?>" width="47" height="47" alt="">
                        <?php } else { ?>
                            <img src="<?= belvebTemplateImage($union['icon']) ?>" width="33" height="33" alt="">
                        <?php } ?>
                    </span>
                    <span class="mt-3 text-[20px] font-medium leading-5 text-[var(--color-foreground)]"><?= $union['name'] ?></span>
                    <span class="mt-1 text-[15px] leading-[17px] text-[var(--color-muted)]"><?= $union['text'] ?></span>
                    <span class="mt-auto flex items-center gap-0.5 pt-3 text-[12px] font-medium leading-4 text-[#6366f1] opacity-70">
                        <?= GetMessage('BELVEB_HOME_DETAILS') ?>
                        <img src="<?= belvebTemplateImage('icon-chevron-right.svg') ?>" width="13" height="13" alt="">
                    </span>
                </a>
            <?php } ?>
        </div>
    </section>

    <section class="card pt-[23px] pr-[41px] pb-[35px] pl-[35px]" aria-labelledby="leisure-title">
        <div class="flex items-center gap-[25px]">
            <span class="section-icon rounded-sm"><img src="<?= belvebTemplateImage('icon-mask.svg') ?>" width="24" height="24" alt=""></span>
            <h2 id="leisure-title" class="section-title text-[25px]"><?= GetMessage('BELVEB_HOME_LEISURE') ?></h2>
        </div>
        <div class="mt-[15px] grid grid-cols-1 items-stretch gap-5 md:grid-cols-2 xl:grid-cols-4">
            <?php foreach ($leisure as $item) { ?>
                <article class="event-card">
                    <div class="event-card-media">
                        <img src="<?= belvebTemplateImage($item['image']) ?>" alt="">
                        <span class="absolute top-[10px] left-2 inline-flex min-h-[25px] items-center rounded-md bg-[var(--color-canvas)] px-3 py-0.5 text-[13px] leading-5 tracking-[-0.8px] text-[var(--color-foreground)]"><?= $item['tag'] ?></span>
                    </div>
                    <div class="event-card-body min-h-[160px] px-[15px] py-[10px]">
                        <h3 class="text-[15px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-heading)]"><?= $item['title'] ?></h3>
                        <p class="mt-[10px] flex items-center gap-1 text-[15px] leading-[12px] tracking-[-0.18px] text-[#40406a]">
                            <img src="<?= belvebTemplateImage('icon-calendar-sm.svg') ?>" width="15" height="15" alt="">
                            <?= $item['date'] ?>
                        </p>
                        <p class="mt-[10px] flex items-start gap-1 text-[15px] leading-[17px] tracking-[-0.18px] text-[#40406a]">
                            <img class="mt-px shrink-0" src="<?= belvebTemplateImage('icon-pin.svg') ?>" width="16" height="13" alt="">
                            <?= $item['place'] ?>
                        </p>
                        <a class="btn mt-auto h-10 w-full rounded-md bg-[var(--color-accent)] py-2 text-[20px] font-medium leading-5 tracking-[-0.8px] text-white" href="#"><?= GetMessage('BELVEB_HOME_DETAILS') ?></a>
                    </div>
                </article>
            <?php } ?>
        </div>
    </section>

    <section class="card py-[23px] pl-[31px] pr-[31px]" aria-labelledby="photos-title">
        <div class="flex items-center gap-[25px]">
            <span class="section-icon rounded-sm"><img src="<?= belvebTemplateImage('icon-gallery.svg') ?>" width="25" height="25" alt=""></span>
            <h2 id="photos-title" class="section-title"><?= GetMessage('BELVEB_HOME_PHOTOS') ?></h2>
        </div>
        <form class="mt-[10px] flex flex-wrap items-end gap-[19px]" action="#" method="get">
            <label class="block">
                <span class="text-[20px] font-medium leading-normal text-[var(--color-heading)]"><?= GetMessage('BELVEB_HOME_PHOTOS_DATE') ?></span>
                <span class="mt-1 flex h-[45px] w-[230px] shrink-0 items-center justify-between rounded-md border border-[var(--color-border)] px-3 text-[18px] leading-5 tracking-[-0.144px] text-[var(--color-muted)]">
                    <?= GetMessage('BELVEB_HOME_PHOTOS_PICK_DATE') ?>
                    <img src="<?= belvebTemplateImage('icon-calendar-input.svg') ?>" width="20" height="20" alt="">
                </span>
            </label>
            <button class="btn h-[45px] w-[140px] shrink-0 rounded-md border border-[var(--color-primary)] px-3 text-[20px] font-medium leading-5 text-[var(--color-primary)]" type="button"><?= GetMessage('BELVEB_HOME_PHOTOS_APPLY') ?></button>
        </form>
        <div class="mt-[10px] flex flex-wrap items-center gap-[13px]">
            <span class="inline-flex h-[35px] items-center gap-[5px] rounded-md bg-[var(--color-border)] px-3 text-[15px] leading-5 tracking-[-0.8px] text-[var(--color-foreground)]">
                <?= GetMessage('BELVEB_HOME_PHOTOS_LAST_WEEK') ?>
                <img src="<?= belvebTemplateImage('icon-cross.svg') ?>" width="13" height="13" alt="">
            </span>
            <p class="text-[18px] leading-[18px] tracking-[-0.8px] text-[rgba(13,12,84,0.7)]">
                <?= GetMessage('BELVEB_HOME_PHOTOS_FOUND') ?> <span class="font-bold">2</span> <?= GetMessage('BELVEB_HOME_PHOTOS_FOUND_EVENTS') ?>
            </p>
        </div>
        <div class="mt-4 grid grid-cols-1 items-stretch gap-5 md:grid-cols-2 xl:grid-cols-4">
            <?php foreach ($photos as $item) { ?>
                <article class="event-card h-full">
                    <div class="event-card-media">
                        <img src="<?= belvebTemplateImage($item['image']) ?>" alt="">
                        <span class="absolute top-[10px] left-2 inline-flex min-h-[25px] items-center rounded-md bg-[var(--color-canvas)] px-2 py-0.5 text-[10px] leading-5 tracking-[-0.8px] text-[var(--color-foreground)]"><?= $item['tag'] ?></span>
                    </div>
                    <div class="event-card-body min-h-[160px] px-[15px] py-[10px]">
                        <h3 class="text-[15px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-heading)]"><?= $item['title'] ?></h3>
                        <p class="mt-[10px] flex items-center gap-1 text-[11px] leading-[12px] tracking-[-0.18px] text-[#40406a]">
                            <img src="<?= belvebTemplateImage('icon-calendar-sm.svg') ?>" width="15" height="15" alt="">
                            <?= $item['date'] ?>
                        </p>
                        <p class="mt-[10px] flex items-start gap-1 text-[11px] leading-[12px] tracking-[-0.18px] text-[#40406a]">
                            <img class="mt-px shrink-0" src="<?= belvebTemplateImage('icon-pin.svg') ?>" width="16" height="13" alt="">
                            <?= $item['place'] ?>
                        </p>
                        <a class="btn mt-auto h-10 w-full rounded-md bg-[var(--color-accent)] text-[15px] font-medium leading-5 tracking-[-0.8px] text-white" href="#"><?= GetMessage('BELVEB_HOME_PHOTOS_GALLERY') ?></a>
                    </div>
                </article>
            <?php } ?>
        </div>
    </section>

    <section class="card px-8 py-[30px]" aria-labelledby="discounts-title">
        <div class="flex min-w-0 flex-wrap items-center justify-between gap-5">
            <div class="flex min-w-0 flex-wrap items-center gap-[22px]">
                <div class="flex items-center gap-[25px]">
                    <span class="section-icon"><img src="<?= belvebTemplateImage('icon-sale.svg') ?>" width="24" height="24" alt=""></span>
                    <h2 id="discounts-title" class="section-title min-w-0"><?= GetMessage('BELVEB_HOME_DISCOUNTS') ?></h2>
                </div>
                <div class="flex min-w-0 flex-wrap items-center gap-[10px]">
                    <?php foreach ($discountCategories as $index => $category) { ?>
                        <a class="chip<?= $index === 0 ? ' chip-active' : '' ?>" href="#"><?= $category ?></a>
                    <?php } ?>
                </div>
            </div>
            <a class="<?= $outlineButton ?> shrink-0" href="#"><?= GetMessage('BELVEB_HOME_DISCOUNTS_ALL_LINK') ?></a>
        </div>
        <div class="mt-[25px] grid grid-cols-1 gap-[15px] md:grid-cols-2 xl:grid-cols-4">
            <?php foreach ($discounts as $discount) { ?>
                <a class="flex min-h-[90px] min-w-0 flex-1 items-center gap-4 rounded-sm border border-[var(--color-border-soft)] px-5 py-3" href="#">
                    <img class="size-[60px] shrink-0 rounded-sm object-contain" src="<?= belvebTemplateImage($discount['image']) ?>" width="60" height="60" alt="">
                    <span class="min-w-0">
                        <span class="block text-[20px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-heading)]"><?= $discount['name'] ?></span>
                        <span class="block text-[18px] font-medium leading-5 tracking-[-0.18px] text-[var(--color-accent)]"><?= $discount['offer'] ?></span>
                        <span class="block text-[15px] leading-[12px] tracking-[-0.18px] text-[var(--color-caption)]"><?= $discount['until'] ?></span>
                    </span>
                </a>
            <?php } ?>
        </div>
    </section>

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
<script src="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH) ?>/js/swiper/swiper-bundle.min.js"></script>
<script>
    if (document.querySelector('.hero-swiper')) {
        new Swiper('.hero-swiper', {
            slidesPerView: 1,
            pagination: {
                el: '.hero-pagination',
                clickable: true,
            },
            observer: true,
            observeParents: true,
            resizeObserver: true,
        });
    }
</script>
