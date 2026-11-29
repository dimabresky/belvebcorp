<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Page\Asset;
use Bitrix\Main\Web\Json;

$template = SITE_TEMPLATE_PATH;
$asset = Asset::getInstance();
$asset->addCss($template . '/js/modal/vue-final-modal.css');
$asset->addCss($template . '/js/datepicker/datepicker.min.css');
$asset->addJs($template . '/js/datepicker/datepicker-full.min.js');
$asset->addJs($template . '/js/datepicker/datepicker-ru.js');
$asset->addString(
    '<script data-skip-moving="true">BX.namespace(\'Booking\'); BX.Booking.modalJs = '
    . Json::encode($template . '/js/modal/vue-final-modal.js')
    . ';</script>',
    true
);

include dirname(__DIR__) . '/modal.php';
include dirname(__DIR__) . '/photoswipe.php';
include dirname(__DIR__) . '/loader.php';
include dirname(__DIR__) . '/pagination.php';
include dirname(__DIR__) . '/flutter-tabs.php';
include __DIR__ . '/bits.php';
include __DIR__ . '/room-card.php';
include __DIR__ . '/filters.php';
include __DIR__ . '/timeline.php';
include __DIR__ . '/people-picker.php';
include __DIR__ . '/modal.php';
