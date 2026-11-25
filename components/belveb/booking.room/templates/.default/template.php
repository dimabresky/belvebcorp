<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

if (empty($arResult['found'])) {
    echo '<p class="text-[15px] text-muted">Переговорная не найдена</p>';

    return;
}

Extension::load('ui.vue3');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/photoswipe/photoswipe.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/photoswipe/photoswipe.js');
$bookingJs = SITE_TEMPLATE_PATH . '/js/booking/';
foreach (['values.js', 'people.js', 'schedule.js', 'view-mapper.js', 'app.js'] as $file) {
    $this->addExternalJs($bookingJs . $file);
}
$phrases = Loc::loadLanguageFile(__FILE__);
if (is_array($phrases) && $phrases !== []) {
    echo '<script>BX.message(' . Json::encode($phrases) . ')</script>';
}
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/booking/shared.php';
include __DIR__ . '/ui/confirm.php';
include __DIR__ . '/ui/room-detail.php';
?>
<template id="booking-room-root">
    <booking-room-detail :payload="payload"></booking-room-detail>
</template>
<div id="booking-app"></div>
<script>
BX.ready(function () {
    BX.Booking.mount(<?= Json::encode($arResult) ?>, '#booking-room-root');
});
</script>
