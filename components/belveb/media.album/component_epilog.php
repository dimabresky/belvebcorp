<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Page\Asset;
use Bitrix\Main\UI\Extension;

// Runs on every hit, also when the component result comes from the cache.
Extension::load('ui.vue3');
$asset = Asset::getInstance();
$asset->addCss(SITE_TEMPLATE_PATH . '/js/photoswipe/photoswipe.css');
$asset->addJs(SITE_TEMPLATE_PATH . '/js/photoswipe/photoswipe.js');
