<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');
$bookingJs = SITE_TEMPLATE_PATH . '/js/booking/';
foreach (['values.js', 'people.js', 'schedule.js', 'view-mapper.js', 'app.js'] as $file) {
    $this->addExternalJs($bookingJs . $file);
}
$phrases = Loc::loadLanguageFile(__FILE__);
if (is_array($phrases) && $phrases !== []) {
    echo '<script data-skip-moving="true">BX.message(' . Json::encode($phrases) . ')</script>';
}
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/booking/shared.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/booking/details.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/booking/edit.php';
include __DIR__ . '/ui/list.php';
?>
<template id="booking-profile-root">
    <booking-profile-list :payload="payload"></booking-profile-list>
</template>
<div id="booking-app"></div>
<script data-skip-moving="true">
BX.ready(function () {
    BX.Booking.mount(<?= Json::encode($arResult) ?>, '#booking-profile-root');
});
</script>
