<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\Page\Asset;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

// Vue: для авторизованного уже подключён колокольчиком (notify.bell, header.php).
// Гостю колокольчик Vue не грузит — подключаем только ему. Решение Дмитрия: страницы на Vue.
global $USER;
$authorized = is_object($USER) && $USER->IsAuthorized();
if (!$authorized) {
    Extension::load('ui.vue3');
}

if ($authorized) {
    Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');
}

$keys = [
    'BELVEB_VACANCIES_PAGE_TITLE',
    'BELVEB_VACANCIES_TABS_LABEL',
    'BELVEB_VACANCIES_TAB_CENTRAL',
    'BELVEB_VACANCIES_TAB_SERVICE',
    'BELVEB_VACANCIES_FILTER_SEARCH',
    'BELVEB_VACANCIES_FILTER_SEARCH_LABEL',
    'BELVEB_VACANCIES_FILTER_CITY',
    'BELVEB_VACANCIES_FILTER_CITY_ALL',
    'BELVEB_VACANCIES_FILTER_DEPT',
    'BELVEB_VACANCIES_FILTER_DEPT_ALL',
    'BELVEB_VACANCIES_FILTER_SORT',
    'BELVEB_VACANCIES_FILTER_SORT_NEW',
    'BELVEB_VACANCIES_FILTER_SORT_OLD',
    'BELVEB_VACANCIES_FILTER_SORT_NAME',
    'BELVEB_VACANCIES_FILTER_MANAGER',
    'BELVEB_VACANCIES_FILTER_RESET',
    'BELVEB_VACANCIES_CARD_APPLY',
    'BELVEB_VACANCIES_CARD_APPLIED',
    'BELVEB_VACANCIES_CARD_LOGIN',
    'BELVEB_VACANCIES_CARD_MORE',
    'BELVEB_VACANCIES_CARD_LESS',
    'BELVEB_VACANCIES_CARD_MANAGERIAL',
    'BELVEB_VACANCIES_CARD_DESCRIPTION',
    'BELVEB_VACANCIES_CARD_LOCATION',
    'BELVEB_VACANCIES_CARD_DATE',
    'BELVEB_VACANCIES_BLOCK_TASKS',
    'BELVEB_VACANCIES_BLOCK_REQUIREMENTS',
    'BELVEB_VACANCIES_BLOCK_COMPETENCIES',
    'BELVEB_VACANCIES_BLOCK_OFFER',
    'BELVEB_VACANCIES_DOCS',
    'BELVEB_VACANCIES_DOCS_DOWNLOAD',
    'BELVEB_VACANCIES_CONTACT',
    'BELVEB_VACANCIES_CONTACT_HINT',
    'BELVEB_VACANCIES_CONTACT_HINT_TEXT',
    'BELVEB_VACANCIES_FORM_TITLE',
    'BELVEB_VACANCIES_FORM_NAME',
    'BELVEB_VACANCIES_FORM_PHONE',
    'BELVEB_VACANCIES_FORM_LOCKED',
    'BELVEB_VACANCIES_FORM_PHONE_HINT',
    'BELVEB_VACANCIES_FORM_COMMENT',
    'BELVEB_VACANCIES_FORM_COMMENT_OPTIONAL',
    'BELVEB_VACANCIES_FORM_COMMENT_PLACEHOLDER',
    'BELVEB_VACANCIES_FORM_RESUME',
    'BELVEB_VACANCIES_FORM_RESUME_HINT',
    'BELVEB_VACANCIES_FORM_RESUME_TYPES',
    'BELVEB_VACANCIES_FORM_RESUME_REMOVE',
    'BELVEB_VACANCIES_FORM_CONSENT',
    'BELVEB_VACANCIES_FORM_CONSENT_LINK',
    'BELVEB_VACANCIES_FORM_CONSENT_TAIL',
    'BELVEB_VACANCIES_FORM_CANCEL',
    'BELVEB_VACANCIES_FORM_SEND',
    'BELVEB_VACANCIES_FORM_SENDING',
    'BELVEB_VACANCIES_FORM_CLOSE',
    'BELVEB_VACANCIES_APPLY_SUCCESS',
    'BELVEB_VACANCIES_APPLY_FAILED',
    'BELVEB_VACANCIES_EMPTY',
    'BELVEB_VACANCIES_EMPTY_RESET',
    'BELVEB_VACANCIES_EMPTY_TAB',
    'BELVEB_VACANCIES_LOAD_ERROR',
    'BELVEB_VACANCIES_LOAD_ERROR_TEXT',
    'BELVEB_VACANCIES_RETRY',
    'BELVEB_VACANCIES_NOT_CONFIGURED',
    'BELVEB_VACANCIES_PAGER_NAV',
    'BELVEB_VACANCIES_PAGER_PREV',
    'BELVEB_VACANCIES_PAGER_NEXT',
    'BELVEB_VACANCIES_FILE_TYPE',
    'BELVEB_VACANCIES_FILE_SIZE',
    'BELVEB_VACANCIES_CONSENT_REQUIRED',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}

