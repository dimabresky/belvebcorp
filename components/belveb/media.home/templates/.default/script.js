(function () {
    'use strict';

    var TIMEOUT = 15000;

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
        var dataNode = document.getElementById('media-home-data');
        if (!dataNode) {
            return;
        }
        var payload = JSON.parse(dataNode.textContent);
        var bitrixVue = BX.Vue3.BitrixVue;
        var view = payload.guest ? {status: 'denied', items: []} : (payload.view || {});

        var app = bitrixVue.createApp({
            template: '#media-home',
            data: function () {
                var from = view.from || '';
                var to = view.to || '';

                return {
                    today: payload.today || '',
                    status: view.status || 'error',
                    filtered: Boolean(view.filtered),
                    items: view.items || [],
                    total: view.total || 0,
                    foundWord: view.foundWord || '',
                    authUrl: payload.authUrl || '/auth/',
                    lockIcon: payload.lockIcon || '',
                    enterIcon: payload.enterIcon || '',
                    hot: false,
                    hotTimer: 0,
                    pending: {from: '', to: ''},
                    applied: {from: from, to: to},
                    lastQuery: {from: from, to: to},
                    dateError: false,
                    token: 0,
                    controller: null,
                    timer: 0,
                    swiper: null,
                };
            },
            computed: {
                canApply: function () {
                    if (this.status === 'loading' || this.status === 'error' || !this.pending.from) {
                        return false;
                    }

                    return this.pending.from !== this.applied.from || this.pending.to !== this.applied.to;
                },
                dateLabels: function () {
                    return {
                        label: this.text('BELVEB_MEDIA_HOME_DATE_LABEL'),
                        placeholder: this.text('BELVEB_MEDIA_HOME_DATE_PLACEHOLDER'),
                        from: this.text('BELVEB_MEDIA_HOME_DATE_FROM'),
                        to: this.text('BELVEB_MEDIA_HOME_DATE_TO'),
                        error: this.text('BELVEB_MEDIA_HOME_DATE_ERROR'),
                    };
                },
                swiperKey: function () {
                    return this.applied.from + ':' + this.applied.to + ':' + this.items.length;
                },
            },
            watch: {
                status: function () {
                    this.syncRootBusy();
                },
            },
            mounted: function () {
                this.syncRootBusy();
                this.$nextTick(this.syncSwiper);
            },
            beforeUnmount: function () {
                this.destroySwiper();
                window.clearTimeout(this.timer);
                window.clearTimeout(this.hotTimer);
                if (this.controller) {
                    this.controller.abort();
                }
            },
            methods: {
                text: function (key) {
                    return BX.message(key) || '';
                },
                nudge: function () {
                    var self = this;
                    this.hot = true;
                    window.clearTimeout(this.hotTimer);
                    this.hotTimer = window.setTimeout(function () {
                        self.hot = false;
                    }, 1600);
                },
                syncRootBusy: function () {
                    var root = document.getElementById('media-home-root');
                    if (!root) {
                        return;
                    }
                    if (this.status === 'loading') {
                        root.setAttribute('aria-busy', 'true');
                    } else {
                        root.removeAttribute('aria-busy');
                    }
                },
                queryData: function (query) {
                    var data = {};
                    if (query.from) {
                        data.from = query.from;
                        data.to = query.to || query.from;
                    }

                    return data;
                },
                load: function (query) {
                    if (payload.guest || this.status === 'denied') {
                        return;
                    }
                    var self = this;
                    var next = {from: query.from || '', to: query.to || query.from || ''};
                    var token = ++this.token;
                    if (this.controller) {
                        this.controller.abort();
                    }
                    window.clearTimeout(this.timer);
                    var controller = typeof AbortController === 'function' ? new AbortController() : null;
                    this.controller = controller;
                    this.lastQuery = next;
                    this.status = 'loading';
                    this.destroySwiper();
                    this.timer = window.setTimeout(function () {
                        if (controller) {
                            controller.abort();
                        }
                    }, TIMEOUT);
                    BX.ajax.runComponentAction(payload.component, 'list', {
                        mode: 'class',
                        signedParameters: payload.signed,
                        data: this.queryData(next),
                        signal: controller ? controller.signal : undefined,
                    }).then(function (response) {
                        if (token !== self.token) {
                            return;
                        }
                        window.clearTimeout(self.timer);
                        var data = response && response.data ? response.data : {};
                        self.items = data.items || [];
                        self.total = data.total || 0;
                        self.foundWord = data.foundWord || '';
                        self.filtered = Boolean(data.filtered);
                        self.applied = {from: data.from || '', to: data.to || ''};
                        self.status = 'ready';
                        self.$nextTick(self.syncSwiper);
                    }, function (response) {
                        if (token !== self.token) {
                            return;
                        }
                        window.clearTimeout(self.timer);
                        var code = response && response.errors && response.errors[0] ? response.errors[0].code : '';
                        if (code === 'date') {
                            self.dateError = true;
                            self.status = 'ready';
                            self.$nextTick(self.syncSwiper);

                            return;
                        }
                        self.pending = {from: '', to: ''};
                        if (self.$refs.dates) {
                            self.$refs.dates.set('', '');
                        }
                        self.status = denied(response) ? 'denied' : 'error';
                    });
                },
                apply: function () {
                    if (!this.canApply) {
                        return;
                    }
                    this.load(this.pending);
                },
                retry: function () {
                    this.pending = {from: '', to: ''};
                    this.dateError = false;
                    if (this.$refs.dates) {
                        this.$refs.dates.set('', '');
                    }
                    this.load(this.lastQuery);
                },
                resetFilter: function () {
                    this.pending = {from: '', to: ''};
                    this.dateError = false;
                    if (this.$refs.dates) {
                        this.$refs.dates.set('', '');
                    }
                    this.load({from: '', to: ''});
                },
                onDates: function (range) {
                    this.dateError = false;
                    this.pending = {from: range.from, to: range.to};
                },
                onDatesClear: function () {
                    this.pending = {from: '', to: ''};
                    this.dateError = false;
                    if (this.applied.from) {
                        this.load({from: '', to: ''});
                    }
                },
                syncSwiper: function () {
                    this.destroySwiper();
                    if (this.status !== 'ready' || this.items.length <= 4 || !this.$refs.swiper || typeof Swiper !== 'function') {
                        return;
                    }
                    this.swiper = new Swiper(this.$refs.swiper, {
                        slidesPerView: 1,
                        spaceBetween: 20,
                        breakpoints: {
                            640: {slidesPerView: 2},
                            1024: {slidesPerView: 4},
                        },
                        watchOverflow: true,
                        keyboard: {enabled: true},
                        mousewheel: {forceToAxis: true},
                        a11y: {
                            prevSlideMessage: this.text('BELVEB_MEDIA_HOME_SLIDE_PREV'),
                            nextSlideMessage: this.text('BELVEB_MEDIA_HOME_SLIDE_NEXT'),
                        },
                    });
                },
                destroySwiper: function () {
                    if (this.swiper) {
                        this.swiper.destroy(true, true);
                        this.swiper = null;
                    }
                },
            },
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.mount('#media-home-root');
    });
}());
