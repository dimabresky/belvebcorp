(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('.site-nav').forEach(function (nav) {
            var track = nav.querySelector('.site-nav-track');
            var more = nav.querySelector('.site-nav-more');
            var button = more && more.querySelector('.site-nav-more__button');
            var drop = more && more.querySelector('.site-nav-more__drop');
            if (!track || !more || !button || !drop) {
                return;
            }
            var items = Array.prototype.slice.call(track.children);
            var desktop = window.matchMedia('(width >= 64rem)');

            var close = function () {
                more.classList.remove('is-open');
                button.setAttribute('aria-expanded', 'false');
            };

            var open = function () {
                if (more.hidden) {
                    return;
                }
                more.classList.add('is-open');
                button.setAttribute('aria-expanded', 'true');
            };

            var fill = function () {
                drop.replaceChildren();
                items.forEach(function (item) {
                    if (!item.hidden) {
                        return;
                    }
                    var link = item.querySelector(':scope > .site-nav-link');
                    if (!link) {
                        return;
                    }
                    var copy = document.createElement('a');
                    copy.href = link.getAttribute('href') || '#';
                    copy.textContent = link.textContent.replace(/\s+/g, ' ').trim();
                    if (item.classList.contains('is-selected')) {
                        copy.className = 'is-selected';
                    }
                    drop.appendChild(copy);
                    item.querySelectorAll(':scope > .site-nav-drop a').forEach(function (child) {
                        var sub = document.createElement('a');
                        sub.href = child.getAttribute('href') || '#';
                        sub.className = 'is-child' + (child.classList.contains('is-selected') ? ' is-selected' : '');
                        sub.textContent = child.textContent.replace(/\s+/g, ' ').trim();
                        drop.appendChild(sub);
                    });
                });
            };

            var widths = null;

            var readWidths = function () {
                items.forEach(function (item) {
                    item.hidden = false;
                });
                more.hidden = true;
                widths = items.map(function (item) {
                    return item.getBoundingClientRect().width;
                });
            };

            var fit = function () {
                if (!desktop.matches) {
                    items.forEach(function (item) {
                        item.hidden = false;
                    });
                    more.hidden = true;
                    close();
                    widths = null;
                    return;
                }
                if (!widths) {
                    readWidths();
                }
                more.hidden = false;
                var styles = window.getComputedStyle(track);
                var gap = parseFloat(styles.columnGap || styles.gap) || 0;
                var available = track.clientWidth;
                var used = 0;
                var hideFrom = items.length;
                widths.forEach(function (width, index) {
                    if (hideFrom < items.length) {
                        return;
                    }
                    var next = used + (index > 0 ? gap : 0) + width;
                    if (next > available + 1) {
                        hideFrom = index;
                        return;
                    }
                    used = next;
                });
                if (hideFrom === items.length) {
                    items.forEach(function (item) {
                        item.hidden = false;
                    });
                    more.hidden = true;
                    close();
                    return;
                }
                items.forEach(function (item, index) {
                    item.hidden = index >= hideFrom;
                });
                fill();
            };

            button.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                if (more.classList.contains('is-open')) {
                    close();
                    return;
                }
                open();
            });
            more.addEventListener('mouseenter', open);
            more.addEventListener('mouseleave', close);
            document.addEventListener('click', function (event) {
                if (!more.contains(event.target)) {
                    close();
                }
            });
            var schedule = function () {
                widths = null;
                fit();
            };
            desktop.addEventListener('change', schedule);
            window.addEventListener('resize', schedule);
            if (typeof ResizeObserver === 'function') {
                var observer = new ResizeObserver(schedule);
                var header = document.querySelector('.site-header');
                var tools = document.querySelector('.header-tools');
                if (header) {
                    observer.observe(header);
                }
                if (tools) {
                    observer.observe(tools);
                }
            }
            fit();
        });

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
