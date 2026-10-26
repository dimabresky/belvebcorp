BX.ready(function () {
    var board = document.querySelector('[data-resource-board]');
    if (!board) {
        return;
    }

    var tabs = board.querySelectorAll('[data-section]');
    var sections = board.querySelectorAll('[data-section-id]');
    var empty = board.querySelector('[data-resource-empty]');
    var searchError = board.querySelector('[data-resource-search-error]');
    var form = board.querySelector('[data-resource-search]');
    var input = form ? form.querySelector('input[name="q"]') : null;
    var sessidNode = document.querySelector('[data-resource-sessid]');
    var sectionId = '0';
    var matched = null;
    var requestId = 0;
    var timer = 0;

    var paint = function (tab, active) {
        tab.classList.toggle('bg-primary', active);
        tab.classList.toggle('text-white', active);
        tab.classList.toggle('bg-tint', !active);
        tab.classList.toggle('text-[var(--color-heading)]', !active);
        tab.setAttribute('aria-pressed', active ? 'true' : 'false');

        var count = tab.querySelector('[data-count]');
        if (!count) {
            return;
        }
        count.classList.toggle('text-white/60', active);
        count.classList.toggle('text-[rgba(13,12,84,0.6)]', !active);
    };

    var render = function () {
        var shown = 0;
        var totalFound = 0;
        var counts = {};
        sections.forEach(function (section) {
            var id = section.getAttribute('data-section-id');
            var sectionMatch = sectionId === '0' || id === sectionId;
            var cards = section.querySelectorAll('[data-element-id]');
            var foundCards = 0;
            var visibleCards = 0;
            cards.forEach(function (card) {
                var cardId = card.getAttribute('data-element-id');
                var found = matched === null || matched.has(cardId);
                if (found) {
                    foundCards += 1;
                }
                var visible = sectionMatch && found;
                card.classList.toggle('hidden', !visible);
                if (visible) {
                    visibleCards += 1;
                }
            });
            counts[id] = foundCards;
            totalFound += foundCards;
            var sectionCount = section.querySelector('[data-section-count]');
            if (sectionCount) {
                sectionCount.textContent = String(foundCards);
            }
            var showSection = sectionMatch && visibleCards > 0;
            section.classList.toggle('hidden', !showSection);
            if (showSection) {
                shown += 1;
            }
        });
        if (empty) {
            empty.classList.toggle('hidden', shown > 0);
        }
        tabs.forEach(function (tab) {
            var id = tab.getAttribute('data-section');
            var count = tab.querySelector('[data-count]');
            if (count) {
                count.textContent = id === '0' ? String(totalFound) : String(counts[id] || 0);
            }
            paint(tab, id === sectionId);
        });
    };

    var search = function () {
        if (!form || !input) {
            return;
        }
        var query = input.value.replace(/[%_]/g, '').trim();
        if (query.length > 100) {
            query = query.slice(0, 100);
        }
        requestId += 1;
        var current = requestId;
        if (query === '') {
            matched = null;
            if (searchError) {
                searchError.classList.add('hidden');
            }
            render();
            return;
        }
        var showSearchError = function () {
            matched = null;
            if (searchError) {
                searchError.classList.remove('hidden');
            }
            render();
        };
        BX.ajax({
            url: form.getAttribute('action'),
            method: 'POST',
            dataType: 'json',
            data: {
                q: query,
                sessid: sessidNode ? sessidNode.getAttribute('data-resource-sessid') : ''
            },
            onsuccess: function (data) {
                if (current !== requestId) {
                    return;
                }
                if (!data || data.error || !Array.isArray(data.ids)) {
                    showSearchError();
                    return;
                }
                matched = new Set(data.ids.map(function (id) {
                    return String(id);
                }));
                if (searchError) {
                    searchError.classList.add('hidden');
                }
                render();
            },
            onfailure: function () {
                if (current !== requestId) {
                    return;
                }
                showSearchError();
            }
        });
    };

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            sectionId = tab.getAttribute('data-section') || '0';
            render();
        });
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            window.clearTimeout(timer);
            search();
        });
    }
    if (input) {
        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(search, 300);
        });
    }
});
