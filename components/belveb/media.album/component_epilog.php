<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\UI\Extension;

// Runs on every hit, also when the component result comes from the cache.
Extension::load('ui.vue3');
