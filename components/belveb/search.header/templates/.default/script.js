(function () {
    'use strict';

    BX.namespace('BX.Belveb.HeaderSearch');

    function parseConfig(root) {
        var raw = root.getAttribute('data-search-config') || '{}';
        try {
            return JSON.parse(raw);
        } catch (e) {
            return {};
        }
    }

  function install(root) {
        if (!root || root.dataset.mounted === '1') {
            return;
        }
        root.dataset.mounted = '1';

        var config = parseConfig(root);
        var messages = config.messages || {};
        var minLength = Number(config.minLength) || 2;
        var debounceMs = Number(config.debounceMs) || 300;
        var component = config.component || 'belveb:search.header';
        var signed = config.signed || '';

        var headerTools = root.closest('.header-tools');
        var toggle = root.querySelector('[data-search-toggle]');
        var form = root.querySelector('[data-header-search-form]');
        var input = root.querySelector('[data-header-search-input]');
        var dropdown = root.querySelector('[data-header-search-dropdown]');
        var closeBtn = root.querySelector('[data-search-close]');

        var items = [];
        var activeIndex = -1;
        var timer = null;
        var requestId = 0;
        var openDropdown = false;

        function closePanel() {
            if (!form || !toggle) {
                return;
            }
            form.classList.remove('is-open');
            if (headerTools) {
                headerTools.classList.remove('is-search-open');
            }
            toggle.setAttribute('aria-expanded', 'false');
            closeDropdown();
        }

        function openPanel() {
            if (!form || !toggle) {
                return;
            }
            var open = !form.classList.contains('is-open');
            form.classList.toggle('is-open', open);
            if (headerTools) {
                headerTools.classList.toggle('is-search-open', open);
            }
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open && input) {
                input.focus();
            }
            if (!open) {
                closeDropdown();
            }
        }

        function closeDropdown() {
            openDropdown = false;
            activeIndex = -1;
            items = [];
            if (!dropdown) {
                return;
            }
            dropdown.classList.remove('is-open');
            dropdown.hidden = true;
            dropdown.innerHTML = '';
            if (input) {
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
            }
        }

        function setLoading(loading) {
            if (!input) {
                return;
            }
            if (loading) {
                input.setAttribute('aria-busy', 'true');
            } else {
                input.removeAttribute('aria-busy');
            }
        }

        function renderState(text) {
            items = [];
            activeIndex = -1;
            if (!dropdown) {
                return;
            }
            dropdown.innerHTML = '<div class="belveb-header-search__state" role="status">' + BX.util.htmlspecialchars(text) + '</div>';
            dropdown.classList.add('is-open');
            dropdown.hidden = false;
            openDropdown = true;
            if (input) {
                input.setAttribute('aria-expanded', 'true');
            }
        }

        function renderItems(rows) {
            items = Array.isArray(rows) ? rows : [];
            activeIndex = items.length > 0 ? 0 : -1;
            if (!dropdown) {
                return;
            }
            if (items.length === 0) {
                renderState(messages.empty || '');
                return;
            }

            var html = '';
            for (var i = 0; i < items.length; i++) {
                var item = items[i] || {};
                var id = 'header-search-item-' + i;
                var title = BX.util.htmlspecialchars(String(item.title || ''));
                var type = BX.util.htmlspecialchars(String(item.type || ''));
                var context = BX.util.htmlspecialchars(String(item.context || ''));
                var active = i === activeIndex ? ' is-active' : '';
                html += '<button type="button" class="belveb-header-search__item' + active + '" id="' + id + '" role="option" data-header-search-item data-index="' + i + '" data-url="' + BX.util.htmlspecialchars(String(item.url || '')) + '">';
                html += '<span class="belveb-header-search__item-title">' + title + '</span>';
                if (type !== '') {
                    html += '<span class="belveb-header-search__item-meta">' + type + '</span>';
                }
                if (context !== '') {
                    html += '<span class="belveb-header-search__item-context">' + context + '</span>';
                }
                html += '</button>';
            }
            dropdown.innerHTML = html;
            dropdown.classList.add('is-open');
            dropdown.hidden = false;
            openDropdown = true;
            if (input) {
                input.setAttribute('aria-expanded', 'true');
                input.setAttribute('aria-activedescendant', 'header-search-item-' + activeIndex);
            }
        }

        function navigateTo(url) {
            if (!url) {
                return;
            }
            window.location.href = url;
        }

        function currentQuery() {
            return input ? String(input.value || '').trim() : '';
        }

        function fetchSuggest(query) {
            var current = ++requestId;
            setLoading(true);
            BX.ajax.runComponentAction(component, 'suggest', {
                mode: 'class',
                signedParameters: signed,
                data: { query: query },
            })
                .then(function (response) {
                    if (current !== requestId) {
                        return;
                    }
                    if (currentQuery() !== query || currentQuery().length < minLength) {
                        closeDropdown();
                        return;
                    }
                    var data = response.data || {};
                    renderItems(data.items || []);
                })
                .catch(function () {
                    if (current !== requestId) {
                        return;
                    }
                    renderState(messages.error || messages.empty || '');
                })
                .then(function () {
                    if (current === requestId) {
                        setLoading(false);
                    }
                });
        }

        function scheduleFetch() {
            if (timer) {
                clearTimeout(timer);
            }
            var value = input ? String(input.value || '').trim() : '';
            if (value.length < minLength) {
                requestId += 1;
                closeDropdown();
                setLoading(false);
                return;
            }
            renderState(messages.loading || '…');
            timer = window.setTimeout(function () {
                fetchSuggest(value);
            }, debounceMs);
        }

        function moveActive(step) {
            if (!openDropdown || items.length === 0) {
                return;
            }
            if (activeIndex < 0) {
                activeIndex = 0;
            } else {
                activeIndex = (activeIndex + step + items.length) % items.length;
            }
            var buttons = dropdown.querySelectorAll('[data-header-search-item]');
            for (var i = 0; i < buttons.length; i++) {
                buttons[i].classList.toggle('is-active', i === activeIndex);
            }
            if (input) {
                input.setAttribute('aria-activedescendant', 'header-search-item-' + activeIndex);
            }
            var active = dropdown.querySelector('[data-header-search-item].is-active');
            if (active && typeof active.scrollIntoView === 'function') {
                active.scrollIntoView({ block: 'nearest' });
            }
        }

        function activateCurrent() {
            if (!openDropdown || items.length === 0) {
                return;
            }
            var idx = activeIndex >= 0 ? activeIndex : 0;
            var item = items[idx];
            if (item && item.url) {
                navigateTo(item.url);
            }
        }

        if (toggle) {
            toggle.addEventListener('click', function (event) {
                event.stopPropagation();
                openPanel();
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function (event) {
                event.stopPropagation();
                closePanel();
            });
        }

        if (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (items.length > 0) {
                    activateCurrent();
                }
            });
        }

        if (input) {
            input.addEventListener('input', scheduleFetch);
            input.addEventListener('focus', function () {
                if (String(input.value || '').trim().length >= minLength) {
                    scheduleFetch();
                }
            });
            input.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    if (!openDropdown) {
                        scheduleFetch();
                    } else {
                        moveActive(1);
                    }
                    return;
                }
                if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (openDropdown) {
                        moveActive(-1);
                    }
                    return;
                }
                if (event.key === 'Enter') {
                    if (openDropdown) {
                        event.preventDefault();
                        activateCurrent();
                    }
                    return;
                }
                if (event.key === 'Escape') {
                    event.preventDefault();
                    if (openDropdown) {
                        closeDropdown();
                    } else {
                        closePanel();
                    }
                }
            });
        }

        if (dropdown) {
            dropdown.addEventListener('mousedown', function (event) {
                event.preventDefault();
            });
            dropdown.addEventListener('click', function (event) {
                var target = event.target.closest('[data-header-search-item]');
                if (!target) {
                    return;
                }
                navigateTo(target.getAttribute('data-url') || '');
            });
        }

        document.addEventListener('click', function (event) {
            if (!root.contains(event.target)) {
                closeDropdown();
                if (window.matchMedia('(width < 64rem)').matches) {
                    closePanel();
                }
            }
        });

        BX.Belveb.HeaderSearch.closePanel = closePanel;
        BX.Belveb.HeaderSearch.closeDropdown = closeDropdown;
    }

    document.querySelectorAll('[data-header-search]').forEach(install);
})();