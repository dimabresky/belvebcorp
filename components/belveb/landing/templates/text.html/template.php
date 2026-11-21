<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$html = \Belveb\Landing\Values::html($arResult['DATA']['html'] ?? '');
if ($html === '') {
    return;
}
?>
<section data-belveb-text><?= $html ?></section>
