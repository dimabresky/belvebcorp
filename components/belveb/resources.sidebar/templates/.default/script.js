(function () {
    var onReady = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    var hexColor = function (value) {
        return /^#[0-9A-Fa-f]{6}$/.test(value) ? value : '';
    };

    var safeIcon = function (value) {
        if (typeof value !== 'string' || value.indexOf('..') !== -1) {
            return '';
        }
        return /^\/upload\/(?:[A-Za-z0-9_-]+\/)+[^/\\]+\.(?:svg|png|jpe?g|gif|webp)$/iu.test(value) ? value : '';
    };

    var safeHref = function (value) {
        if (typeof value !== 'string' || value.indexOf('..') !== -1) {
            return '';
        }
        if (value === '#') {
            return '#';
        }
        if (value.indexOf('/resources/') === 0 && value.indexOf('//') !== 0) {
            return value;
        }
        if (/^https?:\/\//i.test(value)) {
            return value;
        }
        return '';
    };

    onReady(function () {
        var root = document.querySelector('[data-fav-resources]');
        if (!root || root.getAttribute('data-fav-bound') === 'Y') {
            return;
        }
        root.setAttribute('data-fav-bound', 'Y');

        var modal = root.querySelector('[data-fav-modal]');
        var list = root.querySelector('[data-fav-list]');
        var empty = root.querySelector('[data-fav-empty]');
        var openButton = root.querySelector('[data-fav-open]');
        var lastFocus = null;

        var syncEmpty = function () {
            if (!empty || !list) {
                return;
            }
            empty.hidden = list.children.length > 0;
        };

        document.addEventListener('belveb-resource-favorite', function (event) {
            var detail = event.detail || {};
            var id = String(detail.id || '');
            if (!/^[1-9][0-9]{0,9}$/.test(id) || !list) {
                return;
            }
            var existing = list.querySelector('[data-element-id="' + id + '"]');
            if (detail.active !== true) {
                if (existing) {
                    existing.remove();
                }
                syncEmpty();
                return;
            }
            if (existing) {
                return;
            }
            var href = safeHref(detail.href);
            if (href === '') {
                return;
            }
            var item = document.createElement('li');
            item.setAttribute('data-element-id', id);
            var link = document.createElement('a');
            link.className = 'belveb-fav-resources__item';
            link.href = href;
            if (/^https?:\/\//i.test(href)) {
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
            }
            var icon = safeIcon(detail.icon);
            var badge;
            if (icon !== '') {
                badge = document.createElement('span');
                badge.className = 'belveb-fav-resources__icon-box';
                var iconBackground = hexColor(detail.bg);
                if (iconBackground !== '') {
                    badge.style.backgroundColor = iconBackground;
                }
                var image = document.createElement('img');
                image.className = 'belveb-fav-resources__icon';
                image.src = icon;
                image.width = 30;
                image.height = 30;
                image.alt = '';
                badge.appendChild(image);
            } else {
                badge = document.createElement('span');
                badge.className = 'belveb-fav-resources__badge';
                var background = hexColor(detail.bg);
                var color = hexColor(detail.color);
                if (background !== '') {
                    badge.style.backgroundColor = background;
                }
                if (color !== '') {
                    badge.style.color = color;
                }
                badge.textContent = String(detail.short || '').slice(0, 8);
            }
            var name = document.createElement('span');
            name.className = 'belveb-fav-resources__name';
            name.textContent = String(detail.name || '');
            name.title = name.textContent;
            link.appendChild(badge);
            link.appendChild(name);
            item.appendChild(link);
            list.insertBefore(item, list.firstChild);
            syncEmpty();
        });

        if (!modal || !openButton) {
            return;
        }

        var motion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        var finish = function () {
            modal.hidden = true;
            modal.classList.remove('is-open');
            document.body.classList.remove('belveb-fav-resources-open');
            if (modal.parentNode !== root) {
                root.appendChild(modal);
            }
            if (lastFocus && typeof lastFocus.focus === 'function') {
                lastFocus.focus();
            }
        };

        var modalEnd = null;
        var dropModalEnd = function () {
            if (!modalEnd) {
                return;
            }
            modal.removeEventListener('transitionend', modalEnd);
            modalEnd = null;
        };

        var close = function () {
            if (modal.hidden || !modal.classList.contains('is-open')) {
                return;
            }
            dropModalEnd();
            modal.classList.remove('is-open');
            if (motion) {
                finish();
                return;
            }
            modalEnd = function (event) {
                if (event.target !== modal || event.propertyName !== 'opacity') {
                    return;
                }
                dropModalEnd();
                if (modal.classList.contains('is-open')) {
                    return;
                }
                finish();
            };
            modal.addEventListener('transitionend', modalEnd);
        };

        var open = function () {
            dropModalEnd();
            lastFocus = document.activeElement;
            document.body.appendChild(modal);
            modal.hidden = false;
            document.body.classList.add('belveb-fav-resources-open');
            if (motion) {
                modal.classList.add('is-open');
            } else {
                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(function () {
                        modal.classList.add('is-open');
                    });
                });
            }
            var closeButton = modal.querySelector('[data-fav-close-icon]');
            if (closeButton) {
                closeButton.focus();
            }
        };

        openButton.addEventListener('click', open);
        modal.querySelectorAll('[data-fav-close]').forEach(function (button) {
            button.addEventListener('click', close);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape' || modal.hidden) {
                return;
            }
            var popup = modal.querySelector('[data-resource-popup]');
            if (popup && !popup.classList.contains('hidden')) {
                return;
            }
            close();
        }, true);
    });
})();
