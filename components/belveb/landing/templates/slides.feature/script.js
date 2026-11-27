(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const measure = function (slide) {
        const style = getComputedStyle(slide);
        return slide.offsetHeight + parseFloat(style.marginTop) + parseFloat(style.marginBottom);
    };

    ready(function () {
        document.querySelectorAll('[data-resource-slides]').forEach(function (root) {
            const slides = root.querySelectorAll('[data-resource-slide]');
            const frame = root.querySelector('[data-resource-slides-frame]');
            const prev = root.querySelector('[data-resource-slide-prev]');
            const next = root.querySelector('[data-resource-slide-next]');
            let current = 0;
            let busy = false;

            const buttons = function () {
                if (prev) {
                    prev.disabled = current === 0;
                }
                if (next) {
                    next.disabled = current === slides.length - 1;
                }
            };

            const show = function (index) {
                slides.forEach(function (slide, slideIndex) {
                    slide.classList.toggle('is-hidden', slideIndex !== index);
                    slide.classList.remove('is-moving', 'is-leaving', 'is-animating');
                    slide.style.transform = '';
                });
                current = index;
                buttons();
            };

            const go = function (index) {
                if (busy || index === current || index < 0 || index >= slides.length) {
                    return;
                }
                if (reduceMotion || !frame) {
                    show(index);
                    return;
                }
                const from = slides[current];
                const to = slides[index];
                const direction = index > current ? 1 : -1;
                busy = true;
                const fromHeight = measure(from);
                const toHeight = measure(to);
                frame.style.transition = 'none';
                frame.style.height = fromHeight + 'px';
                frame.offsetHeight;
                from.classList.add('is-moving', 'is-leaving');
                to.classList.remove('is-hidden');
                to.classList.add('is-moving');
                from.style.transition = 'none';
                to.style.transition = 'none';
                from.style.transform = 'translateX(0)';
                to.style.transform = 'translateX(' + (direction * 100) + '%)';
                frame.offsetHeight;
                frame.style.transition = '';
                from.style.transition = '';
                to.style.transition = '';
                frame.classList.add('is-animating');
                from.classList.add('is-animating');
                to.classList.add('is-animating');
                frame.style.height = toHeight + 'px';
                from.style.transform = 'translateX(' + (direction * -100) + '%)';
                to.style.transform = 'translateX(0)';

                let done = false;
                const finish = function (event) {
                    if (done) {
                        return;
                    }
                    if (event && (event.target !== to || event.propertyName !== 'transform')) {
                        return;
                    }
                    done = true;
                    to.removeEventListener('transitionend', finish);
                    window.clearTimeout(timer);
                    frame.classList.remove('is-animating');
                    frame.style.height = '';
                    frame.style.transition = '';
                    show(index);
                    busy = false;
                };
                to.addEventListener('transitionend', finish);
                const timer = window.setTimeout(finish, 700);
            };

            if (prev) {
                prev.addEventListener('click', function () {
                    go(current - 1);
                });
            }
            if (next) {
                next.addEventListener('click', function () {
                    go(current + 1);
                });
            }
            show(0);
        });
    });
}());
