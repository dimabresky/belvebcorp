(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('[data-supervisors]').forEach(function (root) {
            const panel = root.querySelector('[data-supervisors-panel]');
            const tabs = [...root.querySelectorAll('[data-supervisors-tab]')];
            if (!panel || tabs.length === 0 || !window.BX || !BX.ajax) {
                return;
            }

            const cache = {};
            const active = tabs.find(function (tab) {
                return tab.classList.contains('is-active');
            });

            const fresh = function (html) {
                const box = document.createElement('div');
                box.innerHTML = html;
                box.querySelectorAll('[data-board-ready]').forEach(function (node) {
                    node.removeAttribute('data-board-ready');
                });
                return box.innerHTML;
            };

            if (active) {
                cache[active.getAttribute('data-supervisors-tab')] = fresh(panel.innerHTML);
            }
            let request = 0;
            let timer = 0;

            const paint = function (html) {
                window.clearTimeout(timer);
                panel.innerHTML = fresh(html);
                if (typeof window.belvebBoardInit === 'function') {
                    window.belvebBoardInit(panel);
                }
                if (typeof window.belvebCommitteeInit === 'function') {
                    window.belvebCommitteeInit(panel);
                }
                panel.classList.remove('is-switching');
            };

            const show = function (html) {
                window.clearTimeout(timer);
                panel.classList.add('is-switching');
                timer = window.setTimeout(function () {
                    paint(html);
                }, 300);
            };

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    const name = tab.getAttribute('data-supervisors-tab');
                    if (!name || tab.classList.contains('is-active')) {
                        return;
                    }
                    tabs.forEach(function (item) {
                        const on = item === tab;
                        item.classList.toggle('is-active', on);
                        item.setAttribute('aria-selected', on ? 'true' : 'false');
                    });
                    const current = ++request;
                    if (Object.prototype.hasOwnProperty.call(cache, name)) {
                        show(cache[name]);
                        return;
                    }
                    show('<p class="belveb-supervisors__status">' + (root.getAttribute('data-loading') || '') + '</p>');
                    BX.ajax.runComponentAction('belveb:supervisors', 'content', {
                        mode: 'class',
                        data: { tab: name },
                    }).then(function (response) {
                        if (current !== request) {
                            return;
                        }
                        const html = response && response.data ? response.data.html : '';
                        cache[name] = html || '';
                        show(cache[name]);
                    }).catch(function () {
                        if (current !== request) {
                            return;
                        }
                        paint('<p class="belveb-supervisors__status">' + (root.getAttribute('data-error') || '') + '</p>');
                    });
                });
            });
        });
    });
})();
