(function () {
    'use strict';

    var TIMEOUT = 10000;

    function fold(value) {
        return String(value || '').replace(/ё/g, 'е').toLocaleLowerCase('ru');
    }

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

    BX.ready(function () {
        var dataNode = document.getElementById('departments-home-data');
        if (!dataNode || !window.BX || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var payload = JSON.parse(dataNode.textContent);
        var app = BX.Vue3.BitrixVue.createApp({
            template: '#departments-home',
            data: function () {
                return {
                    status: payload.guest ? 'denied' : 'loading',
                    items: [],
                    q: '',
                    hot: false,
                    spinning: false,
                    listUrl: payload.listUrl || '/departments/',
                    authUrl: payload.authUrl || '/auth/',
                    icons: payload.icons || [],
                    lockIcon: payload.lockIcon || '',
                    enterIcon: payload.enterIcon || '',
                    errorIcon: payload.errorIcon || '',
                    token: 0,
                    controller: null,
                    timer: 0,
                    hotTimer: 0,
                    alive: true,
                };
            },
            computed: {
                searchOff: function () {
                    return this.status !== 'ready';
                },
                filtered: function () {
                    var needle = fold(this.q).trim();
                    if (!needle) {
                        return this.items;
                    }

                    return this.items.filter(function (item) {
                        return fold(item.name).indexOf(needle) !== -1;
                    });
                },
            },
            mounted: function () {
                var self = this;
                this.onOnline = function () {
                    if (self.status === 'error') {
                        self.load();
                    }
                };
                window.addEventListener('online', this.onOnline);
                if (!payload.guest) {
                    this.load();
                }
            },
            beforeUnmount: function () {
                this.alive = false;
                window.clearTimeout(this.timer);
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
                clear: function () {
                    this.q = '';
                    if (this.$refs.query) {
                        this.$refs.query.focus();
                    }
                },
                openSingle: function () {
                    if (this.searchOff || this.filtered.length !== 1) {
                        return;
                    }
                    var url = this.filtered[0].url;
                    if (url) {
                        window.location.assign(url);
                    }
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
                    this.spinning = true;
                    this.load();
                },
                load: function () {
                    var self = this;
                    var token = ++this.token;
                    if (this.controller) {
                        this.controller.abort();
                    }
                    window.clearTimeout(this.timer);
                    var controller = typeof AbortController === 'function' ? new AbortController() : null;
                    this.controller = controller;
                    this.status = 'loading';
                    this.timer = window.setTimeout(function () {
                        if (token !== self.token || !self.alive) {
                            return;
                        }
                        self.token++;
                        if (controller) {
                            controller.abort();
                        }
                        self.spinning = false;
                        self.status = 'error';
                    }, TIMEOUT);
                    BX.ajax.runComponentAction(payload.component, 'list', {
                        mode: 'class',
                        signedParameters: payload.signed,
                        data: {},
                        signal: controller ? controller.signal : undefined,
                    }).then(function (response) {
                        if (token !== self.token || !self.alive) {
                            return;
                        }
                        window.clearTimeout(self.timer);
                        self.spinning = false;
                        var data = response && response.data ? response.data : null;
                        var rows = data && Array.isArray(data.items) ? data.items : null;
                        if (!rows) {
                            self.status = 'error';

                            return;
                        }
                        self.items = rows.map(function (item, index) {
                            var icon = self.icons.length ? self.icons[index % self.icons.length] : null;

                            return {
                                id: item.id,
                                name: item.name || '',
                                url: item.url || '',
                                count: item.count || '',
                                icon: icon,
                            };
                        });
                        self.status = 'ready';
                    }, function (response) {
                        if (token !== self.token || !self.alive) {
                            return;
                        }
                        window.clearTimeout(self.timer);
                        self.spinning = false;
                        self.status = denied(response) ? 'denied' : 'error';
                    });
                },
            },
        });
        app.mount('#departments-home-root');
    });
}());
