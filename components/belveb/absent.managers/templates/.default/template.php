<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\Web\Json;

$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker.min.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker-full.min.js');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker-ru.js');

$keys = [
    'BELVEB_ABSENT_TITLE',
    'BELVEB_ABSENT_PERIOD',
    'BELVEB_ABSENT_TODAY',
    'BELVEB_ABSENT_WEEK',
    'BELVEB_ABSENT_SEARCH',
    'BELVEB_ABSENT_SEARCH_LABEL',
    'BELVEB_ABSENT_DATE',
    'BELVEB_ABSENT_FOUND',
    'BELVEB_ABSENT_FOUND_TAIL',
    'BELVEB_ABSENT_SUBSTITUTES',
    'BELVEB_ABSENT_NO_SUBSTITUTE',
    'BELVEB_ABSENT_WHO',
    'BELVEB_ABSENT_DUTIES',
    'BELVEB_ABSENT_ORDER',
    'BELVEB_ABSENT_ACTING',
    'BELVEB_ABSENT_EXPAND',
    'BELVEB_ABSENT_EMPTY_TITLE',
    'BELVEB_ABSENT_EMPTY_TEXT',
    'BELVEB_ABSENT_NONE_TITLE',
    'BELVEB_ABSENT_NONE_TEXT',
    'BELVEB_ABSENT_RESET',
    'BELVEB_ABSENT_ERROR_TITLE',
    'BELVEB_ABSENT_ERROR_TEXT',
    'BELVEB_ABSENT_RETRY',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}
$filter = is_array($arResult['FILTER'] ?? null) ? $arResult['FILTER'] : [];
$payload = [
    'filter' => [
        'period' => (string) ($filter['period'] ?? '') === 'week' ? 'week' : 'today',
        'date' => (string) ($filter['date'] ?? ''),
        'q' => (string) ($filter['q'] ?? ''),
    ],
    'signed' => $this->getComponent()->getSignedParameters(),
    'images' => $this->GetFolder() . '/images/',
    'searchIcon' => SITE_TEMPLATE_PATH . '/images/icon-search.svg',
    'calendarIcon' => SITE_TEMPLATE_PATH . '/images/icon-calendar.svg',
];
?>
<script>
BX.message(<?= Json::encode($messages) ?>);
</script>
<div id="absent-root" class="w-full min-w-0">
    <h2 class="text-[30px] font-bold text-foreground"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_ABSENT_TITLE')) ?></h2>
    <div class="mt-6 flex flex-col gap-4" aria-hidden="true">
        <?php for ($i = 0; $i < 4; $i++) { ?>
            <div class="absent-card flex items-center gap-5 rounded-[20px] bg-surface p-6">
                <span class="absent-skel absent-skel-avatar shrink-0 rounded-full"></span>
                <span class="flex min-w-0 flex-1 flex-col gap-2">
                    <span class="absent-skel h-4 w-2/5 rounded"></span>
                    <span class="absent-skel h-3 w-1/4 rounded"></span>
                    <span class="absent-skel h-3 w-1/3 rounded"></span>
                    <span class="absent-skel h-3 w-1/2 rounded"></span>
                </span>
            </div>
        <?php } ?>
    </div>
</div>
<script type="application/json" id="absent-data"><?= Json::encode($payload) ?></script>
<template id="absent-page">
    <div class="w-full min-w-0">
        <h2 class="text-[30px] font-bold text-foreground">{{ text('BELVEB_ABSENT_TITLE') }}</h2>
        <div class="mt-6">
            <absent-toolbar
                :period="filter.period"
                :query="filter.q"
                :date="filter.date"
                :search-icon="searchIcon"
                :calendar-icon="calendarIcon"
                @period="setPeriod"
                @input="setQuery"
                @date="setDate"
            ></absent-toolbar>
        </div>
        <p v-if="showCount" class="mt-4 text-[15px] leading-5 text-muted">
            {{ text('BELVEB_ABSENT_FOUND') }}
            <span class="font-medium text-foreground">{{ total }}</span>
            {{ text('BELVEB_ABSENT_FOUND_TAIL') }}
        </p>
        <div class="mt-4">
            <absent-skeleton v-if="status === 'loading'"></absent-skeleton>
            <absent-states
                v-else-if="status === 'error'"
                status="error"
                :images="images"
                @retry="retry"
            ></absent-states>
            <absent-states
                v-else-if="items.length === 0"
                :status="filter.q ? 'none' : 'empty'"
                :images="images"
                @reset="resetQuery"
            ></absent-states>
            <div v-else class="flex flex-col gap-4">
                <absent-card
                    v-for="item in items"
                    :key="item.id"
                    :item="item"
                    :open="openId === item.id"
                    :images="images"
                    :calendar-icon="calendarIcon"
                    @toggle="toggle"
                ></absent-card>
            </div>
        </div>
    </div>
</template>
<?php
include __DIR__ . '/ui/toolbar.php';
include __DIR__ . '/ui/card.php';
include __DIR__ . '/ui/skeleton.php';
include __DIR__ . '/ui/states.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar-frame.php';
