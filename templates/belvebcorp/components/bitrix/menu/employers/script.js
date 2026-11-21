(function () {
    var onReady = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    onReady(function () {
        document.querySelectorAll('[data-employers-menu]').forEach(function (row) {
            var bar = row.parentElement;
            var update = function () {
                if (!bar) {
                    return;
                }
                var max = row.scrollWidth - row.clientWidth;
                bar.classList.toggle('is-fade-left', row.scrollLeft > 2);
                bar.classList.toggle('is-fade-right', max - row.scrollLeft > 2);
            };
            row.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update);
            if (typeof ResizeObserver === 'function') {
                new ResizeObserver(update).observe(row);
            }
            var current = row.querySelector('[aria-current="page"]');
            var place = function () {
                if (current && typeof current.scrollIntoView === 'function') {
                    current.scrollIntoView({ inline: 'nearest', block: 'nearest' });
                }
                update();
            };
            var ready = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
            ready.then(function () {
                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(place);
                });
            });
        });
    });
})();
