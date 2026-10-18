<?php

use Bitrix\Main\Localization\Loc;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

Loc::loadMessages(__FILE__);

$m = static function (string $code): string {
    return (string) Loc::getMessage($code);
};

$heroSlide = [
    'image' => 'hero-bg.png',
    'title' => $m('BELVEB_HOME_HERO_TITLE'),
    'day' => $m('BELVEB_HOME_HERO_DAY'),
    'date' => $m('BELVEB_HOME_HERO_DATE'),
    'time' => $m('BELVEB_HOME_HERO_TIME'),
    'meetings' => $m('BELVEB_HOME_HERO_MEETINGS'),
];
$heroSlides = [$heroSlide, $heroSlide, $heroSlide, $heroSlide];

$newsCategories = [
    $m('BELVEB_HOME_NEWS_ALL'),
    $m('BELVEB_HOME_SECURITY'),
    $m('BELVEB_HOME_MARKETING'),
    $m('BELVEB_HOME_FINANCE'),
];

$newsCards = [
    [
        'image' => 'news-security.png',
        'tag' => $m('BELVEB_HOME_SECURITY'),
        'date' => $m('BELVEB_HOME_NEWS_1_DATE'),
        'title' => $m('BELVEB_HOME_NEWS_1_TITLE'),
        'author' => $m('BELVEB_HOME_NEWS_1_AUTHOR'),
        'avatar' => 'avatar-elena.png',
        'likes' => '84',
        'comments' => '4',
        'views' => '127',
    ],
    [
        'image' => 'news-marketing.png',
        'tag' => $m('BELVEB_HOME_MARKETING'),
        'date' => $m('BELVEB_HOME_NEWS_2_DATE'),
        'title' => $m('BELVEB_HOME_NEWS_2_TITLE'),
        'author' => $m('BELVEB_HOME_NEWS_2_AUTHOR'),
        'avatar' => 'avatar-andrey.png',
        'likes' => '84',
        'comments' => '4',
        'views' => '127',
    ],
];

$popularNews = [
    ['title' => $m('BELVEB_HOME_POPULAR_1_TITLE'), 'date' => $m('BELVEB_HOME_POPULAR_1_DATE')],
    ['title' => $m('BELVEB_HOME_POPULAR_2_TITLE'), 'date' => $m('BELVEB_HOME_POPULAR_2_DATE')],
    ['title' => $m('BELVEB_HOME_POPULAR_2_TITLE'), 'date' => $m('BELVEB_HOME_POPULAR_2_DATE')],
];

$departments = [
    ['icon' => 'icon-dept-hr.svg', 'width' => '32', 'height' => '30', 'name' => $m('BELVEB_HOME_DEPT_HR'), 'count' => $m('BELVEB_HOME_DEPT_HR_COUNT')],
    ['icon' => 'icon-dept-it.svg', 'width' => '30', 'height' => '30', 'name' => $m('BELVEB_HOME_DEPT_IT'), 'count' => $m('BELVEB_HOME_DEPT_IT_COUNT')],
    ['icon' => 'icon-dept-retail.svg', 'width' => '34', 'height' => '34', 'name' => $m('BELVEB_HOME_DEPT_RETAIL'), 'count' => $m('BELVEB_HOME_DEPT_RETAIL_COUNT')],
    ['icon' => 'icon-dept-security.svg', 'width' => '30', 'height' => '30', 'name' => $m('BELVEB_HOME_SECURITY'), 'count' => $m('BELVEB_HOME_DEPT_SECURITY_COUNT')],
    ['icon' => 'icon-dept-legal.svg', 'width' => '32', 'height' => '32', 'name' => $m('BELVEB_HOME_DEPT_LEGAL'), 'count' => $m('BELVEB_HOME_DEPT_LEGAL_COUNT')],
    ['icon' => 'icon-dept-support.svg', 'width' => '30', 'height' => '30', 'name' => $m('BELVEB_HOME_DEPT_SUPPORT'), 'count' => $m('BELVEB_HOME_DEPT_SUPPORT_COUNT')],
    ['icon' => 'icon-dept-accounting.svg', 'width' => '29', 'height' => '29', 'name' => $m('BELVEB_HOME_DEPT_ACCOUNTING'), 'count' => $m('BELVEB_HOME_DEPT_ACCOUNTING_COUNT')],
    ['icon' => 'icon-dept-marketing.svg', 'width' => '30', 'height' => '30', 'name' => $m('BELVEB_HOME_MARKETING'), 'count' => $m('BELVEB_HOME_DEPT_MARKETING_COUNT')],
];

