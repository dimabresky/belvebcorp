<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

// Phrases live with the extension; this folder has no lang file of its own.
Loc::loadMessages(__DIR__ . '/../install/js/belveb/booking/lang/ru/config.php');

include __DIR__ . '/bits.php';
include __DIR__ . '/room-card.php';
include __DIR__ . '/filters.php';
include __DIR__ . '/timeline.php';
include __DIR__ . '/modal.php';
