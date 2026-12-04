(function () {
    function boot() {
        var board = document.querySelector('[data-leisure-board]');
        if (!board) {
            return;
        }

        var request = null;

        function closeMenus() {
            board.querySelectorAll('[data-leisure-menu].is-open').forEach(function (menu) {
                menu.classList.remove('is-open');
                var toggle = menu.querySelector('.belveb-leisure__toggle');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        function optionBy(value) {
            var nodes = board.querySelectorAll('.belveb-leisure__option[data-leisure-section]');
            for (var index = 0; index < nodes.length; index++) {
                if ((nodes[index].getAttribute('data-leisure-section') || '') === value) {
                    return nodes[index];
                }
            }

            return null;
        }

        function formatDate(value) {
            var parts = String(value || '').split('-');
            if (parts.length !== 3) {
                return '';
            }

            return parts[2] + '.' + parts[1] + '.' + parts[0];
        }

        function day(value) {
            return /^\d{4}-\d{2}-\d{2}$/.test(value) ? value : '';
        }

        function rangeLabel(from, to) {
            var dateLabel = board.querySelector('[data-leisure-date-label]');
            var all = dateLabel ? (dateLabel.getAttribute('data-leisure-all') || '') : '';
            if (from && to) {
                return formatDate(from) + ' - ' + formatDate(to);
            }
            if (from || to) {
                return formatDate(from || to);
            }

            return all;
        }

        function readRange() {
            var from = day(board.getAttribute('data-leisure-from') || '');
            var to = day(board.getAttribute('data-leisure-to') || '');
            if (from && to && from > to) {
                var swap = from;
                from = to;
                to = swap;
            }
            board.setAttribute('data-leisure-from', from);
            board.setAttribute('data-leisure-to', to);

            return { from: from, to: to };
        }

        var dateBox = board.querySelector('[data-leisure-dates]');
        var rangePicker = null;
        var silentDates = false;
        if (dateBox && typeof DateRangePicker === 'function') {
            rangePicker = new DateRangePicker(dateBox, {
                language: 'ru',
                format: 'dd.mm.yyyy',
                weekStart: 1,
                autohide: false,
                container: dateBox
            });
            var startPicker = rangePicker.datepickers[0];
            rangePicker.datepickers[1].setOptions({showOnFocus: false, showOnClick: false});
            rangePicker.inputs[1].addEventListener('mousedown', function (event) {
                event.stopPropagation();
            });
            rangePicker.inputs[1].addEventListener('focus', function () {
                startPicker.show();
            });
            rangePicker.inputs.forEach(function (input) {
                input.addEventListener('changeDate', function () {
                    if (silentDates) {
                        return;
                    }
                    var dates = rangePicker.getDates('yyyy-mm-dd');
                    var nextFrom = dates[0] || '';
                    var nextTo = dates[1] || '';
                    if (!nextFrom !== !nextTo) {
                        return;
                    }
                    board.setAttribute('data-leisure-from', nextFrom);
                    board.setAttribute('data-leisure-to', nextTo);
                    if (nextFrom !== nextTo) {
                        rangePicker.datepickers.forEach(function (picker) {
                            picker.hide();
                        });
                    }
                    load(true);
                });
            });
        }

        function sync(from, to, section) {
            from = day(from);
            to = day(to);
            if (from && to && from > to) {
                var swap = from;
                from = to;
                to = swap;
            }
            board.setAttribute('data-leisure-from', from);
            board.setAttribute('data-leisure-to', to);
            board.setAttribute('data-leisure-section', section);
            if (rangePicker) {
                silentDates = true;
                if (from) {
                    rangePicker.setDates(formatDate(from), formatDate(to || from));
                } else {
                    rangePicker.datepickers[0].setDate({clear: true});
                }
                silentDates = false;
            }
            var option = optionBy(section);
            var menu = option && option.closest('[data-leisure-menu]');
            var current = menu && menu.querySelector('[data-leisure-current]');
            if (current && option) {
                current.textContent = option.textContent;
            }
        }

        function sectionFromPath(pathname) {
            var match = String(pathname || '').match(/^\/leisure\/(?:([a-z0-9-]{1,100})\/)?$/);

            return match && match[1] ? match[1] : '';
        }

        function load(push) {
            var range = readRange();
            var section = board.getAttribute('data-leisure-section') || '';
            if (!/^[a-z0-9-]{0,100}$/.test(section)) {
                section = '';
                board.setAttribute('data-leisure-section', '');
            }
            var path = '/leisure/' + (section === '' ? '' : section + '/');
            var params = new URLSearchParams();
            if (range.from) {
                params.set('from', range.from);
            }
            if (range.to) {
                params.set('to', range.to);
            }
            var query = params.toString();
            var url = path + (query === '' ? '' : '?' + query);
            var grid = board.querySelector('[data-leisure-grid]');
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
                    throw new Error('leisure');
                }
                return response.text();
            }).then(function (html) {
                if (request !== controller) {
                    return;
                }
                var parsed = new DOMParser().parseFromString(html, 'text/html');
                var next = parsed.querySelector('[data-leisure-grid]');
                if (!grid || !next || !grid.parentNode) {
                    throw new Error('leisure');
                }
                grid.replaceWith(next);
                if (push) {
                    history.pushState({ from: range.from, to: range.to, section: section }, '', url);
                }
            }).catch(function (error) {
                if ((error && error.name === 'AbortError') || request !== controller) {
                    return;
                }
                window.location.assign(url);
            });
        }

        board.addEventListener('click', function (event) {
            var reset = event.target.closest('[data-leisure-date-reset]');
            if (reset && board.contains(reset)) {
                board.setAttribute('data-leisure-from', '');
                board.setAttribute('data-leisure-to', '');
                var fromInput = board.querySelector('[data-leisure-date-from]');
                var toInput = board.querySelector('[data-leisure-date-to]');
                if (fromInput) {
                    fromInput.value = '';
                }
                if (toInput) {
                    toInput.value = '';
                }
                if (dateLabel) {
                    dateLabel.textContent = rangeLabel('', '');
                }
                closeMenus();
                load(true);
                return;
            }
            var toggle = event.target.closest('.belveb-leisure__toggle');
            if (toggle && board.contains(toggle)) {
                var menu = toggle.closest('[data-leisure-menu]');
                var open = menu.classList.contains('is-open');
                closeMenus();
                if (!open) {
                    menu.classList.add('is-open');
                    toggle.setAttribute('aria-expanded', 'true');
                }
                return;
            }
            var option = event.target.closest('.belveb-leisure__option');
            if (!option || !board.contains(option)) {
                return;
            }
            var section = option.getAttribute('data-leisure-section');
            if (section !== null) {
                board.setAttribute('data-leisure-section', section);
            }
            var current = option.closest('[data-leisure-menu]').querySelector('[data-leisure-current]');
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
            sync(params.get('from') || '', params.get('to') || '', sectionFromPath(window.location.pathname));
            load(false);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
