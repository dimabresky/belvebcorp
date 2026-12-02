<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\User\Avatar;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use Bitrix\Main\UserTable;

/** @global CMain $APPLICATION */

$logoutUrl = htmlspecialcharsbx($APPLICATION->GetCurPageParam(
    'logout=yes&' . bitrix_sessid_get(),
    ['logout', 'sessid']
));
$loginUrl = '/auth/?backurl=' . rawurlencode((string) $APPLICATION->GetCurPageParam('', ['logout', 'sessid']));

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
        'href' => 'https://smax.bveb.by/saw/ess?TENANTID=651539531',
        'label' => GetMessage('BELVEB_HEADER_ACTION_SUPPORT'),
        'labelClass' => 'min-w-0 flex-1 text-[15px] font-medium leading-[15px] tracking-[-0.8px] text-[var(--color-heading)]',
    ],
    [
        'icon' => 'icon-heart-hands.svg',
        'width' => '29',
        'height' => '29',
        'href' => 'http://192.168.77.176/default',
        'label' => GetMessage('BELVEB_HEADER_ACTION_THANKS'),
        'labelClass' => 'min-w-0 flex-1 text-[15px] font-medium leading-[15px] tracking-[-0.8px] text-[var(--color-heading)]',
        'blank' => true,
    ],
];

$headerAvatar = null;
global $USER;
$headerAuthorized = is_object($USER) && $USER->IsAuthorized() === true;
if ($headerAuthorized) {
    $headerRow = UserTable::getList([
        'filter' => ['=ID' => (int) $USER->GetID()],
        'select' => Avatar::select(),
        'limit' => 1,
    ])->fetch();
    if (is_array($headerRow)) {
        $headerAvatar = Avatar::view($headerRow, 40);
    }
}

$topMenu = [
    'ROOT_MENU_TYPE' => 'top',
    'MAX_LEVEL' => '2',
    'CHILD_MENU_TYPE' => 'left',
    'USE_EXT' => 'N',
    'DELAY' => 'N',
    'ALLOW_MULTI_SELECT' => 'N',
    'MENU_CACHE_TYPE' => 'A',
    'MENU_CACHE_TIME' => '3600',
    'MENU_CACHE_USE_GROUPS' => 'Y',
    'MENU_CACHE_GET_VARS' => [],
];

?>
<!DOCTYPE html>
<html lang="<?= LANGUAGE_ID ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php $APPLICATION->ShowTitle(); ?></title>
    <?php
    Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/css/interaction.css');
    $APPLICATION->ShowHead();
    ?>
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
    <?php
    $APPLICATION->IncludeComponent('bitrix:menu', 'menu', $topMenu + ['VIEW' => 'desktop'], false);
    ?>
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
        <?php $APPLICATION->IncludeComponent('belveb:notify.bell', '', [], false); ?>
        <?php if ($headerAuthorized) { ?>
        <a class="header-profile relative inline-block shrink-0" href="/profile/" aria-label="<?= GetMessage('BELVEB_HEADER_PROFILE') ?>">
            <?php if (is_array($headerAvatar)) { ?>
                <?php belvebAvatar($headerAvatar, 40); ?>
            <?php } else { ?>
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
            <?php } ?>
            <span class="badge-online absolute top-[31.5px] left-[30px]"></span>
        </a>
        <?php } ?>
    </div>
    <?php if ($headerAuthorized) { ?>
    <a class="btn btn-primary site-header-logout ml-0 hidden w-[155px] shrink-0 lg:ml-[30px] lg:inline-flex" href="<?= $logoutUrl ?>"><?= GetMessage('BELVEB_HEADER_LOGOUT') ?></a>
    <?php } else { ?>
    <a class="btn btn-primary shrink-0" href="<?= htmlspecialcharsbx($loginUrl) ?>"><?= GetMessage('BELVEB_HEADER_LOGIN') ?></a>
    <?php } ?>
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
    <?php Loc::loadMessages($_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/components/bitrix/menu/menu/template.php'); ?>
    <div class="site-menu-panel" role="dialog" aria-modal="true" aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_MENU_LABEL')) ?>">
        <?php
        $APPLICATION->IncludeComponent('bitrix:menu', 'menu', $topMenu + ['VIEW' => 'mobile'], false);
        ?>
        <div data-sidebar-slot></div>
        <?php if ($headerAuthorized) { ?>
        <a class="site-menu-logout" href="<?= $logoutUrl ?>"><?= GetMessage('BELVEB_HEADER_LOGOUT') ?></a>
        <?php } ?>
    </div>
</div>
</div>
<div class="page-shell">
    <aside class="page-sidebar" aria-label="<?= GetMessage('BELVEB_HEADER_WIDGETS_LABEL') ?>">
        <div class="page-sidebar-scale">
        <?php $APPLICATION->IncludeComponent('belveb:resources.sidebar', '', [], false); ?>
        <section class="page-sidebar-view sidebar-block card sidebar-actions">
            <h2 class="sidebar-actions__title">
                <button type="button" class="sidebar-block-toggle" aria-expanded="false" aria-controls="sidebar-actions">
                    <span><?= GetMessage('BELVEB_HEADER_QUICK_ACTIONS') ?></span>
                    <img class="sidebar-block-chevron" src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
                </button>
            </h2>
            <div id="sidebar-actions" class="sidebar-block-panel">
            <ul class="sidebar-actions__list">
                <?php foreach ($actions as $action) { ?>
                    <li>
                        <a class="sidebar-actions__link flex items-center gap-[15px]" href="<?= htmlspecialcharsbx($action['href'] ?? '#') ?>"<?= !empty($action['blank']) ? ' target="_blank" rel="noopener"' : '' ?>>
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
        <?php $APPLICATION->IncludeComponent('belveb:canteen', '', [], false); ?>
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
            || $APPLICATION->GetDirProperty('hide_page_head') === 'Y'
            || \CSite::InDir('/index.php')
            || \CSite::InDir('/resources/');
        if (!$hidePageHead) {
            ?>
            <h1 class="text-[40px] font-bold leading-[43px] text-foreground"><?php $APPLICATION->ShowTitle(false); ?></h1>
            <?php
            $APPLICATION->ShowNavChainEx(
                false,
                0,
                SITE_TEMPLATE_PATH . '/components/bitrix/breadcrumb/.default/template.php'
            );
        }
        $APPLICATION->IncludeComponent('bitrix:main.include', '', [
            'AREA_FILE_SHOW' => 'sect',
            'AREA_FILE_SUFFIX' => 'inc',
            'AREA_FILE_RECURSIVE' => 'Y',
            'EDIT_TEMPLATE' => '',
        ], false);
        ?>
