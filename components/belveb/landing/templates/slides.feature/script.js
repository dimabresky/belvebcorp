(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('[data-resource-slides]').forEach(function (root) {
            const slides = root.querySelectorAll('[data-resource-slide]');
            const prev = root.querySelector('[data-resource-slide-prev]');
            const next = root.querySelector('[data-resource-slide-next]');
            let current = 0;
            const paint = function () {
                slides.forEach(function (slide, index) {
                    slide.classList.toggle('is-hidden', index !== current);
                });
                if (!prev || !next) {
                    return;
                }
                prev.disabled = current === 0;
                next.disabled = current === slides.length - 1;
            };
            if (prev) {
                prev.addEventListener('click', function () {
                    if (current > 0) {
                        current -= 1;
                        paint();
                    }
                });
            }
            if (next) {
                next.addEventListener('click', function () {
                    if (current < slides.length - 1) {
                        current += 1;
                        paint();
                    }
                });
            }
            paint();
        });
    });
}());
