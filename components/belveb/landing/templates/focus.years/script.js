(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('[data-belveb-focus]').forEach(function (root) {
            const years = Array.from(root.querySelectorAll('[data-belveb-focus-year]'));
            const panels = Array.from(root.querySelectorAll('[data-belveb-focus-panel]'));
            if (years.length === 0) {
                return;
            }
            const show = function (current) {
                years.forEach(function (year, index) {
                    const active = index === current;
                    year.classList.toggle('is-active', active);
                    year.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                panels.forEach(function (panel, index) {
                    panel.classList.toggle('is-hidden', index !== current);
                });
            };
            // Вкладки переключаются стрелками, Home и End.
            const move = function (event, next) {
                show(next);
                years[next].focus();
                event.preventDefault();
            };
            years.forEach(function (year, index) {
                year.addEventListener('click', function () {
                    show(index);
                });
                year.addEventListener('keydown', function (event) {
                    if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                        move(event, (index + 1) % years.length);
                    } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                        move(event, (index - 1 + years.length) % years.length);
                    } else if (event.key === 'Home') {
                        move(event, 0);
                    } else if (event.key === 'End') {
                        move(event, years.length - 1);
                    }
                });
            });
        });
    });
}());
