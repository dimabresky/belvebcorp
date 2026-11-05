(function () {
    var onReady = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    onReady(function () {
        document.querySelectorAll('[data-resource-tabs]').forEach(function (root) {
            var buttons = root.querySelectorAll('[data-resource-tab]');
            var panels = root.querySelectorAll('[data-resource-panel]');
            var show = function (index) {
                buttons.forEach(function (button) {
                    var on = button.getAttribute('data-resource-tab') === index;
                    button.setAttribute('aria-selected', on ? 'true' : 'false');
                    button.className = on ? button.getAttribute('data-class-on') : button.getAttribute('data-class-off');
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.getAttribute('data-resource-panel') !== index);
                });
            };
            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    show(button.getAttribute('data-resource-tab'));
                });
            });
            root.belvebShowTab = show;
            var bar = root.querySelector('[data-belveb-tabs-bar]');
            var scroller = root.querySelector('[data-belveb-tabs-scroller]');
            var updateFades = function () {
                if (!bar || !scroller) {
                    return;
                }
                var max = scroller.scrollWidth - scroller.clientWidth;
                bar.classList.toggle('is-scroll-left', scroller.scrollLeft > 2);
                bar.classList.toggle('is-scroll-right', max - scroller.scrollLeft > 2);
            };
            if (scroller) {
                scroller.addEventListener('scroll', updateFades, { passive: true });
                window.addEventListener('resize', updateFades);
                if (typeof ResizeObserver === 'function') {
                    new ResizeObserver(updateFades).observe(scroller);
                }
                updateFades();
            }
            root.querySelectorAll('a[href^="#resource-tab-"]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    var match = (link.getAttribute('href') || '').match(/^#resource-tab-(\d+)$/);
                    if (!match || !root.querySelector('[data-resource-tab="' + match[1] + '"]')) {
                        return;
                    }
                    event.preventDefault();
                    show(match[1]);
                    root.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            });
        });

        const reveal = function (target) {
            const panel = target.closest('[data-resource-panel]');
            if (!panel) {
                return;
            }
            const root = panel.closest('[data-resource-tabs]');
            if (root && typeof root.belvebShowTab === 'function') {
                root.belvebShowTab(panel.getAttribute('data-resource-panel'));
            }
        };
        const goTo = function (target) {
            reveal(target);
            window.requestAnimationFrame(function () {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        };
        document.addEventListener('click', function (event) {
            const link = event.target.closest('a[href^="#"]');
            if (!link) {
                return;
            }
            const href = link.getAttribute('href') || '';
            if (!/^#[A-Za-z][\w:-]*$/.test(href) || /^#resource-tab-\d+$/.test(href)) {
                return;
            }
            const target = document.getElementById(href.slice(1));
            if (!target) {
                return;
            }
            event.preventDefault();
            if (window.history && window.history.pushState) {
                window.history.pushState(null, '', href);
            }
            goTo(target);
        });
        if (/^#[A-Za-z][\w:-]*$/.test(window.location.hash) && !/^#resource-tab-\d+$/.test(window.location.hash)) {
            const initial = document.getElementById(window.location.hash.slice(1));
            if (initial) {
                goTo(initial);
            }
        }
    });
}());
