(function () {
    if (window.belvebCharityTabs) {
        return;
    }
    window.belvebCharityTabs = true;

    var request = null;

    function board() {
        return document.querySelector('[data-charity-board]');
    }

    function statusOf(button) {
        var value = button.getAttribute('data-charity-status') || button.value || '';

        return value === 'closed' ? 'closed' : (value === 'active' ? 'active' : '');
    }

    function place(root, animate) {
        var bar = root.querySelector('.belveb-charity__filters');
        var thumb = bar && bar.querySelector('.belveb-charity__filters-thumb');
        var active = bar && bar.querySelector('.belveb-charity__filter.is-active');
        if (!bar || !thumb || !active) {
            return;
        }
        if (!animate) {
            thumb.style.transition = 'none';
        }
        thumb.style.top = active.offsetTop + 'px';
        thumb.style.height = active.offsetHeight + 'px';
        thumb.style.width = active.offsetWidth + 'px';
        thumb.style.transform = 'translateX(' + active.offsetLeft + 'px)';
        if (!animate) {
            thumb.offsetWidth;
            thumb.style.transition = '';
        }
        bar.classList.add('is-ready');
    }

    function mark(root, status) {
        var buttons = root.querySelectorAll('.belveb-charity__filter');
        Array.prototype.forEach.call(buttons, function (button) {
            var on = statusOf(button) === status;
            button.classList.toggle('is-active', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        place(root, true);
    }

    function apply(root, html, status) {
        var parsed = new DOMParser().parseFromString(html, 'text/html');
        var next = parsed.querySelector('[data-charity-board]');
        var nextList = next && next.querySelector('.belveb-charity');
        var list = root.querySelector('.belveb-charity');
        if (!next || !nextList || !list) {
            return false;
        }
        list.replaceWith(nextList);
        var nextButtons = next.querySelectorAll('.belveb-charity__filter');
        var buttons = root.querySelectorAll('.belveb-charity__filter');
        Array.prototype.forEach.call(nextButtons, function (button, index) {
            var count = button.querySelector('.belveb-charity__count');
            var local = buttons[index] && buttons[index].querySelector('.belveb-charity__count');
            if (count && local) {
                local.textContent = count.textContent;
            }
        });
        root.setAttribute('data-charity-status', status);
        var thumb = root.querySelector('.belveb-charity__filters-thumb');
        var active = root.querySelector('.belveb-charity__filter.is-active');
        if (thumb && active) {
            var nextWidth = active.offsetWidth + 'px';
            var nextTransform = 'translateX(' + active.offsetLeft + 'px)';
            if (thumb.style.width !== nextWidth || thumb.style.transform !== nextTransform) {
                place(root, true);
            }
        }

        return true;
    }

    function load(status, push) {
        var root = board();
        if (!root) {
            return;
        }
        status = status === 'closed' ? 'closed' : 'active';
        if ((root.getAttribute('data-charity-status') || 'active') !== status) {
            mark(root, status);
        }
        var url = window.location.pathname + '?status=' + encodeURIComponent(status);
        if (request) {
            request.abort();
        }
        var controller = new AbortController();
        request = controller;
        root.setAttribute('aria-busy', 'true');
        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: controller.signal
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('charity');
            }
            return response.text();
        }).then(function (html) {
            if (request !== controller) {
                return;
            }
            if (!apply(root, html, status)) {
                throw new Error('charity');
            }
            if (push) {
                history.pushState({ charityStatus: status }, '', url);
            }
        }).catch(function (error) {
            if ((error && error.name === 'AbortError') || request !== controller) {
                return;
            }
            if (push) {
                window.location.assign(url);
                return;
            }
            window.location.reload();
        }).finally(function () {
            if (request === controller) {
                root.removeAttribute('aria-busy');
                request = null;
            }
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.closest || !form.closest('[data-charity-board]')) {
            return;
        }
        event.preventDefault();
        var selected = form.querySelector('button[name="status"]:focus') || form.querySelector('button[type="submit"][name="status"]');
        var status = selected ? statusOf(selected) : '';
        if (status === '') {
            return;
        }
        var root = board();
        if (root) {
            root.setAttribute('data-charity-status', status);
        }
        load(status, true);
    }, true);

    document.addEventListener('click', function (event) {
        var button = event.target && event.target.closest
            ? event.target.closest('[data-charity-board] button')
            : null;
        if (!button) {
            return;
        }
        var status = statusOf(button);
        if (status === '') {
            return;
        }
        var root = board();
        if (!root || status === (root.getAttribute('data-charity-status') || 'active')) {
            event.preventDefault();
            return;
        }
        event.preventDefault();
        load(status, true);
    }, true);

    function boot() {
        var root = board();
        if (root) {
            place(root, false);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    window.addEventListener('resize', function () {
        var root = board();
        if (root) {
            place(root, false);
        }
    });

    window.addEventListener('popstate', function () {
        var value = '';
        try {
            value = new URL(window.location.href).searchParams.get('status') || '';
        } catch (error) {
            value = '';
        }
        load(value === 'closed' ? 'closed' : 'active', false);
    });
}());
