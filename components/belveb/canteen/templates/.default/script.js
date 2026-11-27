(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        const desktop = window.matchMedia('(width >= 64rem)');
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        document.querySelectorAll('[data-canteen]').forEach(function (root) {
            const panel = root.querySelector('.canteen-panel');
            const body = root.querySelector('.canteen-panel__body');
            if (panel && body) {
                const opened = function () {
                    return desktop.matches ? root.hasAttribute('data-open') : root.classList.contains('is-open');
                };
                const conceal = function () {
                    body.style.overflow = 'hidden';
                };
                const reveal = function () {
                    body.style.overflow = opened() ? 'visible' : 'hidden';
                };
                reveal();
                panel.addEventListener('transitionend', function (event) {
                    if (event.target !== panel || event.propertyName !== 'grid-template-rows') {
                        return;
                    }
                    reveal();
                });
                new MutationObserver(function () {
                    if (!opened()) {
                        conceal();
                        return;
                    }
                    if (reduced.matches) {
                        reveal();
                    }
                }).observe(root, { attributes: true, attributeFilter: ['class', 'data-open'] });
                desktop.addEventListener('change', reveal);
            }
            const when = root.querySelector('[data-canteen-when]');
            root.querySelectorAll('[data-canteen-tab]').forEach(function (tab) {
                tab.addEventListener('click', function () {
                    const name = tab.getAttribute('data-canteen-tab');
                    root.querySelectorAll('[data-canteen-tab]').forEach(function (item) {
                        const on = item === tab;
                        item.classList.toggle('is-active', on);
                        item.setAttribute('aria-selected', on ? 'true' : 'false');
                    });
                    root.querySelectorAll('[data-canteen-meal]').forEach(function (meal) {
                        meal.classList.toggle('is-active', meal.getAttribute('data-canteen-meal') === name);
                    });
                    if (when) {
                        when.textContent = tab.getAttribute('data-label') + ' ' + tab.getAttribute('data-from') + '-' + tab.getAttribute('data-to');
                    }
                });
            });
        });

        document.querySelectorAll('[data-canteen-reload]').forEach(function (button) {
            button.addEventListener('click', function () {
                window.location.reload();
            });
        });
    });
})();