$employees = [
    ['photo' => 'employee-sofia.png', 'name' => $m('BELVEB_HOME_EMPLOYEE_1_NAME'), 'role' => $m('BELVEB_HOME_EMPLOYEE_1_ROLE'), 'unit' => $m('BELVEB_HOME_EMPLOYEE_1_UNIT')],
    ['photo' => 'employee-ksenia.png', 'name' => $m('BELVEB_HOME_EMPLOYEE_2_NAME'), 'role' => $m('BELVEB_HOME_EMPLOYEE_2_ROLE'), 'unit' => $m('BELVEB_HOME_EMPLOYEE_1_UNIT')],
    ['photo' => 'employee-dmitry.png', 'name' => $m('BELVEB_HOME_EMPLOYEE_3_NAME'), 'role' => $m('BELVEB_HOME_EMPLOYEE_3_ROLE'), 'unit' => $m('BELVEB_HOME_EMPLOYEE_3_UNIT')],
    ['photo' => 'employee-alexey.png', 'name' => $m('BELVEB_HOME_EMPLOYEE_4_NAME'), 'role' => $m('BELVEB_HOME_EMPLOYEE_4_ROLE'), 'unit' => $m('BELVEB_HOME_EMPLOYEE_4_UNIT')],
];

$events = [
    ['icon' => 'icon-birthday.svg', 'width' => '19', 'height' => '19', 'title' => $m('BELVEB_HOME_EVENT_BIRTHDAY'), 'meta' => $m('BELVEB_HOME_EVENT_BIRTHDAY_META')],
    ['icon' => 'icon-person.svg', 'width' => '19', 'height' => '19', 'title' => $m('BELVEB_HOME_EVENT_NEW'), 'meta' => $m('BELVEB_HOME_EVENT_NEW_META')],
    ['icon' => 'icon-palm.svg', 'width' => '20', 'height' => '20', 'title' => $m('BELVEB_HOME_EVENT_VACATION'), 'meta' => $m('BELVEB_HOME_EVENT_VACATION_META')],
];

$unions = [
    ['logo' => '', 'icon' => 'icon-heart-hands.svg', 'name' => $m('BELVEB_HOME_UNION_1_NAME'), 'text' => $m('BELVEB_HOME_UNION_1_TEXT')],
    ['logo' => 'union-brsm.png', 'icon' => '', 'name' => $m('BELVEB_HOME_UNION_2_NAME'), 'text' => $m('BELVEB_HOME_UNION_2_TEXT')],
    ['logo' => 'union-belaya-rus.png', 'icon' => '', 'name' => $m('BELVEB_HOME_UNION_3_NAME'), 'text' => $m('BELVEB_HOME_UNION_3_TEXT')],
    ['logo' => 'union-bszh.png', 'icon' => '', 'name' => $m('BELVEB_HOME_UNION_4_NAME'), 'text' => $m('BELVEB_HOME_UNION_4_TEXT')],
    ['logo' => 'union-boov.png', 'icon' => '', 'name' => $m('BELVEB_HOME_UNION_5_NAME'), 'text' => $m('BELVEB_HOME_UNION_5_TEXT')],
];

$leisure = [
    ['image' => 'leisure-play.png', 'tag' => $m('BELVEB_HOME_PLAY'), 'title' => $m('BELVEB_HOME_LEISURE_1_TITLE'), 'date' => $m('BELVEB_HOME_LEISURE_DATE'), 'place' => $m('BELVEB_HOME_LEISURE_1_PLACE')],
    ['image' => 'leisure-tour.png', 'tag' => $m('BELVEB_HOME_TOUR'), 'title' => $m('BELVEB_HOME_LEISURE_2_TITLE'), 'date' => $m('BELVEB_HOME_LEISURE_DATE'), 'place' => $m('BELVEB_HOME_LEISURE_2_PLACE')],
    ['image' => 'leisure-sport.png', 'tag' => $m('BELVEB_HOME_SPORT'), 'title' => $m('BELVEB_HOME_LEISURE_3_TITLE'), 'date' => $m('BELVEB_HOME_LEISURE_DATE'), 'place' => $m('BELVEB_HOME_LEISURE_3_PLACE')],
    ['image' => 'leisure-love.png', 'tag' => $m('BELVEB_HOME_PLAY'), 'title' => $m('BELVEB_HOME_LEISURE_4_TITLE'), 'date' => $m('BELVEB_HOME_LEISURE_DATE'), 'place' => $m('BELVEB_HOME_LEISURE_4_PLACE')],
];

$photos = [
    ['image' => 'photo-training.png', 'tag' => $m('BELVEB_HOME_PHOTO_TRAINING'), 'title' => $m('BELVEB_HOME_PHOTO_1_TITLE'), 'date' => $m('BELVEB_HOME_PHOTO_1_DATE'), 'place' => $m('BELVEB_HOME_PHOTO_1_PLACE')],
    ['image' => 'photo-team.png', 'tag' => $m('BELVEB_HOME_PHOTO_TEAM'), 'title' => $m('BELVEB_HOME_PHOTO_2_TITLE'), 'date' => $m('BELVEB_HOME_PHOTO_2_DATE'), 'place' => $m('BELVEB_HOME_PHOTO_2_PLACE')],
    ['image' => 'photo-expo.png', 'tag' => $m('BELVEB_HOME_PHOTO_EXPO'), 'title' => $m('BELVEB_HOME_PHOTO_3_TITLE'), 'date' => $m('BELVEB_HOME_PHOTO_3_DATE'), 'place' => $m('BELVEB_HOME_PHOTO_3_PLACE')],
    ['image' => 'photo-party.png', 'tag' => $m('BELVEB_HOME_PHOTO_PARTY'), 'title' => $m('BELVEB_HOME_PHOTO_4_TITLE'), 'date' => $m('BELVEB_HOME_PHOTO_4_DATE'), 'place' => $m('BELVEB_HOME_PHOTO_4_PLACE')],
];

