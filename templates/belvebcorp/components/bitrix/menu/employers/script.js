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

            if (!bar) {
                return;
            }
            var desktop = window.matchMedia('(min-width: 64rem)');
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
            var direction = 0;
            var frame = 0;
            var lastTime = 0;
            var speed = 180;
            var stop = function () {
                direction = 0;
                lastTime = 0;
                if (frame) {
                    window.cancelAnimationFrame(frame);
                    frame = 0;
                }
            };
            var tick = function (now) {
                if (!direction || !desktop.matches || reduce.matches) {
                    stop();
                    return;
                }
                if (!lastTime) {
                    lastTime = now;
                }
                var step = Math.min((now - lastTime) / 1000, 0.05);
                lastTime = now;
                var max = row.scrollWidth - row.clientWidth;
                var nextLeft = row.scrollLeft + direction * speed * step;
                if (nextLeft < 0) {
                    nextLeft = 0;
                }
                if (nextLeft > max) {
                    nextLeft = max;
                }
                row.scrollLeft = nextLeft;
                if ((direction < 0 && nextLeft <= 0) || (direction > 0 && nextLeft >= max)) {
                    stop();
                    return;
                }
                frame = window.requestAnimationFrame(tick);
            };
            var zoneDirection = function (event) {
                if (!desktop.matches || reduce.matches) {
                    return 0;
                }
                var rect = bar.getBoundingClientRect();
                var zone = parseFloat(window.getComputedStyle(bar, '::before').width) || 36;
                var x = event.clientX - rect.left;
                if (x <= zone && row.scrollLeft > 2) {
                    return -1;
                }
                if (rect.width - x <= zone && row.scrollWidth - row.clientWidth - row.scrollLeft > 2) {
                    return 1;
                }
                return 0;
            };
            bar.addEventListener('mousemove', function (event) {
                var next = zoneDirection(event);
                if (next === direction) {
                    return;
                }
                direction = next;
                if (!direction) {
                    stop();
                    return;
                }
                if (!frame) {
                    lastTime = 0;
                    frame = window.requestAnimationFrame(tick);
                }
            });
            bar.addEventListener('mouseleave', stop);
        });
    });
})();
