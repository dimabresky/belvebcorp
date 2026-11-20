(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('[data-canteen]').forEach(function (root) {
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
