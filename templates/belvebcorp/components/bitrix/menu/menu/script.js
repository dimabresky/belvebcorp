(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('.site-menu-nav .site-nav-item').forEach(function (item) {
            const link = item.querySelector(':scope > .site-nav-link');
            const drop = item.querySelector(':scope > .site-nav-drop');
            if (!link || !drop) {
                return;
            }
            link.addEventListener('click', function (event) {
                if (item.classList.contains('is-open')) {
                    return;
                }
                event.preventDefault();
                item.classList.add('is-open');
                link.setAttribute('aria-expanded', 'true');
            });
        });
    });
})();
