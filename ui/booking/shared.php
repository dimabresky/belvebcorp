<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$datepicker = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/js/datepicker');
$modalCss = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');
?>
<link rel="stylesheet" href="<?= $modalCss ?>">
<link rel="stylesheet" href="<?= $datepicker ?>/datepicker.min.css">
<script src="<?= $datepicker ?>/datepicker-full.min.js"></script>
<script src="<?= $datepicker ?>/datepicker-ru.js"></script>
<script>BX.namespace('Booking'); BX.Booking.modalJs = <?= \Bitrix\Main\Web\Json::encode(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.js') ?>;</script>
<?php

include dirname(__DIR__) . '/modal.php';
include dirname(__DIR__) . '/flutter-tabs.php';
include __DIR__ . '/bits.php';
include __DIR__ . '/room-card.php';
include __DIR__ . '/filters.php';
include __DIR__ . '/timeline.php';
include __DIR__ . '/modal.php';
