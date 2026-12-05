(function () {
    'use strict';

    var TIMEOUT = 10000;
    var DEBOUNCE_MS = 400;

    function denied(response) {
        var status = response && response.status;
        if (status === 401 || status === 403) {
            return true;
        }
        var xhr = response && (response.xhr || response.request);
        var http = xhr && xhr.status;
        if (http === 401 || http === 403) {
            return true;
        }
        var errors = (response && response.errors) || [];
        var code = errors[0] ? String(errors[0].code || '') : '';

        return code === 'invalid_authentication' || code === 'forbidden';
    }

    function phrase(key, fallback) {
        var value = window.BX && BX.message ? BX.message(key) : '';

        return value || fallback;
    }

    function showStaticError(root) {
        var cards = root.querySelector('.belveb-home-departments__cards');
        if (!cards) {
            return;
        }
        var box = document.createElement('div');
        box.className = 'belveb-home-departments__error';
        box.setAttribute('role', 'alert');
        var iconWrap = document.createElement('span');
        iconWrap.className = 'belveb-home-departments__error-icon';
        var icon = document.createElement('img');
        icon.src = '/local/components/belveb/media.home/templates/.default/images/icon-error.svg';
        icon.width = 30;
        icon.height = 30;
        icon.alt = '';
        iconWrap.appendChild(icon);
        var title = document.createElement('p');
        title.className = 'belveb-home-departments__error-title';
        title.textContent = phrase('BELVEB_DEPARTMENTS_HOME_ERROR_TITLE', 'Не удалось загрузить');
        var text = document.createElement('p');
        text.className = 'belveb-home-departments__error-text';
        text.textContent = phrase('BELVEB_DEPARTMENTS_HOME_ERROR_TEXT', 'Проверьте соединение и попробуйте снова');
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'belveb-home-departments__retry';
        button.textContent = phrase('BELVEB_DEPARTMENTS_HOME_RETRY', 'Обновить');
        button.addEventListener('click', function () {
            window.location.reload();
        });
        box.appendChild(iconWrap);
        box.appendChild(title);
        box.appendChild(text);
        box.appendChild(button);
        cards.replaceWith(box);
        root.removeAttribute('aria-busy');
        var form = root.querySelector('.belveb-home-departments__search');
        if (form) {
            form.classList.add('is-off');
            form.querySelectorAll('input, button').forEach(function (field) {
                field.disabled = true;
            });
        }
    }

    BX.ready(function () {
        var dataNode = document.getElementById('departments-home-data');
        var root = document.getElementById('departments-home-root');
        var payload = null;
        if (dataNode) {
            try {
                payload = JSON.parse(dataNode.textContent);
            } catch (error) {
                payload = null;
            }
        }
        if (!payload || !window.BX || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            if (root && !root.querySelector('.belveb-home-departments__plate')) {
                showStaticError(root);
            }
            return;
        }
        var app = BX.Vue3.BitrixVue.createApp({
            template: '#departments-home',
            data: function () {
                return {
                    status: payload.guest ? 'denied' : 'loading',
                    items: [],
                    defaultItems: [],
                    q: '',
                    loadedQuery: null,
                    hot: false,
                    spinning: false,
                    pendingNavigate: false,
                    listUrl: payload.listUrl || '/departments/',
                    authUrl: payload.authUrl || '/auth/',
                    icons: payload.icons || [],
                    lockIcon: payload.lockIcon || '',
                    enterIcon: payload.enterIcon || '',
                    errorIcon: payload.errorIcon || '',
                    token: 0,
                    controller: null,
                    timer: 0,
                    searchTimer: 0,
                    hotTimer: 0,
                    loadingQuery: null,
                    alive: true,
                };
            },
            computed: {
                searchOff: function () {
                    return this.status !== 'ready';
                },
                showCatalogEmpty: function () {
                    return this.status === 'ready' && !this.items.length && !this.q && this.loadedQuery === '';
                },
                showSearchEmpty: function () {
                    return this.status === 'ready' && !this.items.length && !!this.q && this.loadedQuery === this.q;
                },
            },
            mounted: function () {
                var self = this;
                this.onOnline = function () {
                    if (self.status === 'error') {
                        self.load(self.q);
                    }
                };
                window.addEventListener('online', this.onOnline);
                if (!payload.guest) {
                    this.load('');
                }
            },
            beforeUnmount: function () {
                this.alive = false;
                window.clearTimeout(this.timer);
                window.clearTimeout(this.searchTimer);
                window.clearTimeout(this.hotTimer);
                window.removeEventListener('online', this.onOnline);
                if (this.controller) {
                    this.controller.abort();
                }
            },
            methods: {
                text: function (key) {
                    return BX.message(key) || '';
                },
                mapItems: function (rows) {
                    var self = this;

                    return rows.map(function (item, index) {
                        var icon = self.icons.length ? self.icons[index % self.icons.length] : null;

                        return {
                            id: item.id,
                            name: item.name || '',
                            url: item.url || '',
                            count: item.count || '',
                            icon: icon,
                        };
                    });
                },
                applies: function (token, needle) {
                    return this.alive && token === this.token && needle === this.q;
                },
                invalidateInFlight: function () {
                    this.token++;
                    window.clearTimeout(this.timer);
                    if (this.controller) {
                        this.controller.abort();
                        this.controller = null;
                    }
                    this.loadingQuery = null;
                },
                clear: function () {
                    this.q = '';
                    this.pendingNavigate = false;
                    window.clearTimeout(this.searchTimer);
                    this.invalidateInFlight();
                    if (this.defaultItems.length) {
                        this.items = this.defaultItems.slice();
                        this.loadedQuery = '';
                    }
                    this.load('');
                    if (this.$refs.query) {
                        this.$refs.query.focus();
                    }
                },
                onSubmit: function () {
                    if (this.searchOff) {
                        return;
                    }
                    this.pendingNavigate = true;
                    window.clearTimeout(this.searchTimer);
                    this.load(this.q);
                },
                onSearch: function (value) {
                    var self = this;
                    this.q = value;
                    this.pendingNavigate = false;
                    window.clearTimeout(this.searchTimer);
                    this.invalidateInFlight();
                    this.searchTimer = window.setTimeout(function () {
                        self.load(value);
                    }, DEBOUNCE_MS);
                },
                nudge: function () {
                    var self = this;
                    this.hot = true;
                    window.clearTimeout(this.hotTimer);
                    this.hotTimer = window.setTimeout(function () {
                        self.hot = false;
                    }, 1600);
                },
                retry: function () {
                    if (this.status === 'loading') {
                        return;
                    }
                    this.spinning = true;
                    this.pendingNavigate = false;
                    this.load(this.q);
                },
                load: function (query) {
                    var self = this;
                    var needle = typeof query === 'string' ? query : this.q;
                    var token = ++this.token;
                    if (this.controller) {
                        this.controller.abort();
                    }
                    window.clearTimeout(this.timer);
                    var controller = typeof AbortController === 'function' ? new AbortController() : null;
                    this.controller = controller;
                    this.loadingQuery = needle;
                    if (this.status === 'error') {
                        this.status = 'loading';
                        this.spinning = true;
                    } else if (needle === '' && this.status !== 'ready') {
                        this.status = 'loading';
                    }
                    this.timer = window.setTimeout(function () {
                        if (!self.applies(token, needle)) {
                            return;
                        }
                        self.token++;
                        if (controller) {
                            controller.abort();
                        }
                        self.spinning = false;
                        self.pendingNavigate = false;
                        self.loadingQuery = null;
                        self.status = 'error';
                    }, TIMEOUT);
                    BX.ajax.runComponentAction(payload.component, 'list', {
                        mode: 'class',
                        signedParameters: payload.signed,
                        data: {q: needle},
                        signal: controller ? controller.signal : undefined,
                    }).then(function (response) {
                        if (!self.applies(token, needle)) {
                            return;
                        }
                        window.clearTimeout(self.timer);
                        self.spinning = false;
                        self.loadingQuery = null;
                        var data = response && response.data ? response.data : null;
                        var rows = data && Array.isArray(data.items) ? data.items : null;
                        if (!rows) {
                            self.pendingNavigate = false;
                            self.status = 'error';

                            return;
                        }
                        var mapped = self.mapItems(rows);
                        self.items = mapped;
                        self.loadedQuery = needle;
                        if (needle === '') {
                            self.defaultItems = mapped.slice();
                        }
                        self.status = 'ready';
                        if (self.pendingNavigate && mapped.length === 1) {
                            self.pendingNavigate = false;
                            var url = mapped[0].url;
                            if (url) {
                                window.location.assign(url);
                            }
                        } else {
                            self.pendingNavigate = false;
                        }
                    }, function (response) {
                        if (!self.applies(token, needle)) {
                            return;
                        }
                        if (controller && controller.signal && controller.signal.aborted) {
                            return;
                        }
                        window.clearTimeout(self.timer);
                        self.spinning = false;
                        self.pendingNavigate = false;
                        self.loadingQuery = null;
                        self.status = denied(response) ? 'denied' : 'error';
                    });
                },
            },
        });
        app.mount('#departments-home-root');
    });
}());