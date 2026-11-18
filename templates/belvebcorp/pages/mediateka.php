<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

$APPLICATION->IncludeComponent('belveb:media', '', ['SEF_FOLDER' => '/employers/media/']);
