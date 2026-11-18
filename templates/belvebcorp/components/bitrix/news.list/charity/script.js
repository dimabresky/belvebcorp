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

    function apply(root, html, status) {
        var parsed = new DOMParser().parseFromString(html, 'text/html');
        var next = parsed.querySelector('[data-charity-board]');
        if (!next) {
            return false;
        }
        root.innerHTML = next.innerHTML;
        root.setAttribute('data-charity-status', status);

        return true;
    }

    function load(status, push) {
        var root = board();
        if (!root) {
            return;
        }
        status = status === 'closed' ? 'closed' : 'active';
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
