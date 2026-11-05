(function () {
    const onReady = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    onReady(function () {
        document.querySelectorAll('[data-menu]').forEach(function (root) {
            const days = root.querySelectorAll('[data-menu-day]');
            const panels = root.querySelectorAll('[data-menu-panel]');
            days.forEach(function (day) {
                day.addEventListener('click', function () {
                    const index = day.getAttribute('data-menu-day');
                    days.forEach(function (button) {
                        button.setAttribute('aria-selected', button.getAttribute('data-menu-day') === index ? 'true' : 'false');
                    });
                    panels.forEach(function (panel) {
                        panel.classList.toggle('hidden', panel.getAttribute('data-menu-panel') !== index);
                    });
                });
            });
            panels.forEach(function (panel) {
                const meals = panel.querySelectorAll('[data-menu-meal]');
                const lists = panel.querySelectorAll('[data-menu-list]');
                meals.forEach(function (meal) {
                    meal.addEventListener('click', function () {
                        const index = meal.getAttribute('data-menu-meal');
                        meals.forEach(function (button) {
                            button.setAttribute('aria-selected', button.getAttribute('data-menu-meal') === index ? 'true' : 'false');
                        });
                        lists.forEach(function (list) {
                            list.classList.toggle('hidden', list.getAttribute('data-menu-list') !== index);
                        });
                    });
                });
            });
        });
    });
})();
