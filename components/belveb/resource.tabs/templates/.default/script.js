(function () {
    var onReady = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    onReady(function () {
        document.querySelectorAll('[data-resource-tabs]').forEach(function (root) {
            var buttons = root.querySelectorAll('[data-resource-tab]');
            var panels = root.querySelectorAll('[data-resource-panel]');
            var show = function (index) {
                buttons.forEach(function (button) {
                    var on = button.getAttribute('data-resource-tab') === index;
                    button.setAttribute('aria-selected', on ? 'true' : 'false');
                    button.className = on ? button.getAttribute('data-class-on') : button.getAttribute('data-class-off');
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.getAttribute('data-resource-panel') !== index);
                });
            };
            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    show(button.getAttribute('data-resource-tab'));
                });
            });
            root.querySelectorAll('a[href^="#resource-tab-"]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    var match = (link.getAttribute('href') || '').match(/^#resource-tab-(\d+)$/);
                    if (!match || !root.querySelector('[data-resource-tab="' + match[1] + '"]')) {
                        return;
                    }
                    event.preventDefault();
                    show(match[1]);
                    root.scrollIntoView({ block: 'start' });
                });
            });
        });
    });
}());
