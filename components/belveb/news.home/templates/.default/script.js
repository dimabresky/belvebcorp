(function () {
    const ready = function (run) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', run);
        } else {
            run();
        }
    };

    ready(function () {
        const root = document.querySelector('.belveb-home-news:not([data-home-news-guest])');
        if (!root) {
            return;
        }

        const chips = root.querySelectorAll('[data-home-news-section]');
        const panels = root.querySelectorAll('[data-home-news-panel]');
        root.addEventListener('click', function (event) {
            const chip = event.target.closest('[data-home-news-section]');
            if (!chip || !root.contains(chip)) {
                return;
            }
            const code = chip.getAttribute('data-home-news-section') || '';
            chips.forEach(function (item) {
                const active = item === chip;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            panels.forEach(function (panel) {
                const match = (panel.getAttribute('data-home-news-panel') || '') === code;
                panel.hidden = !match;
                panel.classList.toggle('is-hidden', !match);
            });
        });
    });
}());
