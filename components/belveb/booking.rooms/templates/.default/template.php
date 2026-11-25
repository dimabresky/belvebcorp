<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\Localization\Loc;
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
include __DIR__ . '/ui/rooms-list.php';
?>
<template id="booking-rooms-root">
    <booking-rooms-list :payload="payload"></booking-rooms-list>
</template>
<div id="booking-app"></div>
<script>
BX.ready(function () {
    BX.Booking.mount(<?= Json::encode($arResult) ?>, '#booking-rooms-root');
});
</script>
