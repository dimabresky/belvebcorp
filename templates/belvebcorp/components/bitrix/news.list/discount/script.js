(function () {
    function boot() {
    var board = document.querySelector('[data-discount-board]');
    if (!board) {
        return;
    }

    function closeMenus() {
        board.querySelectorAll('[data-discount-menu].is-open').forEach(function (menu) {
            menu.classList.remove('is-open');
            var toggle = menu.querySelector('.belveb-discount__toggle');
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
            }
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
        load();
    });

    document.addEventListener('click', function (event) {
        if (!board.contains(event.target)) {
            closeMenus();
        }
    });

    function load() {
        var sort = board.getAttribute('data-discount-sort') === 'old' ? 'old' : 'new';
        var section = board.getAttribute('data-discount-section') || '';
        if (!/^[a-z0-9-]{0,100}$/.test(section)) {
            section = '';
        }
        var path = '/discount/' + (section === '' ? '' : section + '/');
        var query = 'sort=' + encodeURIComponent(sort);
        var grid = board.querySelector('[data-discount-grid]');
        fetch(path + '?' + query, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('discount');
            }
            return response.text();
        }).then(function (html) {
            var parsed = new DOMParser().parseFromString(html, 'text/html');
            var next = parsed.querySelector('[data-discount-grid]');
            if (!grid || !next) {
                throw new Error('discount');
            }
            grid.replaceWith(next);
            history.pushState({ sort: sort, section: section }, '', path + '?' + query);
        }).catch(function () {
            window.location.assign(path + '?' + query);
        });
    }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
