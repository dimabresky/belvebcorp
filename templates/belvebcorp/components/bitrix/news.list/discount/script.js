(function () {
    function boot() {
        var board = document.querySelector('[data-discount-board]');
        if (!board) {
            return;
        }

        var request = null;

        function closeMenus() {
            board.querySelectorAll('[data-discount-menu].is-open').forEach(function (menu) {
                menu.classList.remove('is-open');
                var toggle = menu.querySelector('.belveb-discount__toggle');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        function optionBy(kind, value) {
            var nodes = board.querySelectorAll('[data-discount-' + kind + ']');
            for (var index = 0; index < nodes.length; index++) {
                if ((nodes[index].getAttribute('data-discount-' + kind) || '') === value) {
                    return nodes[index];
                }
            }

            return null;
        }

        function syncLabels(sort, section) {
            board.setAttribute('data-discount-sort', sort === 'old' ? 'old' : 'new');
            board.setAttribute('data-discount-section', section);
            [
                ['sort', sort === 'old' ? 'old' : 'new'],
                ['section', section]
            ].forEach(function (pair) {
                var option = optionBy(pair[0], pair[1]);
                var menu = option && option.closest('[data-discount-menu]');
                var current = menu && menu.querySelector('[data-discount-current]');
                if (current && option) {
                    current.textContent = option.textContent;
                }
            });
        }

        function sectionFromPath(pathname) {
            var match = String(pathname || '').match(/^\/discount\/(?:([a-z0-9-]{1,100})\/)?$/);

            return match && match[1] ? match[1] : '';
        }

        function load(push) {
            var sort = board.getAttribute('data-discount-sort') === 'old' ? 'old' : 'new';
            var section = board.getAttribute('data-discount-section') || '';
            if (!/^[a-z0-9-]{0,100}$/.test(section)) {
                section = '';
                board.setAttribute('data-discount-section', '');
            }
            var path = '/discount/' + (section === '' ? '' : section + '/');
            var url = path + '?sort=' + encodeURIComponent(sort);
            var grid = board.querySelector('[data-discount-grid]');
            if (request) {
                request.abort();
            }
            var controller = new AbortController();
            request = controller;
            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: controller.signal
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('discount');
                }
                return response.text();
            }).then(function (html) {
                if (request !== controller) {
                    return;
                }
                var parsed = new DOMParser().parseFromString(html, 'text/html');
                var next = parsed.querySelector('[data-discount-grid]');
                if (!grid || !next || !grid.parentNode) {
                    throw new Error('discount');
                }
                grid.replaceWith(next);
                if (push) {
                    history.pushState({ sort: sort, section: section }, '', url);
                }
            }).catch(function (error) {
                if ((error && error.name === 'AbortError') || request !== controller) {
                    return;
                }
                window.location.assign(url);
            });
        }

        board.addEventListener('click', function (event) {
            var toggle = event.target.closest('.belveb-discount__toggle');
            if (toggle && board.contains(toggle)) {
                var menu = toggle.closest('[data-discount-menu]');
                var open = menu.classList.contains('is-open');
                closeMenus();
                if (!open) {
                    menu.classList.add('is-open');
                    toggle.setAttribute('aria-expanded', 'true');
                }
                return;
            }
            var option = event.target.closest('.belveb-discount__option');
            if (!option || !board.contains(option)) {
                return;
            }
            var sort = option.getAttribute('data-discount-sort');
            var section = option.getAttribute('data-discount-section');
            if (sort !== null) {
                board.setAttribute('data-discount-sort', sort === 'old' ? 'old' : 'new');
            }
            if (section !== null) {
                board.setAttribute('data-discount-section', section);
            }
            var current = option.closest('[data-discount-menu]').querySelector('[data-discount-current]');
            if (current) {
                current.textContent = option.textContent;
            }
            closeMenus();
            load(true);
        });

        document.addEventListener('click', function (event) {
            if (!board.contains(event.target)) {
                closeMenus();
            }
        });

        window.addEventListener('popstate', function () {
            if (!document.body.contains(board)) {
                return;
            }
            closeMenus();
            var params = new URLSearchParams(window.location.search);
            syncLabels(params.get('sort') === 'old' ? 'old' : 'new', sectionFromPath(window.location.pathname));
            load(false);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
