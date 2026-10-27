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
        'labelClass' => 'min-w-0 flex-1 text-[15px] font-medium leading-[15px] tracking-[-0.8px] text-[var(--color-heading)]',
        'href' => '/booking/',
    ],
    [
        'icon' => 'icon-help.svg',
        'width' => '24',
        'height' => '24',
        'label' => GetMessage('BELVEB_HEADER_ACTION_SUPPORT'),
        'labelClass' => 'min-w-0 flex-1 text-[15px] font-medium leading-[15px] tracking-[-0.8px] text-[var(--color-heading)]',
    ],
];

$navItems = [
    ['href' => '#', 'label' => GetMessage('BELVEB_HEADER_NAV_ABOUT')],
    ['href' => '#', 'label' => GetMessage('BELVEB_HEADER_NAV_NEWS')],
    ['href' => '#', 'label' => GetMessage('BELVEB_HEADER_NAV_DEPARTMENTS'), 'chevron' => true],
    ['href' => '#', 'label' => GetMessage('BELVEB_HEADER_NAV_EMPLOYEES'), 'chevron' => true],
    ['href' => '/resources/', 'label' => GetMessage('BELVEB_HEADER_NAV_RESOURCES')],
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
    <nav class="ml-0 hidden min-w-0 items-center gap-3 lg:ml-8 lg:flex lg:shrink-0 lg:gap-[30px]" aria-label="<?= GetMessage('BELVEB_HEADER_NAV_LABEL') ?>">
        <?php foreach ($navItems as $navItem) { ?>
            <a class="text-nav items-center gap-[5px] whitespace-nowrap text-white<?= !empty($navItem['chevron']) ? ' inline-flex' : '' ?>" href="<?= htmlspecialcharsbx($navItem['href']) ?>">
                <?= $navItem['label'] ?>
                <?php if (!empty($navItem['chevron'])) { ?>
                    <img src="<?= belvebTemplateImage('icon-chevron.svg') ?>" width="20" height="20" alt="">
                <?php } ?>
            </a>
        <?php } ?>
    </nav>
    <div class="header-tools ml-auto flex w-auto min-w-0 shrink-0 items-center gap-2 lg:gap-5">
        <div class="header-search-wrap relative" data-search>
            <button
                type="button"
                class="icon-button shrink-0 lg:hidden"
                data-search-toggle
                aria-expanded="false"
                aria-controls="header-search"
                aria-label="<?= GetMessage('BELVEB_HEADER_SEARCH_OPEN') ?>"
            >
                <img src="<?= belvebTemplateImage('icon-search.svg') ?>" width="20" height="20" alt="">
            </button>
            <form id="header-search" class="header-search" action="#" method="get" role="search">
                <img
                    class="pointer-events-none absolute top-1/2 left-[15px] -translate-y-1/2"
                    src="<?= belvebTemplateImage('icon-search.svg') ?>"
                    width="20.0337"
                    height="20"
                    alt=""
                >
                <input
                    class="input-search w-full pl-[50px]"
                    type="search"
                    name="q"
                    placeholder="<?= GetMessage('BELVEB_HEADER_SEARCH_PLACEHOLDER') ?>"
                    aria-label="<?= GetMessage('BELVEB_HEADER_SEARCH_LABEL') ?>"
                >
                <button type="button" class="header-search-close" data-search-close aria-label="<?= GetMessage('BELVEB_HEADER_SEARCH_CLOSE') ?>">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                        <path d="M1 1l12 12M13 1L1 13" stroke="#0D0C54" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </button>
            </form>
        </div>
        <button type="button" class="header-notify icon-button relative shrink-0" aria-label="<?= GetMessage('BELVEB_HEADER_NOTIFICATIONS') ?>">
            <img src="<?= belvebTemplateImage('icon-bell.svg') ?>" width="13.4998" height="14.8333" alt="">
            <span class="badge absolute top-[-1.5px] left-[26px]">4</span>
        </button>
        <a class="header-profile relative inline-block shrink-0" href="#" aria-label="<?= GetMessage('BELVEB_HEADER_PROFILE') ?>">
            <span class="avatar-md relative block overflow-hidden">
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
    <a class="btn btn-primary ml-0 hidden w-[155px] shrink-0 lg:ml-[30px] lg:inline-flex" href="<?= $logoutUrl ?>"><?= GetMessage('BELVEB_HEADER_LOGOUT') ?></a>
    <button
        type="button"
        class="icon-button shrink-0 lg:hidden"
        data-menu-toggle
        aria-expanded="false"
        aria-controls="site-menu"
        aria-label="<?= GetMessage('BELVEB_HEADER_MENU_OPEN') ?>"
        data-label-open="<?= htmlspecialcharsbx(GetMessage('BELVEB_HEADER_MENU_OPEN')) ?>"
        data-label-close="<?= htmlspecialcharsbx(GetMessage('BELVEB_HEADER_MENU_CLOSE')) ?>"
    >
        <svg class="site-menu-icon-open" width="18" height="14" viewBox="0 0 18 14" fill="none" aria-hidden="true">
            <path d="M1 1h16M1 7h16M1 13h16" stroke="#0D0C54" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
        <svg class="site-menu-icon-close" width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
            <path d="M1 1l12 12M13 1L1 13" stroke="#0D0C54" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
    </button>
</header>
<div id="site-menu" class="site-menu" hidden>
    <button type="button" class="site-menu-backdrop" data-menu-close aria-label="<?= GetMessage('BELVEB_HEADER_MENU_CLOSE') ?>"></button>
    <div class="site-menu-panel" role="dialog" aria-modal="true" aria-label="<?= GetMessage('BELVEB_HEADER_NAV_LABEL') ?>">
        <nav class="site-menu-nav" aria-label="<?= GetMessage('BELVEB_HEADER_NAV_LABEL') ?>">
            <?php foreach ($navItems as $navItem) { ?>
                <a class="site-menu-link text-nav" href="<?= htmlspecialcharsbx($navItem['href']) ?>">
                    <span><?= $navItem['label'] ?></span>
                    <?php if (!empty($navItem['chevron'])) { ?>
                        <img src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
                    <?php } ?>
                </a>
            <?php } ?>
        </nav>
        <div data-sidebar-slot></div>
        <a class="btn btn-primary site-menu-logout mt-2 h-[45px] w-full shrink-0" href="<?= $logoutUrl ?>"><?= GetMessage('BELVEB_HEADER_LOGOUT') ?></a>
    </div>
</div>
</div>
<div class="page-shell">
    <aside class="page-sidebar" aria-label="<?= GetMessage('BELVEB_HEADER_WIDGETS_LABEL') ?>">
        <div class="page-sidebar-scale">
        <section class="sidebar-block card flex flex-col gap-8 pt-5 pr-[27px] pb-[18px] pl-[21px]">
            <h2 class="text-heading">
                <button type="button" class="sidebar-block-toggle" aria-expanded="false" aria-controls="sidebar-resources">
                    <span><?= GetMessage('BELVEB_HEADER_POPULAR_RESOURCES') ?></span>
                    <img class="sidebar-block-chevron" src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
                </button>
            </h2>
            <div id="sidebar-resources" class="sidebar-block-panel gap-8">
            <div class="flex flex-col gap-[13px]">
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
            </div>
        </section>
        <section class="sidebar-block card px-[21px] pt-6 pb-[45px]">
            <h2 class="text-heading">
                <button type="button" class="sidebar-block-toggle" aria-expanded="false" aria-controls="sidebar-actions">
                    <span><?= GetMessage('BELVEB_HEADER_QUICK_ACTIONS') ?></span>
                    <img class="sidebar-block-chevron" src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
                </button>
            </h2>
            <div id="sidebar-actions" class="sidebar-block-panel">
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
            </div>
        </section>
        <section class="canteen sidebar-block card flex flex-col gap-5 pt-6 pr-3 pb-[18px] pl-3" data-open>
            <h2 class="text-heading">
                <button type="button" class="canteen-toggle sidebar-block-toggle" aria-expanded="true" aria-controls="canteen-panel">
                    <span><?= GetMessage('BELVEB_HEADER_CANTEEN') ?></span>
                    <img class="canteen-chevron" src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
                </button>
            </h2>
            <span class="inline-flex min-h-[52px] w-fit flex-col justify-center gap-[2px] rounded-sm bg-accent px-3 py-1 text-white shadow-[0_0_6.95px_rgba(0,0,0,0.25)]">
                <span class="text-[15px] leading-5 font-medium tracking-[-0.8px]"><?= GetMessage('BELVEB_HEADER_CANTEEN_TODAY') ?></span>
                <span class="text-[13px] leading-5 tracking-[-0.8px]"><?= GetMessage('BELVEB_HEADER_CANTEEN_TODAY_DATE') ?></span>
            </span>
            <div class="canteen-panel" id="canteen-panel">
                <div class="flex flex-col gap-[5px]">
                    <p class="text-[15px] leading-5 font-medium tracking-[-0.8px] text-[var(--color-heading)]"><?= GetMessage('BELVEB_HEADER_AVAILABLE_TODAY') ?></p>
                    <div class="flex w-full">
                        <span class="flex min-h-[38px] min-w-0 flex-1 flex-col justify-center rounded-sm border border-accent bg-accent py-1 pl-2">
                            <span class="text-[15px] leading-5 font-medium tracking-[-0.8px] text-white"><?= GetMessage('BELVEB_HEADER_LUNCH') ?></span>
                            <span class="text-[13px] leading-5 tracking-[-0.8px] text-[#d2d2ec]"><?= GetMessage('BELVEB_HEADER_LUNCH_HOURS') ?></span>
                        </span>
                        <span class="flex min-h-[38px] min-w-0 flex-1 flex-col justify-center rounded-sm border border-border-soft bg-white py-1 pl-2">
                            <span class="text-[15px] leading-5 font-medium tracking-[-0.8px] text-[#40406a]"><?= GetMessage('BELVEB_HEADER_OTHER_DISHES') ?></span>
                            <span class="text-[13px] leading-5 tracking-[-0.8px] text-[var(--color-caption)]"><?= GetMessage('BELVEB_HEADER_ALL_DAY') ?></span>
                        </span>
                    </div>
                </div>
                <div class="flex flex-col gap-[13px]">
                    <div class="tracking-[-0.8px]">
                        <p class="text-[15px] leading-5 font-medium text-[var(--color-heading)]"><?= GetMessage('BELVEB_HEADER_LUNCH_MENU') ?></p>
                        <p class="text-[13px] leading-5 text-[var(--color-caption)]"><?= GetMessage('BELVEB_HEADER_LUNCH_MENU_HOURS') ?></p>
                    </div>
                    <ul class="flex flex-col gap-2.5">
                        <?php foreach ($dishes as $dish) { ?>
                            <li class="flex items-start justify-between gap-2 rounded-sm border border-border-soft px-2 py-2">
                                <div class="min-w-0">
                                    <p class="text-[15px] leading-5 font-medium tracking-[-0.8px] whitespace-pre-line text-[var(--color-heading)]">
                                        <?= $dish['title'] ?>
                                        <span class="dish-info">
                                            <button type="button" class="inline-flex" aria-label="<?= htmlspecialcharsbx($dish['text']) ?>">
                                                <img src="<?= belvebTemplateImage('icon-help-circle.svg') ?>" width="16" height="16" alt="">
                                            </button>
                                            <span class="dish-info-tip"><?= $dish['text'] ?></span>
                                        </span>
                                    </p>
                                    <p class="mt-[5px] text-[13px] leading-5 font-medium tracking-[-0.8px] text-[#0D0C548C]"><?= GetMessage('BELVEB_HEADER_DISH_WEIGHT') ?></p>
                                </div>
                                <p class="shrink-0 text-[15px] leading-5 font-medium tracking-[-0.8px] text-[var(--color-heading)]"><?= $dish['price'] ?></p>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </section>
        <script>
            (function () {
                const desktopQuery = window.matchMedia('(width >= 64rem)');
                const body = document.body;
                const menuButton = document.querySelector('[data-menu-toggle]');
                const menu = document.getElementById('site-menu');
                const sidebar = document.querySelector('.page-sidebar');
                const slot = menu.querySelector('[data-sidebar-slot]');
                const headerBleed = document.querySelector('.site-header-bleed');
                const headerTools = document.querySelector('.header-tools');
                const searchWrap = document.querySelector('[data-search]');
                const searchButton = document.querySelector('[data-search-toggle]');
                const searchClose = document.querySelector('[data-search-close]');
                const searchForm = document.getElementById('header-search');
                const openLabel = menuButton.getAttribute('data-label-open');
                const closeLabel = menuButton.getAttribute('data-label-close');

                const syncAccordion = () => {
                    document.querySelectorAll('.sidebar-block-toggle').forEach((button) => {
                        const block = button.closest('.sidebar-block');
                        if (desktopQuery.matches) {
                            const open = !block.classList.contains('canteen') || block.hasAttribute('data-open');
                            button.setAttribute('aria-expanded', open ? 'true' : 'false');
                            return;
                        }
                        button.setAttribute('aria-expanded', block.classList.contains('is-open') ? 'true' : 'false');
                    });
                };

                const closeSearch = () => {
                    searchForm.classList.remove('is-open');
                    headerTools.classList.remove('is-search-open');
                    searchButton.setAttribute('aria-expanded', 'false');
                };

                const closeMenu = () => {
                    const shell = document.querySelector('.page-shell');
                    const main = document.querySelector('.page-main');
                    if (shell && sidebar.parentElement !== shell) {
                        shell.insertBefore(sidebar, main);
                    }
                    menu.hidden = true;
                    body.classList.remove('menu-open');
                    menuButton.setAttribute('aria-expanded', 'false');
                    menuButton.setAttribute('aria-label', openLabel);
                };

                const openMenu = () => {
                    closeSearch();
                    const bottom = headerBleed.getBoundingClientRect().bottom;
                    menu.style.top = Math.max(0, bottom) + 'px';
                    slot.appendChild(sidebar);
                    menu.hidden = false;
                    body.classList.add('menu-open');
                    menuButton.setAttribute('aria-expanded', 'true');
                    menuButton.setAttribute('aria-label', closeLabel);
                };

                menuButton.addEventListener('click', () => {
                    if (body.classList.contains('menu-open')) {
                        closeMenu();
                        return;
                    }
                    openMenu();
                });

                menu.querySelector('[data-menu-close]').addEventListener('click', closeMenu);

                searchButton.addEventListener('click', (event) => {
                    event.stopPropagation();
                    const open = !searchForm.classList.contains('is-open');
                    searchForm.classList.toggle('is-open', open);
                    headerTools.classList.toggle('is-search-open', open);
                    searchButton.setAttribute('aria-expanded', open ? 'true' : 'false');
                    if (open) {
                        const input = searchForm.querySelector('input');
                        if (input) {
                            input.focus();
                        }
                    }
                });

                searchClose.addEventListener('click', (event) => {
                    event.stopPropagation();
                    closeSearch();
                });

                document.addEventListener('click', (event) => {
                    if (!searchWrap.contains(event.target)) {
                        closeSearch();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key !== 'Escape') {
                        return;
                    }
                    if (body.classList.contains('menu-open')) {
                        closeMenu();
                    }
                    closeSearch();
                });

                desktopQuery.addEventListener('change', () => {
                    closeSearch();
                    if (desktopQuery.matches) {
                        closeMenu();
                    }
                    syncAccordion();
                });

                document.querySelectorAll('.sidebar-block-toggle').forEach((button) => {
                    button.addEventListener('click', () => {
                        const block = button.closest('.sidebar-block');
                        if (desktopQuery.matches) {
                            if (!block.classList.contains('canteen')) {
                                return;
                            }
                            const open = !block.hasAttribute('data-open');
                            block.toggleAttribute('data-open', open);
                            button.setAttribute('aria-expanded', open ? 'true' : 'false');
                            return;
                        }
                        const open = !block.classList.contains('is-open');
                        block.classList.toggle('is-open', open);
                        button.setAttribute('aria-expanded', open ? 'true' : 'false');
                    });
                });

                syncAccordion();
            })();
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
