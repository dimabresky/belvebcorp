(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    const bindMenu = function (panel) {
        panel.querySelectorAll('[data-menu-meal]').forEach(function (button) {
            button.addEventListener('click', function () {
                const name = button.getAttribute('data-menu-meal');
                panel.querySelectorAll('[data-menu-meal]').forEach(function (item) {
                    item.classList.toggle('is-active', item === button);
                });
                panel.querySelectorAll('[data-menu-board]').forEach(function (board) {
                    board.classList.toggle('is-active', board.getAttribute('data-menu-board') === name);
                });
            });
        });
        panel.querySelectorAll('[data-menu-board]').forEach(function (board) {
            board.querySelectorAll('[data-menu-chip]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    const name = chip.getAttribute('data-menu-chip');
                    board.querySelectorAll('[data-menu-chip]').forEach(function (item) {
                        item.classList.toggle('is-active', item === chip);
                    });
                    board.querySelectorAll('[data-menu-group]').forEach(function (group) {
                        group.hidden = name !== '' && group.getAttribute('data-menu-group') !== name;
                    });
                });
            });
        });
    };

    ready(function () {
        document.querySelectorAll('[data-canteen-page]').forEach(function (root) {
            root.querySelectorAll('[data-menu-day]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const name = button.getAttribute('data-menu-day');
                    root.querySelectorAll('[data-menu-day]').forEach(function (item) {
                        item.classList.toggle('is-active', item === button);
                    });
                    root.querySelectorAll('[data-menu-panel]').forEach(function (panel) {
                        panel.classList.toggle('is-active', panel.getAttribute('data-menu-panel') === name);
                    });
                });
            });
            root.querySelectorAll('[data-menu-panel]').forEach(bindMenu);
        });
    });
})();
