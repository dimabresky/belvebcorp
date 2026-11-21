BX.namespace('BelvebToast');
BX.BelvebToast.pending = BX.BelvebToast.pending || [];
BX.BelvebToast.show = function (kind, text) {
    BX.BelvebToast.pending.push([kind, text]);
};

BX.ready(function () {
    var config = {};
    var node = document.getElementById('site-toast-config');
    if (node) {
        try {
            config = JSON.parse(node.textContent || '{}');
        } catch (error) {
            config = {};
        }
    }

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
        root.className = config.rootClass || '';
        var success = kind === 'success';
        var item = document.createElement('div');
        item.setAttribute('role', success ? 'status' : 'alert');
        item.className = (config.toastClass || '') + ' ' + (success ? config.successClass : config.errorClass);
        var icon = document.createElement('img');
        icon.src = success ? (config.successIcon || '') : (config.errorIcon || '');
        icon.width = 20;
        icon.height = 20;
        icon.alt = '';
        var message = document.createElement('p');
        message.className = config.messageClass || '';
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
                                toast: config.toastClass || '',
                                title: config.titleClass || '',
                                icon: config.iconClass || '',
                                content: config.contentClass || '',
                                success: config.successClass || '',
                                error: config.errorClass || '',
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

    // The bundle reads BX.Vue3 as it runs, so it loads after ui.vue3. BX.load reports a failed request.
    function loadBundle(attempt) {
        if (!config.js) {
            useFallback();
            return;
        }
        BX.load([config.js], function () {
            if (BX.BelvebToast.Toaster) {
                mount();
                return;
            }
            useFallback();
        }, document, function () {
            if (attempt < 1) {
                loadBundle(attempt + 1);
                return;
            }
            useFallback();
        });
    }

    if (BX.Vue3 && BX.Vue3.BitrixVue) {
        loadBundle(0);
        return;
    }
    BX.loadExt('ui.vue3').then(function () {
        loadBundle(0);
    });
});
