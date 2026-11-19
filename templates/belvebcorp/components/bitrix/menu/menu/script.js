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
            link.addEventListener('click', function () {
                const open = item.classList.toggle('is-open');
                link.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });
    });
})();
