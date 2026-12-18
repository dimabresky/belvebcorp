(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('[data-belveb-directions]').forEach(function (root) {
            if (root.hasAttribute('data-belveb-directions-plain')) {
                return;
            }
            const items = Array.from(root.querySelectorAll('[data-belveb-directions-item]'));
            const slides = Array.from(root.querySelectorAll('[data-belveb-directions-slide]'));
            const actions = Array.from(root.querySelectorAll('[data-belveb-directions-action]'));
            if (items.length === 0) {
                return;
            }
            let current = 0;
            const paint = function () {
                items.forEach(function (item, index) {
                    const active = index === current;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                slides.forEach(function (slide, index) {
                    slide.classList.toggle('is-hidden', index !== current);
                    const counter = slide.querySelector('[data-belveb-directions-current]');
                    if (counter) {
                        counter.textContent = String(current + 1);
                    }
                });
                actions.forEach(function (action, index) {
                    action.classList.toggle('is-hidden', index !== current);
                });
            };
            const step = function (shift) {
                current = (current + shift + items.length) % items.length;
                paint();
            };
            // Вкладки переключаются стрелками, Home и End.
            const move = function (event, next) {
                current = next;
                paint();
                items[current].focus();
                event.preventDefault();
            };
            items.forEach(function (item, index) {
                item.addEventListener('click', function () {
                    current = index;
                    paint();
                });
                item.addEventListener('keydown', function (event) {
                    if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                        move(event, (index + 1) % items.length);
                    } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                        move(event, (index - 1 + items.length) % items.length);
                    } else if (event.key === 'Home') {
                        move(event, 0);
                    } else if (event.key === 'End') {
                        move(event, items.length - 1);
                    }
                });
            });
            root.querySelectorAll('[data-belveb-directions-prev]').forEach(function (button) {
                button.addEventListener('click', function () {
                    step(-1);
                });
            });
            root.querySelectorAll('[data-belveb-directions-next]').forEach(function (button) {
                button.addEventListener('click', function () {
                    step(1);
                });
            });
            paint();
        });
    });
}());
