(function () {
    const onReady = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    onReady(function () {
        document.querySelectorAll('[data-time-schedule]').forEach(function (root) {
            const tabs = root.querySelectorAll('[data-time-tab]');
            const panels = root.querySelectorAll('[data-time-panel]');
            const show = function (index) {
                tabs.forEach(function (tab) {
                    const on = tab.getAttribute('data-time-tab') === index;
                    tab.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.getAttribute('data-time-panel') !== index);
                });
            };
            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    show(tab.getAttribute('data-time-tab'));
                });
            });
        });
    });
})();
