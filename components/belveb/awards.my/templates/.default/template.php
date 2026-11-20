<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\Web\Json;

// Vue already loaded by notify.bell in the header for every authorized user.

$keys = [
    'BELVEB_AWARDS_MY_TITLE',
    'BELVEB_AWARDS_MY_BANNER_TITLE',
    'BELVEB_AWARDS_MY_BANNER_TEXT',
    'BELVEB_AWARDS_MY_YEAR',
    'BELVEB_AWARDS_MY_ALL',
    'BELVEB_AWARDS_MY_EMPTY',
    'BELVEB_AWARDS_MY_DATE',
    'BELVEB_AWARDS_MY_REASON',
    'BELVEB_AWARDS_MY_SCAN',
    'BELVEB_AWARDS_SCAN_NOT_FOUND',
    'BELVEB_AWARDS_LOAD_ERROR',
    'BELVEB_AWARDS_LOAD_ERROR_TEXT',
    'BELVEB_AWARDS_RETRY',
    'BELVEB_AWARDS_LOADING',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}

$state = is_array($arResult['STATE'] ?? null) ? $arResult['STATE'] : [];
$status = (string) ($state['status'] ?? '');
$itemsCount = is_array($state['items'] ?? null) ? count($state['items']) : 0;
$skel = max(1, min(6, $itemsCount));
$payload = [
    'state' => $state,
    'pageUrl' => (string) ($arParams['PAGE_URL'] ?? '/profile/awards/'),
    'awardsUrl' => (string) ($state['awardsUrl'] ?? '/employers/awards/'),
    'signed' => $this->getComponent()->getSignedParameters(),
    'images' => $this->GetFolder() . '/images/',
];
?>
<script>
BX.message(<?= Json::encode($messages) ?>);
</script>
<div id="awards-my-root" class="mt-[30px] w-full" data-awards-my>
    <?php if ($status === 'ready'): ?>
        <div class="awards-my-list" aria-hidden="true">
            <?php for ($i = 0; $i < $skel; $i++): ?>
                <div class="awards-my-card">
                    <span class="awards-skel ml-auto block h-6 w-12 rounded"></span>
                    <span class="awards-skel mt-3 block h-5 w-2/3 rounded"></span>
                    <span class="awards-skel mt-3 block h-4 w-1/3 rounded"></span>
                    <span class="awards-skel mt-3 block h-4 w-1/2 rounded"></span>
                    <span class="awards-skel mt-4 block h-9 w-40 rounded"></span>
                </div>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
<script type="application/json" id="awards-my-data"><?= Json::encode($payload) ?></script>
<template id="awards-my">
    <div class="flex w-full flex-col">
        <?php include __DIR__ . '/ui/banner.php'; ?>
        <div class="mt-8">
            <?php include __DIR__ . '/ui/list.php'; ?>
        </div>
    </div>
</template>
<?php
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/loader.php';
