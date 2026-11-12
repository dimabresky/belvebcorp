<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Page\Asset;
use Bitrix\Main\Page\AssetLocation;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');

$template = SITE_TEMPLATE_PATH;
$asset = Asset::getInstance();
$asset->addCss($template . '/js/toast/vue-sonner.css');
$asset->addString(
    '<style>@media (min-width:601px){[data-sonner-toast][data-x-position="center"]{left:50%;translate:-50% 0}}</style>',
    true,
    AssetLocation::AFTER_CSS
);
$asset->addJs($template . '/js/toast/boot.js');

$config = [
    'js' => $template . '/js/toast/vue-sonner.js',
    'label' => (string) GetMessage('BELVEB_FOOTER_TOASTS'),
    'successIcon' => $template . '/images/toast/icon-success.svg',
    'errorIcon' => $template . '/images/toast/icon-error.svg',
    'toastClass' => 'flex w-max max-w-full items-center gap-2 rounded-[12px] py-3 text-[18px] font-bold leading-[24px] text-white shadow-[0_10px_7.5px_rgba(0,0,0,0.1),0_4px_3px_rgba(0,0,0,0.1)]',
    'successClass' => 'bg-toast-success px-5',
    'errorClass' => 'bg-toast-error px-4',
    'titleClass' => 'text-[18px] font-bold leading-[24px]',
    'messageClass' => 'min-w-0 text-[18px] font-bold leading-[24px]',
    'iconClass' => 'h-5 w-5 shrink-0',
    'contentClass' => 'min-w-0',
    'rootClass' => 'pointer-events-none fixed bottom-6 left-0 right-0 z-[60] flex flex-col items-center gap-2',
];
?>
<template id="site-toaster-template">
<site-toaster
    position="bottom-center"
    :offset="24"
    :duration="5000"
    :gap="8"
    :expand="true"
    :close-button="false"
    :container-aria-label="label"
    :style="hostStyle"
    :toast-options="toastOptions"
>
    <template v-slot:success-icon>
        <img :src="successIcon" width="20" height="20" alt="">
    </template>
    <template v-slot:error-icon>
        <img :src="errorIcon" width="20" height="20" alt="">
    </template>
</site-toaster>
</template>
<div id="site-toasts"></div>
<script type="application/json" id="site-toast-config"><?= Json::encode($config) ?></script>
