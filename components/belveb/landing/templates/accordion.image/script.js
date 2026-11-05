(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };
    const paint = function (row, open) {
        const toggle = row.querySelector('[data-resource-accordion-toggle]');
        const panel = row.querySelector('[data-resource-accordion-panel]');
        const icon = row.querySelector('[data-resource-accordion-icon]');
        const chevron = row.querySelector('[data-resource-accordion-chevron]');
        if (toggle) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (panel) {
            panel.classList.toggle('grid-rows-[1fr]', open);
            panel.classList.toggle('grid-rows-[0fr]', !open);
        }
        if (icon) {
            icon.className = icon.getAttribute(open ? 'data-class-on' : 'data-class-off') || '';
        }
        if (chevron) {
            chevron.className = chevron.getAttribute(open ? 'data-class-on' : 'data-class-off') || '';
        }
    };
    ready(function () {
        document.querySelectorAll('[data-resource-accordion]').forEach(function (root) {
            root.querySelectorAll('[data-resource-accordion-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const item = button.closest('[data-resource-accordion-item]');
                    const open = button.getAttribute('aria-expanded') === 'true';
                    root.querySelectorAll('[data-resource-accordion-item]').forEach(function (row) {
                        paint(row, false);
                    });
                    if (!open && item) {
                        paint(item, true);
                    }
                });
            });
        });
    });
}());
