<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\Web\Json;

$searchIcon = htmlspecialcharsbx((string) ($arResult['SEARCH_ICON'] ?? ''));
$minLength = (int) ($arResult['MIN_QUERY_LENGTH'] ?? 2);
$debounceMs = (int) ($arResult['DEBOUNCE_MS'] ?? 300);

$config = [
    'component' => (string) ($arResult['COMPONENT'] ?? 'belveb:search.header'),
    'signed' => (string) ($arResult['SIGNED'] ?? ''),
    'minLength' => $minLength,
    'debounceMs' => $debounceMs,
    'messages' => [
        'empty' => (string) GetMessage('BELVEB_SEARCH_HEADER_EMPTY'),
        'loading' => (string) GetMessage('BELVEB_SEARCH_HEADER_LOADING'),
        'error' => (string) GetMessage('BELVEB_SEARCH_HEADER_ERROR'),
        'dropdown' => (string) GetMessage('BELVEB_SEARCH_HEADER_DROPDOWN_LABEL'),
    ],
];
?>
<div class="header-search-wrap relative belveb-header-search" data-header-search data-search-config="<?= htmlspecialcharsbx(Json::encode($config)) ?>">
    <button
        type="button"
        class="icon-button shrink-0 lg:hidden"
        data-search-toggle
        aria-expanded="false"
        aria-controls="header-search"
        aria-label="<?= GetMessage('BELVEB_SEARCH_HEADER_OPEN') ?>"
    >
        <img src="<?= $searchIcon ?>" width="20" height="20" alt="">
    </button>
    <form
        id="header-search"
        class="header-search"
        action="#"
        method="get"
        role="search"
        data-header-search-form
        novalidate
    >
        <img
            class="pointer-events-none absolute top-1/2 left-[15px] -translate-y-1/2"
            src="<?= $searchIcon ?>"
            width="20.0337"
            height="20"
            alt=""
        >
        <input
            class="input-search belveb-header-search__input w-full pl-[50px]"
            type="search"
            name="q"
            autocomplete="off"
            autocorrect="off"
            spellcheck="false"
            data-header-search-input
            placeholder="<?= GetMessage('BELVEB_SEARCH_HEADER_PLACEHOLDER') ?>"
            aria-label="<?= GetMessage('BELVEB_SEARCH_HEADER_LABEL') ?>"
            aria-autocomplete="list"
            aria-controls="header-search-dropdown"
            aria-expanded="false"
            aria-haspopup="listbox"
        >
        <button type="button" class="header-search-close" data-search-close aria-label="<?= GetMessage('BELVEB_SEARCH_HEADER_CLOSE') ?>">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                <path d="M1 1l12 12M13 1L1 13" stroke="#0D0C54" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
        </button>
        <div
            id="header-search-dropdown"
            class="belveb-header-search__dropdown"
            data-header-search-dropdown
            role="listbox"
            aria-label="<?= GetMessage('BELVEB_SEARCH_HEADER_DROPDOWN_LABEL') ?>"
            hidden
        ></div>
    </form>
</div>