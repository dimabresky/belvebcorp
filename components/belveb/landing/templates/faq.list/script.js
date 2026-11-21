(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    const paint = function (item, open) {
        const button = item.querySelector('[data-belveb-faq-toggle]');
        const panel = item.querySelector('[data-belveb-faq-panel]');
        const plus = item.querySelector('[data-belveb-faq-plus]');
        const minus = item.querySelector('[data-belveb-faq-minus]');
        if (button) {
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            const root = item.closest('[data-belveb-faq]');
            const label = root ? root.getAttribute(open ? 'data-belveb-faq-close' : 'data-belveb-faq-open') : '';
            if (label) {
                button.setAttribute('aria-label', label);
            }
        }
        if (panel) {
            panel.classList.toggle('grid-rows-[1fr]', open);
            panel.classList.toggle('grid-rows-[0fr]', !open);
        }
        if (plus) {
            plus.classList.toggle('hidden', open);
        }
        if (minus) {
            minus.classList.toggle('hidden', !open);
        }
    };

    ready(function () {
        document.querySelectorAll('[data-belveb-faq]').forEach(function (root) {
            if (root.getAttribute('data-belveb-faq-ready') === 'Y') {
                return;
            }
            root.setAttribute('data-belveb-faq-ready', 'Y');
            root.querySelectorAll('[data-belveb-faq-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const item = button.closest('[data-belveb-faq-item]');
                    if (!item) {
                        return;
                    }
                    paint(item, button.getAttribute('aria-expanded') !== 'true');
                });
            });
        });
    });
}());
