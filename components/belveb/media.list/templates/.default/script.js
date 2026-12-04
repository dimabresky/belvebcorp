(function () {
    'use strict';

    var SEARCH_PATTERN = /^[\p{L}\p{N}][\p{L}\p{N}\s\-.,«»"'№()]*$/u;
    var DEBOUNCE = 400;
    var BACK_KEY = 'belveb.media.back';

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
                    searchError: payload.fieldError === 'query',
                    dateError: payload.fieldError === 'date',
                    token: 0,
                    controller: null,
                    timer: 0,
                    menu: '',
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
                typeLabel: function () {
                    var index;
                    for (index = 0; index < this.types.length; index++) {
                        if (this.types[index].key === this.filter.type) {
                            return this.types[index].label;
                        }
                    }
                    return this.text('BELVEB_MEDIA_LIST_TYPE_ALL');
                },
                emptyText: function () {
                    if (!this.view.filtered) {
                        return this.text('BELVEB_MEDIA_LIST_EMPTY_TEXT');
                    }

                    return this.text(this.view.filter && this.view.filter.from ? 'BELVEB_MEDIA_LIST_NODAY_TEXT' : 'BELVEB_MEDIA_LIST_NOTHING_TEXT');
                },
                pagerLabels: function () {
                    return {
                        nav: this.text('BELVEB_MEDIA_LIST_PAGER_NAV'),
                        prev: this.text('BELVEB_MEDIA_LIST_PAGER_PREV'),
                        next: this.text('BELVEB_MEDIA_LIST_PAGER_NEXT'),
                    };
                },
                dateLabels: function () {
                    return {
                        label: this.text('BELVEB_MEDIA_LIST_DATE_LABEL'),
                        placeholder: this.text('BELVEB_MEDIA_LIST_DATE_PLACEHOLDER'),
                        from: this.text('BELVEB_MEDIA_LIST_DATE_FROM'),
                        to: this.text('BELVEB_MEDIA_LIST_DATE_TO'),
                        error: this.text('BELVEB_MEDIA_LIST_DATE_ERROR'),
                    };
                },
            },
            mounted: function () {
                var self = this;
                remember();
                window.addEventListener('popstate', this.onPopState);
                this.onDocClick = function (event) {
                    var drop = self.$el && self.$el.querySelector('.media-drop');
                    if (drop && drop.contains(event.target)) {
                        return;
                    }
                    self.menu = '';
                };
                document.addEventListener('click', this.onDocClick);
            },
            beforeUnmount: function () {
                window.removeEventListener('popstate', this.onPopState);
                document.removeEventListener('click', this.onDocClick);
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
                    this.searchError = false;
                    this.dateError = false;
                    this.apply({q: '', from: '', to: '', type: ''});
                    this.$refs.dates.set('', '');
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
                onDates: function (range) {
                    this.dateError = false;
                    this.apply({from: range.from, to: range.to});
                },
                onDatesClear: function () {
                    this.apply({from: '', to: ''});
                },
                toggleType: function () {
                    this.menu = this.menu === 'type' ? '' : 'type';
                },
                pickType: function (key) {
                    this.menu = '';
                    this.apply({type: key});
                },
                onPopState: function () {
                    var next = filterFromUrl();
                    this.searchText = next.q;
                    this.searchError = false;
                    this.dateError = false;
                    this.load(next, false);
                    this.$refs.dates.set(next.from, next.to);
                },
            },
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.mount('#media-list-root');
    });
}());
