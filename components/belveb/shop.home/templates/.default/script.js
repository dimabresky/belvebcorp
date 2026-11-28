(function () {
    function boot() {
        var root = document.querySelector('.belveb-home-shop');
        if (!root) {
            return;
        }
        root.addEventListener('click', function (event) {
            var chip = event.target.closest('[data-home-shop-section]');
            if (!chip || !root.contains(chip)) {
                return;
            }
            var code = chip.getAttribute('data-home-shop-section') || '';
            root.querySelectorAll('[data-home-shop-section]').forEach(function (item) {
                var active = item === chip;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            root.querySelectorAll('[data-home-shop-panel]').forEach(function (panel) {
                var match = (panel.getAttribute('data-home-shop-panel') || '') === code;
                panel.hidden = !match;
                panel.classList.toggle('is-hidden', !match);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
}());
