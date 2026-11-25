<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

// Vue: для авторизованного уже подключён колокольчиком (notify.bell, header.php).
// Гостю колокольчик Vue не грузит — подключаем только ему. Решение Дмитрия: страницы наград на Vue.
global $USER;
if (!is_object($USER) || !$USER->IsAuthorized()) {
    Extension::load('ui.vue3');
}

$keys = [
    'BELVEB_AWARDS_PAGE_TITLE',
    'BELVEB_AWARDS_TABS_LABEL',
    'BELVEB_AWARDS_EMPTY_TAB',
    'BELVEB_AWARDS_NO_CATEGORIES',
    'BELVEB_AWARDS_LOAD_ERROR',
    'BELVEB_AWARDS_LOAD_ERROR_TEXT',
    'BELVEB_AWARDS_RETRY',
    'BELVEB_AWARDS_LOADING',
    'BELVEB_AWARDS_PAGER_NAV',
    'BELVEB_AWARDS_PAGER_PREV',
    'BELVEB_AWARDS_PAGER_NEXT',
    'BELVEB_AWARDS_YEAR',
    'BELVEB_AWARDS_ALL_YEARS',
    'BELVEB_AWARDS_DEPARTMENTS',
    'BELVEB_AWARDS_SEARCH',
    'BELVEB_AWARDS_NOT_FOUND',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}

$state = is_array($arResult['STATE'] ?? null) ? $arResult['STATE'] : [];
$tabs = is_array($state['tabs'] ?? null) ? $state['tabs'] : [];
$itemsCount = is_array($state['items'] ?? null) ? count($state['items']) : 0;
$skel = max(3, min((int) ($arResult['PAGE_SIZE'] ?? 12), $itemsCount));
$skel = (int) (ceil($skel / 3) * 3);
$payload = [
    'state' => $state,
    'pageSize' => (int) ($arResult['PAGE_SIZE'] ?? 12),
    'pageUrl' => (string) ($arResult['PAGE_URL'] ?? '/employers/awards/'),
    'signed' => $this->getComponent()->getSignedParameters(),
    'images' => $this->GetFolder() . '/images/',
];
?>
<script>
BX.message(<?= Json::encode($messages) ?>);
</script>
<div id="awards-root" class="mt-[30px] w-full" data-awards>
    <?php if ($tabs !== []): ?>
        <nav class="flex flex-wrap gap-2.5" role="tablist" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_AWARDS_TABS_LABEL')) ?>">
            <?php foreach ($tabs as $tab): ?>
                <?php
                $code = (string) ($tab['code'] ?? '');
                $active = $code !== '' && $code === (string) ($state['tab'] ?? '');
                ?>
                <a
                    href="<?= htmlspecialcharsbx((string) ($tab['url'] ?? '#')) ?>"
                    role="tab"
                    class="pill<?= $active ? ' pill-active' : '' ?>"
                    aria-selected="<?= $active ? 'true' : 'false' ?>"
                ><?= htmlspecialcharsbx((string) ($tab['name'] ?? '')) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <div class="awards-grid mt-8" aria-hidden="true">
        <?php for ($i = 0; $i < $skel; $i++): ?>
            <div class="awards-card">
                <div class="awards-card__hero awards-skel"></div>
                <div class="awards-card__body">
                    <span class="awards-skel size-[65px] rounded-full"></span>
                    <div class="awards-card__meta flex flex-col gap-2">
                        <span class="awards-skel h-4 w-4/5 rounded"></span>
                        <span class="awards-skel h-3 w-1/2 rounded"></span>
                        <span class="awards-skel h-3 w-2/3 rounded"></span>
                    </div>
                </div>
            </div>
        <?php endfor; ?>
    </div>
</div>
<script type="application/json" id="awards-data"><?= Json::encode($payload) ?></script>
<template id="awards-page">
    <div class="flex w-full flex-col">
        <h2 class="text-[30px] font-bold text-foreground">{{ text('BELVEB_AWARDS_PAGE_TITLE') }}</h2>
        <div class="mt-6">
            <?php include __DIR__ . '/ui/tabs.php'; ?>
        </div>
        <div class="mt-8">
            <?php include __DIR__ . '/ui/banner.php'; ?>
        </div>
        <?php include __DIR__ . '/ui/filters.php'; ?>
        <div class="mt-8">
            <?php include __DIR__ . '/ui/grid.php'; ?>
        </div>
    </div>
</template>
<?php
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/period-pills.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/pager.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar-frame.php';
