<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var CMain $APPLICATION */

$APPLICATION->IncludeComponent('belveb:media.album', '', ['ELEMENT_CODE' => (string) $arResult['ALBUM_CODE']], $this->getComponent());
