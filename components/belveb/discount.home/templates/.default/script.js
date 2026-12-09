(function () {
    function boot() {
        var root = document.querySelector('.belveb-home-discount');
        if (!root || root.getAttribute('data-home-discount-guest') === 'Y') {
            return;
        }
        root.addEventListener('click', function (event) {
            var chip = event.target.closest('[data-home-discount-section]');
            if (!chip || !root.contains(chip)) {
                return;
            }
            var code = chip.getAttribute('data-home-discount-section') || '';
            root.querySelectorAll('[data-home-discount-section]').forEach(function (item) {
                var active = item === chip;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            root.querySelectorAll('[data-home-discount-panel]').forEach(function (panel) {
                var match = (panel.getAttribute('data-home-discount-panel') || '') === code;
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
