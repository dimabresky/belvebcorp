<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$datepicker = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/js/datepicker');
?>
<link rel="stylesheet" href="<?= $datepicker ?>/datepicker.min.css">
<script src="<?= $datepicker ?>/datepicker-full.min.js"></script>
<script src="<?= $datepicker ?>/datepicker-ru.js"></script>
<?php

include dirname(__DIR__) . '/flutter-tabs.php';
include __DIR__ . '/bits.php';
include __DIR__ . '/room-card.php';
include __DIR__ . '/filters.php';
include __DIR__ . '/timeline.php';
include __DIR__ . '/modal.php';
