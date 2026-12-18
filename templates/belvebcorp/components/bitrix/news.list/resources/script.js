var onReady = function (fn) {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fn);
        return;
    }
    fn();
};

var withSessid = function (data) {
    var payload = Object.assign({}, data);
    if (typeof BX !== 'undefined' && typeof BX.bitrix_sessid === 'function') {
        payload.sessid = BX.bitrix_sessid();
    }
    return payload;
};

var postJson = function (url, data, onsuccess, onfailure) {
    var body = withSessid(data);
    if (typeof BX !== 'undefined' && BX.ajax) {
        BX.ajax({
            url: url,
            method: 'POST',
            dataType: 'json',
            data: body,
            onsuccess: onsuccess,
            onfailure: function (reason, status, config) {
                var payload = null;
                var text = config && config.xhr ? config.xhr.responseText : '';
                if (typeof text === 'string' && text !== '') {
                    try {
                        payload = JSON.parse(text);
                    } catch (error) {
                        payload = null;
                    }
                }
                onfailure(payload);
            }
        });
        return;
    }

    var params = new URLSearchParams();
    Object.keys(body).forEach(function (key) {
        params.append(key, body[key]);
    });
    fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: params.toString()
    }).then(function (response) {
        return response.json().then(function (payload) {
            if (!response.ok) {
                onfailure(payload);
                return;
            }
            onsuccess(payload);
        });
    }).catch(function () {
        onfailure();
    });
};

onReady(function () {
    document.querySelectorAll('[data-resource-board]').forEach(bindResourceBoard);
});

