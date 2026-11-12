<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Belveb\Doc\LibraryService;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');

$phrases = Loc::loadLanguageFile(__FILE__);
if (is_array($phrases) && $phrases !== []) {
    echo '<script>BX.message(' . Json::encode($phrases) . ')</script>';
}

$images = $this->GetFolder() . '/images/';
$payload = [
    'folders' => $arResult['FOLDERS'],
    'files' => $arResult['FILES'],
    'folder' => $arResult['FOLDER'],
    'error' => $arResult['ERROR'],
    'maxBytes' => LibraryService::MAX_BYTES,
    'component' => $arResult['COMPONENT'],
    'signedParameters' => $arResult['SIGNED_PARAMETERS'],
    'uploadUrl' => $arResult['UPLOAD_URL'],
    'downloadUrl' => $arResult['DOWNLOAD_URL'],
    'pageSize' => $arResult['PAGE_SIZE'],
    'bundle' => SITE_TEMPLATE_PATH . '/js/docs/library.js',
    'assets' => [
        'info' => $images . 'info.svg',
        'addDocument' => $images . 'add-document.svg',
        'addFolder' => $images . 'add-folder.svg',
        'file' => $images . 'file-line.svg',
        'download' => $images . 'download.png',
        'star' => $images . 'star.svg',
        'trash' => $images . 'trash.png',
        'folder' => $images . 'folder.svg',
        'folderBack' => $images . 'folder-back.svg',
        'folderFront' => $images . 'folder-front.svg',
        'folderSm' => $images . 'folder-sm.svg',
        'back' => $images . 'back.svg',
        'crumb' => $images . 'crumb.svg',
        'upload' => $images . 'upload.svg',
        'all' => $images . 'all-documents.svg',
    ],
];

include __DIR__ . '/ui/library.php';
?>
<template id="doc-favorites-root">
    <doc-favorites :payload="payload"></doc-favorites>
</template>
<div id="doc-favorites-app"></div>
<script>
BX.ready(function () {
    var payload = <?= Json::encode($payload) ?>;
    var start = function () {
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp({
            data: function () {
                return {payload: payload};
            },
            template: '#doc-favorites-root',
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.mount('#doc-favorites-app');
    };
    if (BX.BelvebDocs) {
        start();
        return;
    }
    BX.loadScript(payload.bundle, start);
});
</script>
