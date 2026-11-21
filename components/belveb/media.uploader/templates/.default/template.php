<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();

}

$config = [
    'elementId' => (int) $arResult['ELEMENT_ID'],
    'componentName' => (string) $arResult['COMPONENT'],
    'signedParameters' => (string) $arResult['SIGNED'],
    'limits' => $arResult['LIMITS'],
    'messages' => $arResult['MESSAGES'],
];
$json = json_encode($config, JSON_UNESCAPED_UNICODE);
?>
<div id="belveb-media-uploader" data-config="<?= htmlspecialcharsbx((string) $json) ?>" hidden></div>
