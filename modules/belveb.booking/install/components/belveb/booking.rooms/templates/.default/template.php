<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

$image = $this->GetFolder() . '/images';
$arResult['assets'] = [
    'calendar' => $image . '/icon-calendar.svg',
    'time' => $image . '/icon-time.svg',
    'people' => $image . '/icon-people.svg',
    'person' => $image . '/icon-person.svg',
    'building' => $image . '/icon-building.svg',
    'search' => $image . '/icon-search.svg',
    'chevron' => $image . '/icon-chevron.svg',
    'chevronSm' => $image . '/icon-chevron-sm.svg',
];

Extension::load('belveb.booking');
include $_SERVER['DOCUMENT_ROOT'] . '/local/modules/belveb.booking/ui/shared.php';
include __DIR__ . '/ui/rooms-list.php';
?>
<template id="belveb-booking-rooms-root">
    <belveb-booking-rooms-list :payload="payload"></belveb-booking-rooms-list>
</template>
<div id="belveb-booking-app"></div>
<script>
BX.ready(function () {
    BX.Belveb.Booking.mount(<?= Json::encode($arResult) ?>, '#belveb-booking-rooms-root');
});
</script>
