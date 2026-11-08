<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Page\Asset;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');

$template = SITE_TEMPLATE_PATH;
$asset = Asset::getInstance();
$asset->addCss($template . '/js/toast/vue-sonner.css');

$config = [
    'js' => $template . '/js/toast/vue-sonner.js',
    'label' => (string) GetMessage('BELVEB_FOOTER_TOASTS'),
    'successIcon' => $template . '/images/toast/icon-success.svg',
    'errorIcon' => $template . '/images/toast/icon-error.svg',
];
?>
<template id="site-toaster-template">
<site-toaster
    position="bottom-right"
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
        <img :src="successIcon" width="16" height="16" alt="">
    </template>
    <template v-slot:error-icon>
        <img :src="errorIcon" width="16" height="16" alt="">
    </template>
</site-toaster>
</template>
<div id="site-toasts"></div>
<script>
BX.namespace('BelvebToast');
BX.BelvebToast.config = <?= Json::encode($config) ?>;
BX.BelvebToast.pending = BX.BelvebToast.pending || [];
BX.BelvebToast.show = function (kind, text) {
    BX.BelvebToast.pending.push([kind, text]);
};
BX.ready(function () {
    var config = BX.BelvebToast.config || {};

    var toastClass = 'flex w-max max-w-full items-center gap-2 rounded-[12px] py-3 text-[14px] font-bold leading-[20px] text-white shadow-[0_10px_7.5px_rgba(0,0,0,0.1),0_4px_3px_rgba(0,0,0,0.1)]';
    var successClass = 'bg-toast-success px-5';
    var errorClass = 'bg-toast-error px-4';

    function flush(show) {
        var queued = BX.BelvebToast.pending || [];
        BX.BelvebToast.pending = [];
        queued.forEach(function (item) {
            show(item[0], item[1]);
        });
    }

    function fallbackShow(kind, text) {
        var root = document.getElementById('site-toasts');
        if (!root) {
            return;
        }
        root.className = 'pointer-events-none fixed right-6 bottom-6 z-[60] flex flex-col items-end gap-2';
        var success = kind === 'success';
        var item = document.createElement('div');
        item.setAttribute('role', success ? 'status' : 'alert');
        item.className = toastClass + ' ' + (success ? successClass : errorClass);
        var icon = document.createElement('img');
        icon.src = success ? (config.successIcon || '') : (config.errorIcon || '');
        icon.width = 16;
        icon.height = 16;
        icon.alt = '';
        var message = document.createElement('p');
        message.className = 'min-w-0 text-[14px] font-bold leading-[20px]';
        message.textContent = text == null ? '' : String(text);
        item.appendChild(icon);
        item.appendChild(message);
        root.appendChild(item);
        setTimeout(function () {
            if (item.parentNode) {
                item.parentNode.removeChild(item);
            }
        }, 5000);
    }

    function useFallback() {
        if (BX.BelvebToast.fallback) {
            return;
        }
        BX.BelvebToast.fallback = true;
        BX.BelvebToast.mounted = true;
        BX.BelvebToast.show = fallbackShow;
        flush(fallbackShow);
    }

    function mount() {
        if (BX.BelvebToast.mounted) {
            return;
        }
        var root = document.getElementById('site-toasts');
        var source = document.getElementById('site-toaster-template');
        if (!BX.BelvebToast.Toaster || !root || !source) {
            useFallback();
            return;
        }
        try {
            var app = BX.Vue3.BitrixVue.createApp({
                data: function () {
                    return {
                        label: config.label || '',
                        successIcon: config.successIcon || '',
                        errorIcon: config.errorIcon || '',
                        hostStyle: {fontFamily: 'inherit', '--width': '524px'},
                        toastOptions: {
                            unstyled: true,
                            classes: {
                                toast: toastClass,
                                title: 'text-[14px] font-bold leading-[20px]',
                                icon: 'size-4 shrink-0',
                                content: 'min-w-0',
                                success: successClass,
                                error: errorClass,
                            },
                        },
                    };
                },
                template: source.innerHTML,
            });
            app.component('site-toaster', BX.BelvebToast.Toaster);
            app.mount('#site-toasts');
        } catch (error) {
            useFallback();
            return;
        }
        BX.BelvebToast.mounted = true;
        flush(BX.BelvebToast.show);
    }

    function loadBundle(attempt) {
        var script = document.createElement('script');
        script.src = config.js;
        script.onload = function () {
            if (BX.BelvebToast.Toaster) {
                mount();
                return;
            }
            if (attempt < 1) {
                loadBundle(attempt + 1);
                return;
            }
            useFallback();
        };
        script.onerror = function () {
            if (attempt < 1) {
                loadBundle(attempt + 1);
                return;
            }
            useFallback();
        };
        document.head.appendChild(script);
    }

    function boot() {
        loadBundle(0);
    }

    if (BX.Vue3 && BX.Vue3.BitrixVue) {
        boot();
        return;
    }
    BX.loadExt('ui.vue3').then(boot);
});
</script>
