<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

$logoutUrl = htmlspecialcharsbx($APPLICATION->GetCurPageParam(
    'logout=yes&' . bitrix_sessid_get(),
    ['logout', 'sessid']
));

$resources = [
    GetMessage('BELVEB_HEADER_RESOURCE_1'),
    GetMessage('BELVEB_HEADER_RESOURCE_2'),
    GetMessage('BELVEB_HEADER_RESOURCE_3'),
    GetMessage('BELVEB_HEADER_RESOURCE_4'),
];

$actions = [
    [
        'icon' => 'icon-office.svg',
        'width' => '29',
        'height' => '29',
        'label' => GetMessage('BELVEB_HEADER_ACTION_BOOKING'),
        'labelClass' => 'w-[153px] text-[15px] font-medium leading-[15px] tracking-[-0.8px] text-[var(--color-heading)]',
        'href' => '/booking/',
    ],
    [
        'icon' => 'icon-help.svg',
        'width' => '24',
        'height' => '24',
        'label' => GetMessage('BELVEB_HEADER_ACTION_SUPPORT'),
        'labelClass' => 'w-[153px] text-[15px] font-medium leading-[15px] tracking-[-0.8px] text-[var(--color-heading)]',
    ],
];

$dishes = [
    [
        'title' => GetMessage('BELVEB_HEADER_DISH_1_TITLE'),
        'text' => GetMessage('BELVEB_HEADER_DISH_1_TEXT'),
        'price' => GetMessage('BELVEB_HEADER_DISH_1_PRICE'),
    ],
    [
        'title' => GetMessage('BELVEB_HEADER_DISH_2_TITLE'),
        'text' => GetMessage('BELVEB_HEADER_DISH_2_TEXT'),
        'price' => GetMessage('BELVEB_HEADER_DISH_2_PRICE'),
    ],
    [
        'title' => GetMessage('BELVEB_HEADER_DISH_3_TITLE'),
        'text' => GetMessage('BELVEB_HEADER_DISH_3_TEXT'),
        'price' => GetMessage('BELVEB_HEADER_DISH_3_PRICE'),
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= LANGUAGE_ID ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php $APPLICATION->ShowTitle(); ?></title>
    <?php $APPLICATION->ShowHead(); ?>
</head>
<body>
<?php $APPLICATION->ShowPanel(); ?>
<div class="site-frame">
<div class="site-canvas">
<div class="site-header-bleed">
<header class="site-header">
    <a class="logo-frame h-[55px] w-[81px]" href="/">
        <img src="<?= belvebTemplateImage('logo.png') ?>" alt="<?= GetMessage('BELVEB_HEADER_LOGO_ALT') ?>">
    </a>
    <nav class="ml-[120px] flex shrink-0 items-center gap-[30px]" aria-label="<?= GetMessage('BELVEB_HEADER_NAV_LABEL') ?>">
        <a class="text-nav whitespace-nowrap text-white" href="#"><?= GetMessage('BELVEB_HEADER_NAV_ABOUT') ?></a>
        <a class="text-nav whitespace-nowrap text-white" href="#"><?= GetMessage('BELVEB_HEADER_NAV_NEWS') ?></a>
        <a class="text-nav inline-flex items-center gap-[5px] whitespace-nowrap text-white" href="#">
            <?= GetMessage('BELVEB_HEADER_NAV_DEPARTMENTS') ?>
            <img src="<?= belvebTemplateImage('icon-chevron.svg') ?>" width="20" height="20" alt="">
        </a>
        <a class="text-nav inline-flex items-center gap-[5px] whitespace-nowrap text-white" href="#">
            <?= GetMessage('BELVEB_HEADER_NAV_EMPLOYEES') ?>
            <img src="<?= belvebTemplateImage('icon-chevron.svg') ?>" width="20" height="20" alt="">
        </a>
        <a class="text-nav whitespace-nowrap text-white" href="/resources/"><?= GetMessage('BELVEB_HEADER_NAV_RESOURCES') ?></a>
    </nav>
    <div class="ml-auto flex shrink-0 items-center gap-5">
        <form class="relative w-[233px]" action="#" method="get" role="search">
            <img
                class="pointer-events-none absolute top-1/2 left-[15px] -translate-y-1/2"
                src="<?= belvebTemplateImage('icon-search.svg') ?>"
                width="20.0337"
                height="20"
                alt=""
            >
            <input
                class="input-search w-[233px] pl-[50px]"
                type="search"
                name="q"
                placeholder="<?= GetMessage('BELVEB_HEADER_SEARCH_PLACEHOLDER') ?>"
                aria-label="<?= GetMessage('BELVEB_HEADER_SEARCH_LABEL') ?>"
            >
        </form>
        <button type="button" class="icon-button relative shrink-0" aria-label="<?= GetMessage('BELVEB_HEADER_NOTIFICATIONS') ?>">
            <img src="<?= belvebTemplateImage('icon-bell.svg') ?>" width="13.4998" height="14.8333" alt="">
            <span class="badge absolute top-[-1.5px] left-[26px]">4</span>
        </button>
        <a class="relative inline-block shrink-0" href="#" aria-label="<?= GetMessage('BELVEB_HEADER_PROFILE') ?>">
            <span class="avatar-md relative block">
                <img class="avatar-md" src="<?= belvebTemplateImage('avatar.png') ?>" width="40" height="40" alt="">
                <img
                    class="absolute top-[-0.5px] left-[-15px] h-[69px] w-[69px] max-w-none object-cover"
                    src="<?= belvebTemplateImage('avatar-photo.png') ?>"
                    width="69"
                    height="69"
                    alt=""
                >
            </span>
            <span class="badge-online absolute top-[31.5px] left-[30px]"></span>
        </a>
    </div>
    <a class="btn btn-primary ml-[30px] w-[155px] shrink-0" href="<?= $logoutUrl ?>"><?= GetMessage('BELVEB_HEADER_LOGOUT') ?></a>
</header>
</div>
<div class="page-shell">
    <aside class="page-sidebar" aria-label="<?= GetMessage('BELVEB_HEADER_WIDGETS_LABEL') ?>">
        <div class="page-sidebar-scale">
        <section class="card flex flex-col gap-8 pt-5 pr-[27px] pb-[18px] pl-[21px]">
            <div class="flex flex-col gap-[13px]">
                <h2 class="text-heading"><?= GetMessage('BELVEB_HEADER_POPULAR_RESOURCES') ?></h2>
                <ul class="flex flex-col gap-5">
                    <?php foreach ($resources as $resourceName) { ?>
                        <li>
                            <a class="flex min-w-0 items-center gap-[15px]" href="#">
                                <span class="icon-tile">
                                    <img src="<?= belvebTemplateImage('icon-link.svg') ?>" width="21.5018" height="21.501" alt="">
                                </span>
                                <span class="min-w-0 text-[15px] font-medium leading-7 tracking-[-0.8px] text-[var(--color-heading)]"><?= $resourceName ?></span>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
            </div>
            <div class="flex flex-col gap-[7px]">
                <a class="btn h-10 w-full rounded-md border border-accent/60 text-[15px] font-medium tracking-[-0.8px] text-[var(--color-heading)]" href="#"><?= GetMessage('BELVEB_HEADER_ADD_RESOURCE') ?></a>
                <a class="btn h-10 w-full rounded-md border border-accent/60 bg-accent text-[15px] font-medium tracking-[-0.8px] text-white" href="/resources/"><?= GetMessage('BELVEB_HEADER_ALL_RESOURCES') ?></a>
            </div>
        </section>
        <section class="card px-[21px] pt-6 pb-[45px]">
            <h2 class="text-heading"><?= GetMessage('BELVEB_HEADER_QUICK_ACTIONS') ?></h2>
            <ul class="mt-[13px] flex flex-col gap-5">
                <?php foreach ($actions as $action) { ?>
                    <li>
                        <a class="flex items-center gap-[15px]" href="<?= htmlspecialcharsbx($action['href'] ?? '#') ?>">
                            <span class="icon-tile">
                                <img
                                    src="<?= belvebTemplateImage($action['icon']) ?>"
                                    width="<?= htmlspecialcharsbx($action['width']) ?>"
                                    height="<?= htmlspecialcharsbx($action['height']) ?>"
                                    alt=""
                                >
                            </span>
                            <span class="<?= htmlspecialcharsbx($action['labelClass']) ?>"><?= $action['label'] ?></span>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </section>
        <section class="canteen card flex flex-col gap-5 pt-6 pr-3 pb-[18px] pl-3" data-open>
            <h2 class="text-heading">
                <button type="button" class="canteen-toggle" aria-expanded="true" aria-controls="canteen-panel">
                    <span><?= GetMessage('BELVEB_HEADER_CANTEEN') ?></span>
                    <img class="canteen-chevron" src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
                </button>
            </h2>
            <span class="inline-flex min-h-[52px] w-fit flex-col justify-center gap-[2px] rounded-sm bg-accent px-3 py-1 text-white shadow-[0_0_6.95px_rgba(0,0,0,0.25)]">
                <span class="text-[15pt] font-medium leading-tight tracking-[-0.8px]"><?= GetMessage('BELVEB_HEADER_CANTEEN_TODAY') ?></span>
                <span class="text-[13pt] leading-tight tracking-[-0.8px]"><?= GetMessage('BELVEB_HEADER_CANTEEN_TODAY_DATE') ?></span>
            </span>
            <div class="canteen-panel" id="canteen-panel">
                <div class="flex flex-col gap-[5px]">
                    <p class="text-[15pt] font-medium leading-tight tracking-[-0.8px] text-[var(--color-heading)]"><?= GetMessage('BELVEB_HEADER_AVAILABLE_TODAY') ?></p>
                    <div class="flex w-full">
                        <span class="flex min-h-[38px] min-w-0 flex-1 flex-col justify-center rounded-sm border border-accent bg-accent py-1 pl-2">
                            <span class="text-[15pt] font-medium leading-tight tracking-[-0.8px] text-white"><?= GetMessage('BELVEB_HEADER_LUNCH') ?></span>
                            <span class="text-[13pt] leading-tight tracking-[-0.8px] text-[#d2d2ec]"><?= GetMessage('BELVEB_HEADER_LUNCH_HOURS') ?></span>
                        </span>
                        <span class="flex min-h-[38px] min-w-0 flex-1 flex-col justify-center rounded-sm border border-border-soft bg-white py-1 pl-2">
                            <span class="text-[15pt] font-medium leading-tight tracking-[-0.8px] text-[#40406a]"><?= GetMessage('BELVEB_HEADER_OTHER_DISHES') ?></span>
                            <span class="text-[13pt] leading-tight tracking-[-0.8px] text-[var(--color-caption)]"><?= GetMessage('BELVEB_HEADER_ALL_DAY') ?></span>
                        </span>
                    </div>
                </div>
                <div class="flex flex-col gap-[13px]">
                    <div class="tracking-[-0.8px]">
                        <p class="text-[15pt] font-medium leading-tight text-[var(--color-heading)]"><?= GetMessage('BELVEB_HEADER_LUNCH_MENU') ?></p>
                        <p class="text-[13pt] leading-tight text-[var(--color-caption)]"><?= GetMessage('BELVEB_HEADER_LUNCH_MENU_HOURS') ?></p>
                    </div>
                    <ul class="flex flex-col gap-2.5">
                        <?php foreach ($dishes as $dish) { ?>
                            <li class="flex items-start justify-between gap-2 rounded-sm border border-border-soft px-2 py-2">
                                <div class="min-w-0">
                                    <p class="text-[15pt] font-medium leading-tight tracking-[-0.8px] whitespace-pre-line text-[var(--color-heading)]">
                                        <?= $dish['title'] ?>
                                        <span class="dish-info">
                                            <button type="button" class="inline-flex" aria-label="<?= htmlspecialcharsbx($dish['text']) ?>">
                                                <img src="<?= belvebTemplateImage('icon-help-circle.svg') ?>" width="16" height="16" alt="">
                                            </button>
                                            <span class="dish-info-tip"><?= $dish['text'] ?></span>
                                        </span>
                                    </p>
                                    <p class="mt-[5px] text-[13pt] font-medium leading-tight tracking-[-0.8px] text-[var(--color-heading)]"><?= GetMessage('BELVEB_HEADER_DISH_WEIGHT') ?></p>
                                </div>
                                <p class="shrink-0 text-[15pt] font-medium leading-tight tracking-[-0.8px] text-[var(--color-heading)]"><?= $dish['price'] ?></p>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </section>
        <script>
            document.querySelectorAll('.canteen-toggle').forEach((button) => {
                button.addEventListener('click', () => {
                    const canteen = button.closest('.canteen');
                    const open = !canteen.hasAttribute('data-open');
                    canteen.toggleAttribute('data-open', open);
                    button.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            });
            document.querySelectorAll('.dish-info').forEach((info) => {
                const button = info.querySelector('button');
                const tip = info.querySelector('.dish-info-tip');
                const place = () => {
                    const rect = button.getBoundingClientRect();
                    const left = Math.min(rect.left, window.innerWidth - 196);
                    tip.style.top = (rect.bottom + 6) + 'px';
                    tip.style.left = Math.max(8, left) + 'px';
                };
                const show = () => {
                    place();
                    tip.classList.add('is-open');
                };
                const hide = () => tip.classList.remove('is-open');
                if (window.matchMedia('(hover: hover)').matches) {
                    button.addEventListener('mouseenter', show);
                    info.addEventListener('mouseleave', hide);
                    button.addEventListener('focus', show);
                    button.addEventListener('blur', hide);
                } else {
                    button.addEventListener('click', () => {
                        const open = tip.classList.toggle('is-open');
                        if (open) {
                            place();
                        }
                    });
                }
            });
        </script>
        </div>
    </aside>
    <main class="page-main">
        <?php
        $hidePageHead = $APPLICATION->GetPageProperty('hide_page_head') === 'Y'
            || \CSite::InDir('/index.php')
            || \CSite::InDir('/resources/');
        if (!$hidePageHead) {
            ?>
            <h1 class="text-[40px] font-bold leading-[43px] text-foreground"><?php $APPLICATION->ShowTitle(false); ?></h1>
            <?php
            $APPLICATION->IncludeComponent(
                'bitrix:breadcrumb',
                '',
                [
                    'START_FROM' => '0',
                    'PATH' => '',
                    'SITE_ID' => SITE_ID,
                ],
                false
            );
        }
        ?>