function bindResourceBoard(board) {

    var tabs = board.querySelectorAll('[data-section]');
    var sections = board.querySelectorAll('[data-section-id]');
    var empty = board.querySelector('[data-resource-empty]');
    var searchError = board.querySelector('[data-resource-search-error]');
    var form = board.querySelector('[data-resource-search]');
    var input = form ? form.querySelector('input[name="q"]') : null;
    var sectionId = '0';
    var matched = null;
    var requestId = 0;
    var timer = 0;

    var paint = function (tab, active) {
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-pressed', active ? 'true' : 'false');
    };

    var render = function () {
        var shown = 0;
        var totalFound = 0;
        var counts = {};
        sections.forEach(function (section) {
            var id = section.getAttribute('data-section-id');
            var sectionMatch = sectionId === '0' || id === sectionId;
            var cards = section.querySelectorAll('article[data-element-id]');
            var foundCards = 0;
            var visibleCards = 0;
            cards.forEach(function (card) {
                var cardId = card.getAttribute('data-element-id');
                var found = matched === null || matched.has(cardId);
                if (found) {
                    foundCards += 1;
                }
                var visible = sectionMatch && found;
                card.classList.toggle('is-hidden', !visible);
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
            section.classList.toggle('is-hidden', !showSection);
            if (showSection) {
                shown += 1;
            }
        });
        if (empty) {
            empty.classList.toggle('is-hidden', shown > 0);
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
                searchError.classList.add('is-hidden');
            }
            render();
            return;
        }
        var showSearchError = function () {
            matched = null;
            if (searchError) {
                searchError.classList.remove('is-hidden');
            }
            render();
        };
        postJson(form.getAttribute('action'), {
            q: query
        }, function (data) {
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
                    searchError.classList.add('is-hidden');
                }
                render();
            }, function () {
                if (current !== requestId) {
                    return;
                }
                showSearchError();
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

    var popup = board.querySelector('[data-resource-popup]');
    var popupBadge = board.querySelector('[data-resource-popup-badge]');
    var popupTitle = board.querySelector('[data-resource-popup-title]');
    var popupFavorite = popup ? popup.querySelector('[data-resource-favorite]') : null;
    var popupGo = board.querySelector('[data-resource-go]');
    var starOff = board.getAttribute('data-star-off') || '';
    var starOn = board.getAttribute('data-star-on') || '';
    var labelAdd = board.getAttribute('data-favorite-add') || '';
    var labelRemove = board.getAttribute('data-favorite-remove') || '';
    var labelOff = board.getAttribute('data-favorite-off') || '';
    var favoriteUrl = board.getAttribute('data-favorite-url') || '';
    var favoriteError = board.querySelector('[data-resource-favorite-error]');
    var popupError = board.querySelector('[data-resource-popup-error]');
    var pending = {};
    var lastFocus = null;

    var paintFavorite = function (id, active, notify) {
        if (!/^[1-9][0-9]{0,9}$/.test(id)) {
            return;
        }
        document.querySelectorAll('[data-resource-favorite][data-element-id="' + id + '"]').forEach(function (button) {
            var owner = button.closest('[data-resource-board]') || board;
            var addLabel = owner.getAttribute('data-favorite-add') || labelAdd;
            var removeLabel = owner.getAttribute('data-favorite-remove') || labelRemove;
            var offLabel = owner.getAttribute('data-favorite-off') || labelOff;
            var iconOff = owner.getAttribute('data-star-off') || starOff;
            var iconOn = owner.getAttribute('data-star-on') || starOn;
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            var caption = button.querySelector('span');
            if (caption) {
                caption.textContent = active ? offLabel : addLabel;
                button.setAttribute('aria-label', active ? offLabel : addLabel);
            } else {
                button.setAttribute('aria-label', active ? removeLabel : addLabel);
            }
            var icon = button.querySelector('img');
            if (icon) {
                icon.setAttribute('src', active ? iconOn : iconOff);
            }
        });
        if (notify === false) {
            return;
        }
        var card = document.querySelector('article[data-element-id="' + id + '"]');
        document.dispatchEvent(new CustomEvent('belveb-resource-favorite', {
            detail: {
                id: id,
                active: active,
                name: card ? card.getAttribute('data-name') || '' : '',
                short: card ? card.getAttribute('data-short') || '' : '',
                bg: card ? card.getAttribute('data-bg') || '' : '',
                color: card ? card.getAttribute('data-text') || '' : '',
                href: card ? card.getAttribute('data-href') || '' : '',
                icon: card ? card.getAttribute('data-icon') || '' : ''
            }
        }));
    };

    var favoritesNode = document.querySelector('[data-resource-favorites]');
    if (favoritesNode) {
        try {
            var saved = JSON.parse(favoritesNode.textContent || '[]');
            if (Array.isArray(saved)) {
                saved.forEach(function (id) {
                    paintFavorite(String(id), true, false);
                });
            }
        } catch (error) {
            // A broken favorite list leaves every star off.
        }
    }

    var closePopup = function () {
        if (!popup) {
            return;
        }
        popup.classList.remove('is-open');
        if (popupError) {
            popupError.classList.add('is-hidden');
        }
        if (popupFavorite) {
            popupFavorite.setAttribute('data-element-id', '');
            popupFavorite.setAttribute('aria-pressed', 'false');
        }
        if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }
    };

    var openPopup = function (card, opener) {
        if (!popup || !card) {
            return;
        }
        if (popupError) {
            popupError.classList.add('is-hidden');
        }
        var id = card.getAttribute('data-element-id') || '';
        if (!/^[1-9][0-9]{0,9}$/.test(id)) {
            return;
        }
        var name = card.getAttribute('data-name') || '';
        var shortName = card.getAttribute('data-short') || '';
        var bg = card.getAttribute('data-bg') || '';
        var color = card.getAttribute('data-text') || '';
        var href = card.getAttribute('data-href') || '';
        if (popupBadge) {
            var icon = card.getAttribute('data-icon') || '';
            popupBadge.replaceChildren();
            popupBadge.style.backgroundColor = /^#[0-9A-Fa-f]{6}$/.test(bg) ? bg : '';
            popupBadge.style.color = /^#[0-9A-Fa-f]{6}$/.test(color) ? color : '';
            if (/^\/upload\/(?:[A-Za-z0-9_-]+\/)+[^/\\]+\.(?:svg|png|jpe?g|gif|webp)$/iu.test(icon) && icon.indexOf('..') === -1) {
                var image = document.createElement('img');
                image.src = icon;
                image.width = 30;
                image.height = 30;
                image.alt = '';
                popupBadge.appendChild(image);
            } else {
                popupBadge.textContent = shortName;
            }
        }
        if (popupTitle) {
            popupTitle.textContent = name;
        }
        if (popupFavorite) {
            popupFavorite.setAttribute('data-element-id', id);
        }
        var cardButton = card.querySelector('[data-resource-favorite]');
        paintFavorite(id, !!(cardButton && cardButton.getAttribute('aria-pressed') === 'true'));
        if (popupGo) {
            var allowed = /^https?:\/\//i.test(href);
            if (allowed) {
                popupGo.setAttribute('href', href);
                popupGo.classList.remove('is-disabled');
            } else {
                popupGo.removeAttribute('href');
                popupGo.classList.add('is-disabled');
            }
        }
        lastFocus = opener || cardButton;
        popup.classList.add('is-open');
        var closeButton = popup.querySelector('[data-resource-popup-close]');
        if (closeButton) {
            closeButton.focus();
        }
    };

    var hideFavoriteError = function () {
        if (favoriteError) {
            favoriteError.classList.add('is-hidden');
        }
        if (popupError) {
            popupError.classList.add('is-hidden');
        }
    };

    var showFavoriteError = function (code) {
        var text = board.getAttribute('data-favorite-error') || '';
        if (code === 'limit') {
            text = board.getAttribute('data-favorite-error-limit') || text;
        } else if (code === 'unavailable') {
            text = board.getAttribute('data-favorite-error-unavailable') || text;
        }
        var popupOpen = popup && popup.classList.contains('is-open');
        var target = popupOpen ? popupError : favoriteError;
        hideFavoriteError();
        if (!target) {
            return;
        }
        target.textContent = text;
        target.classList.remove('is-hidden');
    };

    var toggleFavorite = function (id) {
        if (!/^[1-9][0-9]{0,9}$/.test(id) || pending[id] || favoriteUrl === '') {
            return;
        }
        pending[id] = true;
        hideFavoriteError();
        postJson(favoriteUrl, {
            id: id
        }, function (data) {
            pending[id] = false;
            if (!data || data.error || String(data.id) !== id || (data.favorite !== true && data.favorite !== false)) {
                showFavoriteError(data && data.error);
                return;
            }
            paintFavorite(id, data.favorite === true);
        }, function (payload) {
            pending[id] = false;
            showFavoriteError(payload && payload.error);
        });
    };

    board.addEventListener('click', function (event) {
        var favorite = event.target.closest('[data-resource-favorite]');
        if (favorite && board.contains(favorite)) {
            event.preventDefault();
            toggleFavorite(favorite.getAttribute('data-element-id') || '');
            return;
        }
        var opener = event.target.closest('[data-resource-external]');
        if (opener && board.contains(opener)) {
            event.preventDefault();
            openPopup(opener.closest('[data-element-id]'), opener);
        }
    });

    if (popup) {
        popup.addEventListener('click', function (event) {
            if (event.target === popup) {
                closePopup();
            }
        });
        var closeButton = popup.querySelector('[data-resource-popup-close]');
        if (closeButton) {
            closeButton.addEventListener('click', closePopup);
        }
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && popup && popup.classList.contains('is-open')) {
            closePopup();
        }
    });
}