$state = is_array($arResult['STATE'] ?? null) ? $arResult['STATE'] : [];
$payload = [
    'state' => $state,
    'pageSize' => 8,
    'images' => $this->GetFolder() . '/images/',
    'modalJs' => $authorized ? SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.js' : '',
];
?>
<script>
BX.message(<?= Json::encode($messages) ?>);
</script>
<div id="vacancies-root" class="mt-[30px] w-full" data-vacancies>
    <div class="flex flex-col gap-4" aria-hidden="true">
        <?php for ($i = 0; $i < 3; $i++): ?>
            <div class="h-[140px] rounded-[20px] border border-muted-soft bg-surface vacancies-skel"></div>
        <?php endfor; ?>
    </div>
</div>
<script type="application/json" id="vacancies-state"><?= Json::encode($payload) ?></script>
<template id="vacancies-page">
    <div class="flex w-full flex-col">
        <vacancies-header :subtitle="subtitle"></vacancies-header>
        <vacancies-tabs
            :tab="filter.tab"
            :central-href="tabHref('central')"
            :service-href="tabHref('service')"
            :busy="busy"
            @select="onTabClick"
        ></vacancies-tabs>
        <vacancies-filters
            :filter="filter"
            :search-text="qInput"
            :options="options"
            :busy="busy"
            :dirty="filterDirty"
            :images="images"
            @search="onSearchInput"
            @enter="onSearchEnter"
            @city="setCity"
            @dept="setDept"
            @sort="setSort"
            @manager="setManager"
            @reset="resetFilters"
        ></vacancies-filters>
        <div ref="listWrap" class="mt-6" :style="lockedHeight ? {minHeight: lockedHeight} : {}">
            <vacancies-skeleton v-if="showSkeleton"></vacancies-skeleton>
            <vacancies-states
                v-else-if="status !== 'ready'"
                :status="status"
                :busy="busy"
                :images="images"
                @retry="retry"
                @reset="resetFilters"
            ></vacancies-states>
            <vacancies-list
                v-else
                :items="items"
                :page="page"
                :pages="pages"
                :open-id="openId"
                :user="user"
                :urls="urls"
                :busy="busy"
                :images="images"
                :pager-labels="pagerLabels"
                @toggle="toggleCard"
                @apply="openApply"
                @page="setPage"
            ></vacancies-list>
        </div>
        <vacancies-apply-modal
            v-if="modal"
            :vacancy="modal"
            :user="user"
            :urls="urls"
            :limits="limits"
            :form="form"
            :images="images"
            @close="closeApply"
            @send="sendApply"
            @file="onResume"
            @clear-file="clearResume"
            @update:comment="form.comment = $event"
            @update:consent="form.consent = $event"
        ></vacancies-apply-modal>
    </div>
</template>
<?php
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar.php';
include __DIR__ . '/ui/header.php';
include __DIR__ . '/ui/tabs.php';
include __DIR__ . '/ui/filters.php';
include __DIR__ . '/ui/list.php';
include __DIR__ . '/ui/card.php';
include __DIR__ . '/ui/blocks.php';
include __DIR__ . '/ui/documents.php';
include __DIR__ . '/ui/contact.php';
include __DIR__ . '/ui/apply-modal.php';
include __DIR__ . '/ui/states.php';
include __DIR__ . '/ui/skeleton.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/pager.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/modal.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/textarea.php';
