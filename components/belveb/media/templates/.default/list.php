<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var CMain $APPLICATION */

$APPLICATION->IncludeComponent('belveb:media.list', '', ['FOLDER_CODE' => ''], $this->getComponent());
