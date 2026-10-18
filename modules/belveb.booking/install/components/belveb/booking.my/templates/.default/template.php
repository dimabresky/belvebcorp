<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load(['ui.vue3', 'belveb.booking']);
include $_SERVER['DOCUMENT_ROOT'] . '/local/modules/belveb.booking/ui/shared.php';
include __DIR__ . '/ui/my-bookings.php';
?>
<template id="belveb-booking-my-root">
    <belveb-booking-my-bookings :payload="payload"></belveb-booking-my-bookings>
</template>
<div id="belveb-booking-app"></div>
<script>
BX.ready(function () {
    BX.Belveb.Booking.mount(<?= Json::encode($arResult) ?>, '#belveb-booking-my-root');
});
</script>
