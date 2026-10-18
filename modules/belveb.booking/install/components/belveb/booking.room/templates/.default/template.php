<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

if (empty($arResult['found'])) {
    echo '<p class="text-[15px] text-muted">' . GetMessage('BELVEB_BOOKING_ROOM_NOT_FOUND') . '</p>';

    return;
}

Extension::load(['ui.vue3', 'belveb.booking']);
include $_SERVER['DOCUMENT_ROOT'] . '/local/modules/belveb.booking/ui/shared.php';
include __DIR__ . '/ui/room-detail.php';
?>
<template id="belveb-booking-room-root">
    <belveb-booking-room-detail :payload="payload"></belveb-booking-room-detail>
</template>
<div id="belveb-booking-app"></div>
<script>
BX.ready(function () {
    BX.Belveb.Booking.mount(<?= Json::encode($arResult) ?>, '#belveb-booking-room-root');
});
</script>