$discountCategories = [
    $m('BELVEB_HOME_DISCOUNTS_ALL'),
    $m('BELVEB_HOME_FOOD'),
    $m('BELVEB_HOME_SPORT'),
    $m('BELVEB_HOME_ENTERTAINMENT'),
];

$discounts = [
    ['image' => 'discount-burger.png', 'name' => $m('BELVEB_HOME_DISCOUNT_1_NAME'), 'offer' => $m('BELVEB_HOME_DISCOUNT_1_OFFER'), 'until' => $m('BELVEB_HOME_DISCOUNT_UNTIL_AUG_31')],
    ['image' => 'discount-ozon.png', 'name' => $m('BELVEB_HOME_DISCOUNT_2_NAME'), 'offer' => $m('BELVEB_HOME_DISCOUNT_2_OFFER'), 'until' => $m('BELVEB_HOME_DISCOUNT_UNTIL_AUG_31')],
    ['image' => 'discount-sport.png', 'name' => $m('BELVEB_HOME_DISCOUNT_3_NAME'), 'offer' => $m('BELVEB_HOME_DISCOUNT_3_OFFER'), 'until' => $m('BELVEB_HOME_DISCOUNT_3_UNTIL')],
    ['image' => 'discount-gym.png', 'name' => $m('BELVEB_HOME_DISCOUNT_4_NAME'), 'offer' => $m('BELVEB_HOME_DISCOUNT_2_OFFER'), 'until' => $m('BELVEB_HOME_DISCOUNT_4_UNTIL')],
];

$shopCategories = [
    $m('BELVEB_HOME_SHOP_ALL'),
    $m('BELVEB_HOME_SHOP_STATIONERY'),
    $m('BELVEB_HOME_SHOP_TECH'),
    $m('BELVEB_HOME_SHOP_SOUVENIRS'),
];

$products = [
    ['image' => 'shop-hoodie.png', 'name' => $m('BELVEB_HOME_PRODUCT_1_NAME'), 'price' => $m('BELVEB_HOME_PRODUCT_1_PRICE')],
    ['image' => 'shop-mug.png', 'name' => $m('BELVEB_HOME_PRODUCT_2_NAME'), 'price' => $m('BELVEB_HOME_PRODUCT_2_PRICE')],
    ['image' => 'shop-powerbank.png', 'name' => $m('BELVEB_HOME_PRODUCT_3_NAME'), 'price' => $m('BELVEB_HOME_PRODUCT_3_PRICE')],
    ['image' => 'shop-notebook.png', 'name' => $m('BELVEB_HOME_PRODUCT_4_NAME'), 'price' => $m('BELVEB_HOME_PRODUCT_4_PRICE')],
];

