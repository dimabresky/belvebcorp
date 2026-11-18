(function () {
    'use strict';

    var SEARCH_PATTERN = /^[\p{L}\p{N}][\p{L}\p{N}\s\-.,«»"'№()]*$/u;
    var DEBOUNCE = 400;
    var BACK_KEY = 'belveb.media.back';
    var DASH = ' – ';

    // 2026-01-12 -> 12.01.2026
    function toDisplay(iso) {
        return iso ? iso.slice(8, 10) + '.' + iso.slice(5, 7) + '.' + iso.slice(0, 4) : '';
    }

    function periodText(from, to) {
        if (!from) {
            return '';
        }

        return from === to ? toDisplay(from) : toDisplay(from) + DASH + toDisplay(to);
    }

    // Digits only, shaped as dd.mm.yyyy or dd.mm.yyyy – dd.mm.yyyy while typing.
    function mask(raw) {
        var digits = raw.replace(/\D/g, '').slice(0, 16);
        var part = function (value) {
            return [value.slice(0, 2), value.slice(2, 4), value.slice(4, 8)].filter(Boolean).join('.');
        };

        return digits.length <= 8 ? part(digits) : part(digits.slice(0, 8)) + DASH + part(digits.slice(8));
    }

    function parseDay(text) {
        var match = /^(\d{2})\.(\d{2})\.(\d{4})$/.exec(text);
        if (!match) {
            return '';
        }
        var date = new Date(Number(match[3]), Number(match[2]) - 1, Number(match[1]));
        if (date.getDate() !== Number(match[1]) || date.getMonth() !== Number(match[2]) - 1) {
            return '';
        }

        return match[3] + '-' + match[2] + '-' + match[1];
    }

    // The text of the date field -> {from, to}, or null for an unreadable, future or reversed period.
    function parsePeriod(text, today) {
        var parts = text.split(DASH);
        var from = parseDay(parts[0]);
        var to = parts.length > 1 ? parseDay(parts[1]) : from;
        if (parts.length > 2 || !from || !to || from > to || to > today) {
            return null;
        }

        return {from: from, to: to};
    }

    function paramsOf(filter) {
        var params = {};
        ['q', 'from', 'to', 'type'].forEach(function (key) {
            if (filter[key]) {
                params[key] = filter[key];
            }
        });
        if (filter.page > 1) {
            params.page = filter.page;
        }

        return params;
    }

    function filterFromUrl() {
        var query = new URLSearchParams(window.location.search);

        return {
            q: query.get('q') || '',
            from: query.get('from') || '',
            to: query.get('to') || query.get('from') || '',
            type: query.get('type') || '',
            page: Math.max(1, parseInt(query.get('page'), 10) || 1),
        };
    }

    function remember() {
        try {
            window.sessionStorage.setItem(BACK_KEY, window.location.pathname + window.location.search);
        } catch (error) {
            // Storage is optional: the back link then falls back to the list.
        }
    }

    BX.ready(function () {
        var dataNode = document.getElementById('media-list-data');
        if (!dataNode) {
            return;
        }
        var payload = JSON.parse(dataNode.textContent);
        var bitrixVue = BX.Vue3.BitrixVue;

        var app = bitrixVue.createApp({
            template: '#media-list',
            data: function () {
                return {
                    status: payload.view.status || 'error',
                    view: payload.view,
                    filter: Object.assign({q: '', from: '', to: '', type: '', page: 1}, payload.view.filter),
                    title: payload.title,
                    types: payload.types,
                    today: payload.today,
                    searchText: payload.fieldError === 'query' ? payload.raw.q : payload.view.filter.q,
                    dateText: payload.fieldError === 'date' ? periodText(payload.raw.from, payload.raw.to || payload.raw.from) : periodText(payload.view.filter.from, payload.view.filter.to),
                    searchError: payload.fieldError === 'query',
                    dateError: payload.fieldError === 'date',
                    calendarOpen: false,
                    token: 0,
                    controller: null,
                    timer: 0,
                };
            },
            computed: {
                filtered: function () {
                    return Boolean(this.filter.q || this.filter.from || this.filter.type);
                },
                defaultLayout: function () {
                    return !payload.isFolder && !this.filtered;
                },
                buttonText: function () {
                    return this.text(payload.isFolder ? 'BELVEB_MEDIA_LIST_BUTTON_PHOTOS' : 'BELVEB_MEDIA_LIST_BUTTON_GALLERY');
                },
                emptyTitle: function () {
                    var applied = this.view.filter || {};
                    if (!this.view.filtered) {
                        return this.text('BELVEB_MEDIA_LIST_EMPTY_TITLE');
                    }
                    if (applied.from) {
                        return this.text(applied.from === applied.to ? 'BELVEB_MEDIA_LIST_NODAY_TITLE' : 'BELVEB_MEDIA_LIST_NODAYS_TITLE');
                    }

                    return this.text('BELVEB_MEDIA_LIST_NOTHING_TITLE');
                },
                emptyText: function () {
                    if (!this.view.filtered) {
                        return this.text('BELVEB_MEDIA_LIST_EMPTY_TEXT');
                    }

                    return this.text(this.view.filter && this.view.filter.from ? 'BELVEB_MEDIA_LIST_NODAY_TEXT' : 'BELVEB_MEDIA_LIST_NOTHING_TEXT');
                },
                calendarLabels: function () {
                    return payload.labels;
                },
                pagerLabels: function () {
                    return {
                        nav: this.text('BELVEB_MEDIA_LIST_PAGER_NAV'),
                        prev: this.text('BELVEB_MEDIA_LIST_PAGER_PREV'),
                        next: this.text('BELVEB_MEDIA_LIST_PAGER_NEXT'),
                    };
                },
            },
            mounted: function () {
                remember();
                window.addEventListener('popstate', this.onPopState);
                document.addEventListener('click', this.onDocumentClick);
            },
            beforeUnmount: function () {
                window.removeEventListener('popstate', this.onPopState);
                document.removeEventListener('click', this.onDocumentClick);
            },
            methods: {
                text: function (key) {
                    return BX.message(key) || '';
                },
                // Starts the request for a filter. Only the newest request may change the screen.
                load: function (next, push) {
                    var self = this;
                    var token = ++this.token;
                    if (this.controller) {
                        this.controller.abort();
                    }
                    var controller = typeof AbortController === 'function' ? new AbortController() : null;
                    this.controller = controller;
                    this.filter = next;
                    this.status = 'loading';
                    BX.ajax.runComponentAction(payload.component, 'list', {
                        mode: 'class',
                        signedParameters: payload.signed,
                        data: paramsOf(next),
                        signal: controller ? controller.signal : undefined,
                    }).then(function (response) {
                        if (token !== self.token) {
                            return;
                        }
                        self.view = response.data;
                        self.filter = Object.assign({}, response.data.filter);
                        self.status = 'ready';
                        if (push) {
                            var query = new URLSearchParams(paramsOf(self.filter)).toString();
                            window.history.pushState({}, '', window.location.pathname + (query ? '?' + query : ''));
                        }
                        remember();
                    }, function (response) {
                        if (token !== self.token) {
                            return;
                        }
                        var code = response && response.errors && response.errors[0] ? response.errors[0].code : '';
                        if (code === 'query' || code === 'date') {
                            self.searchError = code === 'query';
                            self.dateError = code === 'date';
                            self.status = 'ready';

                            return;
                        }
                        self.status = 'error';
                    });
                },
                apply: function (patch) {
                    this.load(Object.assign({}, this.filter, {page: 1}, patch), true);
                },
                retry: function () {
                    this.load(this.filter, false);
                },
                reset: function () {
                    this.searchText = '';
                    this.dateText = '';
                    this.searchError = false;
                    this.dateError = false;
                    this.apply({q: '', from: '', to: '', type: ''});
                },
                goPage: function (page) {
                    this.apply({page: page});
                    var root = document.getElementById('media-list-root');
                    if (root) {
                        root.scrollIntoView({behavior: 'smooth', block: 'start'});
                    }
                },
                onSearchInput: function () {
                    window.clearTimeout(this.timer);
                    this.searchError = false;
                    var length = this.searchText.trim().length;
                    if (length === 1) {
                        return;
                    }
                    this.timer = window.setTimeout(this.applySearch, DEBOUNCE);
                },
                applySearch: function () {
                    window.clearTimeout(this.timer);
                    var text = this.searchText.trim();
                    if (text !== '' && (text.length > 100 || !SEARCH_PATTERN.test(text))) {
                        this.searchError = true;

                        return;
                    }
                    this.searchError = false;
                    if (text !== this.filter.q) {
                        this.apply({q: text});
                    }
                },
                clearSearch: function () {
                    this.searchText = '';
                    this.searchError = false;
                    this.applySearch();
                },
                onDateInput: function (event) {
                    window.clearTimeout(this.timer);
                    this.dateText = mask(event.target.value);
                    event.target.value = this.dateText;
                    this.dateError = false;
                    if (this.dateText === '') {
                        this.timer = window.setTimeout(this.commitDate, DEBOUNCE);
                    } else if (this.dateText.length === 10 || this.dateText.length === 23) {
                        this.timer = window.setTimeout(this.commitDate, DEBOUNCE);
                    }
                },
                commitDate: function () {
                    window.clearTimeout(this.timer);
                    if (this.dateText === '') {
                        this.dateError = false;
                        if (this.filter.from) {
                            this.apply({from: '', to: ''});
                        }

                        return;
                    }
                    var period = parsePeriod(this.dateText, this.today);
                    this.dateError = period === null;
                    if (period !== null) {
                        this.calendarOpen = false;
                        this.apply(period);
                    }
                },
                onCalendar: function (period) {
                    this.dateText = periodText(period.from, period.to);
                    this.dateError = false;
                    this.calendarOpen = false;
                    this.apply(period);
                },
                onType: function (event) {
                    this.apply({type: event.target.value});
                },
                onPopState: function () {
                    var next = filterFromUrl();
                    this.searchText = next.q;
                    this.dateText = periodText(next.from, next.to);
                    this.searchError = false;
                    this.dateError = false;
                    this.load(next, false);
                },
                onDocumentClick: function (event) {
                    var box = this.$refs.dateBox;
                    if (this.calendarOpen && box && !box.contains(event.target)) {
                        this.calendarOpen = false;
                    }
                },
            },
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.mount('#media-list-root');
    });
}());
