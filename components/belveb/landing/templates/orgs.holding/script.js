(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('[data-belveb-holding]').forEach(function (root) {
            const tabs = [...root.querySelectorAll('[data-holding-tab]')];
            const panels = [...root.querySelectorAll('[data-holding-panel]')];
            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    const id = tab.getAttribute('data-holding-tab');
                    tabs.forEach(function (item) {
                        const active = item === tab;
                        item.classList.toggle('is-active', active);
                        item.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                    panels.forEach(function (panel) {
                        panel.hidden = panel.getAttribute('data-holding-panel') !== id;
                    });
                });
            });
        });
    });
})();