$outlineButton = 'btn h-10 rounded-md border border-accent/60 text-[20px] font-medium tracking-[-0.8px] text-[var(--color-heading)]';
?>
<link rel="stylesheet" href="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH) ?>/js/swiper/swiper-bundle.min.css">
<div class="home">
    <section class="swiper hero-swiper" aria-label="<?= htmlspecialcharsbx($m('BELVEB_HOME_HERO_LABEL')) ?>">
        <div class="swiper-wrapper">
            <?php foreach ($heroSlides as $slide) { ?>
                <div class="swiper-slide">
                    <img src="<?= belvebTemplateImage($slide['image']) ?>" alt="">
                    <div class="hero-copy">
                        <h1 class="hero-title whitespace-pre-line"><?= htmlspecialcharsbx($slide['title']) ?></h1>
                        <div class="mt-[90px] flex h-[95px] w-[305px] items-center gap-[18px] rounded-md bg-white px-4">
                            <span class="inline-flex size-[70px] shrink-0 items-center justify-center rounded-sm bg-[var(--color-tint)]">
                                <img src="<?= belvebTemplateImage('icon-calendar-lg.svg') ?>" width="39" height="39" alt="">
                            </span>
                            <div>
                                <p class="text-title"><?= htmlspecialcharsbx($slide['day']) ?></p>
                                <p class="text-[15px] leading-[12px] tracking-[-0.18px] text-[var(--color-muted)]"><?= htmlspecialcharsbx($slide['date']) ?></p>
                                <p class="text-[15px] leading-[12px] text-[var(--color-muted-soft)]"><?= htmlspecialcharsbx($slide['time']) ?></p>
                                <p class="mt-1 flex items-center gap-[5px] text-[15px] leading-[12px] tracking-[-0.18px] whitespace-nowrap text-[var(--color-accent)]">
                                    <img src="<?= belvebTemplateImage('icon-dot.svg') ?>" width="4" height="4" alt="">
                                    <?= htmlspecialcharsbx($slide['meetings']) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
        <div class="hero-pagination swiper-pagination"></div>
    </section>

    <section class="card flex gap-[25px] px-[27px] pt-5 pb-[18px]" aria-labelledby="news-title">
        <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-5">
                <h2 id="news-title" class="section-title"><?= htmlspecialcharsbx($m('BELVEB_HOME_NEWS_TITLE')) ?></h2>
                <div class="flex items-center gap-[10px]">
                    <?php foreach ($newsCategories as $index => $category) { ?>
                        <a class="chip<?= $index === 0 ? ' chip-active' : '' ?>" href="#"><?= htmlspecialcharsbx($category) ?></a>
                    <?php } ?>
                </div>
            </div>
            <div class="mt-[23px] flex gap-5">
                <?php foreach ($newsCards as $card) { ?>
                    <article class="news-card">
                        <img src="<?= belvebTemplateImage($card['image']) ?>" alt="">
                        <span class="absolute top-[9px] right-3 z-[1] inline-flex h-[31px] items-center rounded-md bg-white px-6 text-[13px] leading-5 tracking-[-0.8px] text-[var(--color-accent)]"><?= htmlspecialcharsbx($card['tag']) ?></span>
                        <div class="news-card-body">
                            <p class="text-[15px] font-medium leading-5 tracking-[-0.8px] text-white/60"><?= htmlspecialcharsbx($card['date']) ?></p>
                            <h3 class="mt-[5px] w-[273px] text-[20px] font-medium leading-[22px] tracking-[-0.8px]"><?= htmlspecialcharsbx($card['title']) ?></h3>
                            <div class="mt-[15px] flex items-center justify-between gap-3">
                                <p class="flex items-center gap-[10px] text-[20px] font-medium leading-5 tracking-[-0.8px]">
                                    <img class="size-[25px] rounded-full object-cover" src="<?= belvebTemplateImage($card['avatar']) ?>" width="25" height="25" alt="">
                                    <?= htmlspecialcharsbx($card['author']) ?>
                                </p>
                                <p class="flex items-center gap-[3px] text-[10px] font-medium leading-5 tracking-[-0.8px] text-[var(--color-border)]">
                                    <img src="<?= belvebTemplateImage('icon-like.svg') ?>" width="15" height="15" alt="">
                                    <?= htmlspecialcharsbx($card['likes']) ?>
                                    <img class="ml-1" src="<?= belvebTemplateImage('icon-comment.svg') ?>" width="15" height="15" alt="">
                                    <?= htmlspecialcharsbx($card['comments']) ?>
                                    <img class="ml-1" src="<?= belvebTemplateImage('icon-eye.svg') ?>" width="15" height="15" alt="">
                                    <?= htmlspecialcharsbx($card['views']) ?>
                                </p>
                            </div>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </div>
        <div class="flex w-[260px] shrink-0 flex-col border-l border-[var(--color-border)] pl-[25px]">
            <h2 class="text-[25px] font-medium leading-5 tracking-[-0.8px] text-[var(--color-heading)]"><?= htmlspecialcharsbx($m('BELVEB_HOME_NEWS_POPULAR')) ?></h2>
            <div class="mt-[15px] flex flex-col gap-[15px]">
                <?php foreach ($popularNews as $item) { ?>
                    <a href="#">
                        <p class="text-[18px] font-medium leading-[21px] tracking-[-0.8px] text-[var(--color-heading)]"><?= htmlspecialcharsbx($item['title']) ?></p>
                        <p class="mt-[5px] text-[13px] font-medium leading-5 tracking-[-0.8px] text-[#848383]"><?= htmlspecialcharsbx($item['date']) ?></p>
                    </a>
                <?php } ?>
            </div>
            <a class="<?= $outlineButton ?> mt-4 w-[222px]" href="#"><?= htmlspecialcharsbx($m('BELVEB_HOME_NEWS_ALL')) ?></a>
        </div>
    </section>

    <section class="card px-7 pt-[26px] pb-[22px]" aria-labelledby="departments-title">
        <div class="flex items-center justify-between gap-5">
            <div class="flex items-center gap-[35px]">
                <div class="flex items-center gap-[25px]">
                    <span class="section-icon"><img src="<?= belvebTemplateImage('icon-users.svg') ?>" width="24" height="24" alt=""></span>
                    <h2 id="departments-title" class="section-title"><?= htmlspecialcharsbx($m('BELVEB_HOME_DEPARTMENTS')) ?></h2>
                </div>
                <form class="relative h-10 w-[289px]" action="#" method="get">
                    <input class="h-[39px] w-full rounded-md border border-[var(--color-border-soft)] bg-white pr-14 pl-[15px] text-[15px] text-[rgba(0,0,0,0.57)]" type="search" name="q" placeholder="<?= htmlspecialcharsbx($m('BELVEB_HOME_DEPT_SEARCH_PLACEHOLDER')) ?>" aria-label="<?= htmlspecialcharsbx($m('BELVEB_HOME_DEPT_SEARCH_LABEL')) ?>">
                    <button class="absolute top-1 right-2 inline-flex h-[30px] w-10 items-center justify-center rounded-md bg-[#4470e2]" type="submit" aria-label="<?= htmlspecialcharsbx($m('BELVEB_HOME_DEPT_SEARCH_SUBMIT')) ?>">
                        <img src="<?= belvebTemplateImage('icon-search-dept.svg') ?>" width="17" height="17" alt="">
                    </button>
                </form>
            </div>
            <a class="<?= $outlineButton ?> w-[230px]" href="#"><?= htmlspecialcharsbx($m('BELVEB_HOME_DEPARTMENTS_ALL')) ?></a>
        </div>
        <div class="mt-[17px] grid grid-cols-4 gap-x-[35px] gap-y-[18px]">
            <?php foreach ($departments as $department) { ?>
                <a class="flex h-20 w-[240px] items-center gap-[15px] rounded-sm border border-[var(--color-border-soft)] px-[13px]" href="#">
                    <span class="dept-tile"><img src="<?= belvebTemplateImage($department['icon']) ?>" width="<?= htmlspecialcharsbx($department['width']) ?>" height="<?= htmlspecialcharsbx($department['height']) ?>" alt=""></span>
                    <span>
                        <span class="block text-title text-[var(--color-foreground)]"><?= htmlspecialcharsbx($department['name']) ?></span>
                        <span class="mt-[5px] block text-[15px] leading-3 tracking-[-0.18px] text-[var(--color-caption)]"><?= htmlspecialcharsbx($department['count']) ?></span>
                    </span>
                </a>
            <?php } ?>
        </div>
    </section>

    <div class="flex items-start gap-[17px]">
        <section class="card min-w-0 flex-1 px-8 pt-[14px] pb-[27px]" aria-labelledby="employees-title">
            <div class="flex items-center gap-5">
                <span class="section-icon"><img src="<?= belvebTemplateImage('icon-user.svg') ?>" width="22" height="22" alt=""></span>
                <h2 id="employees-title" class="section-title"><?= htmlspecialcharsbx($m('BELVEB_HOME_EMPLOYEES')) ?></h2>
            </div>
            <p class="mt-[6px] text-[15px] leading-[18px] tracking-[-0.8px] text-[rgba(13,12,84,0.7)]"><?= htmlspecialcharsbx($m('BELVEB_HOME_EMPLOYEES_NOTE')) ?></p>
            <div class="mt-[15px] grid grid-cols-2 gap-x-[30px] gap-y-[26px]">
                <?php foreach ($employees as $employee) { ?>
                    <article class="flex items-center gap-[21px]">
                        <img class="size-[110px] shrink-0 rounded-full object-cover" src="<?= belvebTemplateImage($employee['photo']) ?>" width="110" height="110" alt="">
                        <div class="min-w-0">
                            <h3 class="text-title text-[var(--color-foreground)]"><?= htmlspecialcharsbx($employee['name']) ?></h3>
                            <p class="mt-[5px] text-[15px] leading-3 tracking-[-0.18px] text-[var(--color-foreground)]"><?= htmlspecialcharsbx($employee['role']) ?></p>
                            <p class="mt-[10px] text-[18px] leading-3 tracking-[-0.18px] text-[var(--color-muted)]"><?= htmlspecialcharsbx($employee['unit']) ?></p>
                            <div class="mt-5 flex items-center gap-[22px]">
                                <span class="flex items-center gap-[9px]">
                                    <a href="#" aria-label="<?= htmlspecialcharsbx($m('BELVEB_HOME_MAIL')) ?>"><img src="<?= belvebTemplateImage('icon-mail.svg') ?>" width="23" height="23" alt=""></a>
                                    <a href="#" aria-label="<?= htmlspecialcharsbx($m('BELVEB_HOME_CHAT')) ?>"><img src="<?= belvebTemplateImage('icon-chat.svg') ?>" width="23" height="23" alt=""></a>
                                    <a href="#" aria-label="<?= htmlspecialcharsbx($m('BELVEB_HOME_PHONE')) ?>"><img src="<?= belvebTemplateImage('icon-phone-outline.svg') ?>" width="23" height="23" alt=""></a>
                                </span>
                                <a class="btn btn-primary-sm w-[105px]" href="#"><?= htmlspecialcharsbx($m('BELVEB_HOME_CONGRATULATE')) ?></a>
                            </div>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </section>
        <section class="card flex h-[382px] w-[310px] flex-col px-[17px] pt-[26px] pb-5" aria-labelledby="events-title">
            <div class="flex gap-[65px] text-[20px] font-medium leading-5 tracking-[-0.8px] text-[var(--color-heading)]">
                <h2 id="events-title"><?= htmlspecialcharsbx($m('BELVEB_HOME_EVENTS')) ?></h2>
                <a href="#"><?= htmlspecialcharsbx($m('BELVEB_HOME_CALENDAR')) ?></a>
            </div>
            <div class="mt-[9px] h-px bg-[var(--color-border)]">
                <span class="block h-0.5 w-[118px] bg-[var(--color-accent)]"></span>
            </div>
            <ul class="mt-5 flex flex-col gap-5">
                <?php foreach ($events as $event) { ?>
                    <li class="flex items-center gap-[10px]">
                        <span class="inline-flex size-[30px] shrink-0 items-center justify-center rounded-sm bg-[var(--color-tint)]">
                            <img src="<?= belvebTemplateImage($event['icon']) ?>" width="<?= htmlspecialcharsbx($event['width']) ?>" height="<?= htmlspecialcharsbx($event['height']) ?>" alt="">
                        </span>
                        <span class="text-[18px] font-medium leading-5 tracking-[-0.18px] text-[var(--color-heading)]"><?= htmlspecialcharsbx($event['title']) ?></span>
                        <span class="ml-auto text-[15px] font-medium leading-4 tracking-[-0.18px] text-[var(--color-accent)]"><?= htmlspecialcharsbx($event['meta']) ?></span>
                    </li>
                <?php } ?>
            </ul>
            <a class="<?= $outlineButton ?> mt-auto w-full" href="#"><?= htmlspecialcharsbx($m('BELVEB_HOME_EVENTS_ALL')) ?></a>
        </section>
    </div>

    <section class="card px-[35px] pt-[22px] pb-[38px]" aria-labelledby="unions-title">
        <div class="flex items-center justify-between gap-5">
            <div class="flex items-center gap-5">
                <span class="section-icon"><img src="<?= belvebTemplateImage('icon-union.svg') ?>" width="21" height="21" alt=""></span>
                <h2 id="unions-title" class="text-[25px] font-medium leading-6 text-[var(--color-heading)]"><?= htmlspecialcharsbx($m('BELVEB_HOME_UNIONS')) ?></h2>
            </div>
            <a class="btn h-[45px] gap-[6px] rounded-md border border-[#e2e8f0] px-3 text-[14px] font-medium leading-5 text-[#6366f1]" href="#">
                <img src="<?= belvebTemplateImage('icon-help-circle.svg') ?>" width="15" height="15" alt="">
                <?= htmlspecialcharsbx($m('BELVEB_HOME_HOW_TO_JOIN')) ?>
            </a>
        </div>
        <div class="mt-[25px] flex gap-[15px]">
            <?php foreach ($unions as $union) { ?>
                <a class="flex h-[200px] w-[205px] flex-col rounded-xl border border-[var(--color-border)] bg-[var(--color-canvas)] p-4" href="#">
                    <span class="inline-flex size-[55px] items-center justify-center overflow-hidden rounded-xl bg-white">
                        <?php if ($union['logo'] !== '') { ?>
                            <img src="<?= belvebTemplateImage($union['logo']) ?>" width="47" height="47" alt="">
                        <?php } else { ?>
                            <img src="<?= belvebTemplateImage($union['icon']) ?>" width="33" height="33" alt="">
                        <?php } ?>
                    </span>
                    <span class="mt-3 text-[14px] font-medium leading-5 text-[var(--color-foreground)]"><?= htmlspecialcharsbx($union['name']) ?></span>
                    <span class="mt-1 line-clamp-3 text-[12px] leading-[16.5px] text-[var(--color-muted)]"><?= htmlspecialcharsbx($union['text']) ?></span>
                    <span class="mt-auto flex items-center gap-0.5 text-[12px] font-medium leading-4 text-[#6366f1] opacity-70">
                        <?= htmlspecialcharsbx($m('BELVEB_HOME_DETAILS')) ?>
                        <img src="<?= belvebTemplateImage('icon-chevron-right.svg') ?>" width="13" height="13" alt="">
                    </span>
                </a>
            <?php } ?>
        </div>
    </section>

    <section class="card px-[35px] pt-[23px] pb-[35px]" aria-labelledby="leisure-title">
        <div class="flex items-center gap-[25px]">
            <span class="section-icon"><img src="<?= belvebTemplateImage('icon-mask.svg') ?>" width="24" height="24" alt=""></span>
            <h2 id="leisure-title" class="section-title"><?= htmlspecialcharsbx($m('BELVEB_HOME_LEISURE')) ?></h2>
        </div>
        <div class="mt-[15px] flex gap-5">
            <?php foreach ($leisure as $item) { ?>
                <article class="event-card">
                    <div class="event-card-media">
                        <img src="<?= belvebTemplateImage($item['image']) ?>" alt="">
                        <span class="absolute top-[10px] left-2 inline-flex h-[25px] items-center rounded-md bg-[var(--color-canvas)] px-3 text-[13px] leading-5 tracking-[-0.8px] text-[var(--color-foreground)]"><?= htmlspecialcharsbx($item['tag']) ?></span>
                    </div>
                    <div class="event-card-body">
                        <h3 class="text-[15px] font-medium leading-4 tracking-[-0.18px] text-[var(--color-heading)]"><?= htmlspecialcharsbx($item['title']) ?></h3>
                        <p class="mt-[10px] flex items-center gap-1 text-[13px] leading-3 tracking-[-0.18px] text-[#40406a]">
                            <img src="<?= belvebTemplateImage('icon-calendar-sm.svg') ?>" width="15" height="15" alt="">
                            <?= htmlspecialcharsbx($item['date']) ?>
                        </p>
                        <p class="mt-[10px] flex items-start gap-1 text-[11px] leading-3 tracking-[-0.18px] text-[#40406a]">
                            <img class="mt-px shrink-0" src="<?= belvebTemplateImage('icon-pin.svg') ?>" width="16" height="13" alt="">
                            <?= htmlspecialcharsbx($item['place']) ?>
                        </p>
                        <a class="btn mt-auto h-10 w-full rounded-md bg-[var(--color-accent)] text-[15px] font-medium tracking-[-0.8px] text-white" href="#"><?= htmlspecialcharsbx($m('BELVEB_HOME_DETAILS')) ?></a>
                    </div>
                </article>
            <?php } ?>
        </div>
    </section>

    <section class="card py-[23px] pl-[31px] pr-[31px]" aria-labelledby="photos-title">
        <div class="flex items-center gap-[25px]">
            <span class="section-icon"><img src="<?= belvebTemplateImage('icon-gallery.svg') ?>" width="25" height="25" alt=""></span>
            <h2 id="photos-title" class="section-title"><?= htmlspecialcharsbx($m('BELVEB_HOME_PHOTOS')) ?></h2>
        </div>
        <form class="mt-[10px] flex items-end gap-[19px]" action="#" method="get">
            <label class="block">
                <span class="text-[15px] font-medium text-[var(--color-heading)]"><?= htmlspecialcharsbx($m('BELVEB_HOME_PHOTOS_DATE')) ?></span>
                <span class="mt-1 flex h-[45px] w-[230px] items-center justify-between rounded-md border border-[var(--color-border)] px-3 text-[13px] tracking-[-0.1px] text-[var(--color-muted)]">
                    <?= htmlspecialcharsbx($m('BELVEB_HOME_PHOTOS_PICK_DATE')) ?>
                    <img src="<?= belvebTemplateImage('icon-calendar-input.svg') ?>" width="20" height="20" alt="">
                </span>
            </label>
            <button class="btn h-[45px] w-[111px] rounded-md border border-[var(--color-primary)] text-[15px] font-medium text-[var(--color-primary)]" type="button"><?= htmlspecialcharsbx($m('BELVEB_HOME_PHOTOS_APPLY')) ?></button>
        </form>
        <p class="mt-[10px] flex items-center gap-[13px] text-[15px] leading-[18px] tracking-[-0.8px] text-[rgba(13,12,84,0.7)]">
            <span class="inline-flex h-[30px] items-center gap-[5px] rounded-md bg-[var(--color-border)] px-[7px] text-[13px] leading-5 tracking-[-0.8px] text-[var(--color-foreground)]">
                <?= htmlspecialcharsbx($m('BELVEB_HOME_PHOTOS_LAST_WEEK')) ?>
                <img src="<?= belvebTemplateImage('icon-cross.svg') ?>" width="13" height="13" alt="">
            </span>
            <?= htmlspecialcharsbx($m('BELVEB_HOME_PHOTOS_FOUND')) ?> <span class="font-medium">2</span> <?= htmlspecialcharsbx($m('BELVEB_HOME_PHOTOS_FOUND_EVENTS')) ?>
        </p>
        <div class="mt-4 flex gap-5">
            <?php foreach ($photos as $item) { ?>
                <article class="event-card">
                    <div class="event-card-media">
                        <img src="<?= belvebTemplateImage($item['image']) ?>" alt="">
                        <span class="absolute top-[10px] left-2 inline-flex h-[25px] items-center rounded-md bg-[var(--color-canvas)] px-2 text-[10px] leading-5 tracking-[-0.8px] text-[var(--color-foreground)]"><?= htmlspecialcharsbx($item['tag']) ?></span>
                    </div>
                    <div class="event-card-body">
                        <h3 class="text-[15px] font-medium leading-4 tracking-[-0.18px] text-[var(--color-heading)]"><?= htmlspecialcharsbx($item['title']) ?></h3>
                        <p class="mt-[10px] flex items-center gap-1 text-[11px] leading-3 tracking-[-0.18px] text-[#40406a]">
                            <img src="<?= belvebTemplateImage('icon-calendar-sm.svg') ?>" width="15" height="15" alt="">
                            <?= htmlspecialcharsbx($item['date']) ?>
                        </p>
                        <p class="mt-[10px] flex items-start gap-1 text-[11px] leading-3 tracking-[-0.18px] text-[#40406a]">
                            <img class="mt-px shrink-0" src="<?= belvebTemplateImage('icon-pin.svg') ?>" width="16" height="13" alt="">
                            <?= htmlspecialcharsbx($item['place']) ?>
                        </p>
                        <a class="btn mt-auto h-10 w-full rounded-md bg-[var(--color-accent)] text-[15px] font-medium tracking-[-0.8px] text-white" href="#"><?= htmlspecialcharsbx($m('BELVEB_HOME_PHOTOS_GALLERY')) ?></a>
                    </div>
                </article>
            <?php } ?>
        </div>
    </section>

    <section class="card px-8 py-[30px]" aria-labelledby="discounts-title">
        <div class="flex items-center justify-between gap-5">
            <div class="flex items-center gap-[22px]">
                <div class="flex items-center gap-[25px]">
                    <span class="section-icon"><img src="<?= belvebTemplateImage('icon-sale.svg') ?>" width="24" height="24" alt=""></span>
                    <h2 id="discounts-title" class="section-title"><?= htmlspecialcharsbx($m('BELVEB_HOME_DISCOUNTS')) ?></h2>
                </div>
                <div class="flex items-center gap-[10px]">
                    <?php foreach ($discountCategories as $index => $category) { ?>
                        <a class="chip<?= $index === 0 ? ' chip-active' : '' ?>" href="#"><?= htmlspecialcharsbx($category) ?></a>
                    <?php } ?>
                </div>
            </div>
            <a class="<?= $outlineButton ?> w-[190px]" href="#"><?= htmlspecialcharsbx($m('BELVEB_HOME_DISCOUNTS_ALL_LINK')) ?></a>
        </div>
        <div class="mt-[25px] flex gap-[15px]">
            <?php foreach ($discounts as $discount) { ?>
                <a class="flex h-[90px] w-[260px] items-center gap-4 rounded-sm border border-[var(--color-border-soft)] px-5" href="#">
                    <img class="size-[60px] rounded-sm object-cover" src="<?= belvebTemplateImage($discount['image']) ?>" width="60" height="60" alt="">
                    <span>
                        <span class="block text-[20px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-heading)]"><?= htmlspecialcharsbx($discount['name']) ?></span>
                        <span class="block text-[18px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-accent)]"><?= htmlspecialcharsbx($discount['offer']) ?></span>
                        <span class="block text-[12px] leading-3 tracking-[-0.18px] text-[var(--color-caption)]"><?= htmlspecialcharsbx($discount['until']) ?></span>
                    </span>
                </a>
            <?php } ?>
        </div>
    </section>

    <section class="card px-8 pt-5 pb-[30px]" aria-labelledby="shop-title">
        <div class="flex items-center justify-between gap-5">
            <div class="flex items-center gap-[25px]">
                <div class="flex items-center gap-[25px]">
                    <span class="section-icon"><img src="<?= belvebTemplateImage('icon-bag.svg') ?>" width="24" height="24" alt=""></span>
                    <h2 id="shop-title" class="section-title"><?= htmlspecialcharsbx($m('BELVEB_HOME_SHOP')) ?></h2>
                </div>
                <div class="flex items-center gap-[10px]">
                    <?php foreach ($shopCategories as $index => $category) { ?>
                        <a class="chip<?= $index === 0 ? ' chip-active' : '' ?>" href="#"><?= htmlspecialcharsbx($category) ?></a>
                    <?php } ?>
                </div>
            </div>
            <a class="<?= $outlineButton ?> w-[210px]" href="#"><?= htmlspecialcharsbx($m('BELVEB_HOME_SHOP_LINK')) ?></a>
        </div>
        <div class="mt-[25px] flex gap-[14px]">
            <?php foreach ($products as $product) { ?>
                <a class="flex h-[97px] w-[260px] items-center gap-2 rounded-sm border border-[var(--color-border-soft)] px-[5px]" href="#">
                    <img class="size-[82px] object-cover" src="<?= belvebTemplateImage($product['image']) ?>" width="82" height="82" alt="">
                    <span>
                        <span class="block text-[15px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-heading)]"><?= htmlspecialcharsbx($product['name']) ?></span>
                        <span class="block text-[13px] leading-3 tracking-[-0.18px] text-[var(--color-caption)]"><?= htmlspecialcharsbx($product['price']) ?></span>
                    </span>
                </a>
            <?php } ?>
        </div>
    </section>
</div>
<script src="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH) ?>/js/swiper/swiper-bundle.min.js"></script>
<script>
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
</script>
