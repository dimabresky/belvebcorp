(function () {
    'use strict';

    BX.namespace('BX.Belveb.AbsentManagers');

    var DEBOUNCE_MS = 300;
    var TIMEOUT_MS = 15000;

    function message(key) {
        return BX.message(key) || '';
    }

    function plain(value) {
        return JSON.parse(JSON.stringify(value));
    }

    function pad(value) {
        return value < 10 ? '0' + value : String(value);
    }

    function isoFromDate(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    }

    function displayFromIso(iso) {
        var parts = String(iso || '').split('-');
        if (parts.length !== 3 || parts[0].length !== 4) {
            return '';
        }
        return parts[2] + '.' + parts[1] + '.' + parts[0];
    }

    function urlFor(filter) {
        var params = new URLSearchParams();
        params.set('period', filter.period === 'week' ? 'week' : 'today');
        if (filter.date) {
            params.set('date', filter.date);
        }
        if (filter.q) {
            params.set('q', filter.q);
        }
        return location.pathname + '?' + params.toString();
    }

    function here() {
        return location.pathname + location.search;
    }

    function filterOf(payload) {
        var filter = payload && payload.filter ? payload.filter : {};
        return {
            period: filter.period === 'week' ? 'week' : 'today',
            date: String(filter.date || ''),
            q: String(filter.q || '').slice(0, 100),
        };
    }

    function fromLocation(fallbackDate) {
        var params = new URLSearchParams(location.search);
        return {
            period: params.get('period') === 'week' ? 'week' : 'today',
            date: params.get('date') || fallbackDate || '',
            q: String(params.get('q') || '').slice(0, 100),
        };
    }

    function run(action, data, signed) {
        return new Promise(function (resolve, reject) {
            var settled = false;
            var timer = setTimeout(function () {
                if (settled) {
                    return;
                }
                settled = true;
                reject({timeout: true});
            }, TIMEOUT_MS);
            BX.ajax.runComponentAction('belveb:absent.managers', action, {
                mode: 'class',
                signedParameters: signed,
                data: data || {},
            }).then(function (response) {
                if (settled) {
                    return;
                }
                settled = true;
                clearTimeout(timer);
                resolve(response && response.data ? response.data : {});
            }, function (response) {
                if (settled) {
                    return;
                }
                settled = true;
                clearTimeout(timer);
                reject(response || {});
            });
        });
    }

    var textMixin = {
        methods: {
            text: function (key) {
                return message(key);
            },
        },
    };

    BX.Belveb.AbsentManagers.create = function (payload) {
        var signed = payload.signed || '';
        var initial = filterOf(payload);

        return {
            app: {
                mixins: [textMixin],
                data: function () {
                    return {
                        filter: initial,
                        items: [],
                        total: 0,
                        status: 'loading',
                        openId: 0,
                        seq: 0,
                        pending: plain(initial),
                        timer: 0,
                        images: payload.images || '',
                        searchIcon: payload.searchIcon || '',
                        calendarIcon: payload.calendarIcon || '',
                        signed: signed,
                    };
                },
                computed: {
                    showCount: function () {
                        return this.status === 'ready' && this.filter.q !== '';
                    },
                },
                methods: {
                    remember: function (filter) {
                        var next = plain(filter);
                        history.replaceState({absent: next}, '', urlFor(next));
                    },
                    load: function (filter) {
                        var seq = ++this.seq;
                        var self = this;
                        var sent = plain(filter);
                        this.pending = sent;
                        this.status = 'loading';
                        this.openId = 0;
                        return run('list', {
                            period: sent.period,
                            date: sent.date,
                            q: sent.q,
                        }, this.signed).then(function (data) {
                            if (seq !== self.seq) {
                                return;
                            }
                            self.items = Array.isArray(data.items) ? data.items : [];
                            self.total = Number(data.total) || 0;
                            self.filter = {
                                period: data.period === 'week' ? 'week' : 'today',
                                date: String(data.date || sent.date),
                                q: String(data.q != null ? data.q : sent.q).slice(0, 100),
                            };
                            self.status = 'ready';
                            self.remember(self.filter);
                        }, function () {
                            if (seq !== self.seq) {
                                return;
                            }
                            self.status = 'error';
                        });
                    },
                    commit: function (push) {
                        clearTimeout(this.timer);
                        var filter = plain(this.filter);
                        var url = urlFor(filter);
                        if (push && url !== here()) {
                            history.pushState({absent: plain(filter)}, '', url);
                        }
                        this.load(filter);
                    },
                    setPeriod: function (period) {
                        var next = period === 'week' ? 'week' : 'today';
                        if (next === this.filter.period) {
                            return;
                        }
                        this.filter.period = next;
                        this.commit(true);
                    },
                    setQuery: function (value) {
                        var next = String(value || '').slice(0, 100);
                        if (next === this.filter.q) {
                            return;
                        }
                        this.filter.q = next;
                        var self = this;
                        clearTimeout(this.timer);
                        this.timer = setTimeout(function () {
                            self.commit(true);
                        }, DEBOUNCE_MS);
                    },
                    setDate: function (iso) {
                        if (!iso || iso === this.filter.date) {
                            return;
                        }
                        this.filter.date = iso;
                        this.commit(true);
                    },
                    resetQuery: function () {
                        if (!this.filter.q) {
                            return;
                        }
                        this.filter.q = '';
                        this.commit(true);
                    },
                    retry: function () {
                        this.load(this.pending || this.filter);
                    },
                    toggle: function (id) {
                        var next = Number(id) || 0;
                        this.openId = this.openId === next ? 0 : next;
                    },
                    onPopState: function () {
                        clearTimeout(this.timer);
                        var filter = fromLocation(this.filter.date);
                        this.filter = filter;
                        this.load(filter);
                    },
                },
                mounted: function () {
                    this.remember(this.filter);
                    window.addEventListener('popstate', this.onPopState);
                    this.load(this.filter);
                },
                beforeUnmount: function () {
                    clearTimeout(this.timer);
                    window.removeEventListener('popstate', this.onPopState);
                },
                template: '#absent-page',
            },
            register: function (app) {
                app.component('absent-toolbar', {
                    mixins: [textMixin],
                    props: {
                        period: {type: String, default: 'today'},
                        query: {type: String, default: ''},
                        date: {type: String, default: ''},
                        searchIcon: {type: String, default: ''},
                        calendarIcon: {type: String, default: ''},
                    },
                    emits: ['period', 'input', 'date'],
                    data: function () {
                        return {picker: null, onPicked: null};
                    },
                    watch: {
                        date: function (value) {
                            this.applyDate(value);
                        },
                    },
                    methods: {
                        applyDate: function (iso) {
                            if (!this.picker || !iso) {
                                return;
                            }
                            var shown = displayFromIso(iso);
                            if (!shown || this.$refs.dateInput.value === shown) {
                                return;
                            }
                            this.picker.setDate(shown, {autohide: false});
                        },
                    },
                    mounted: function () {
                        var input = this.$refs.dateInput;
                        if (!input || typeof Datepicker !== 'function') {
                            if (input) {
                                input.value = displayFromIso(this.date);
                            }
                            return;
                        }
                        var self = this;
                        this.picker = new Datepicker(input, {
                            language: 'ru',
                            format: 'dd.mm.yyyy',
                            autohide: true,
                            weekStart: 1,
                            todayHighlight: true,
                            container: input.parentElement,
                        });
                        this.onPicked = function (event) {
                            var date = event.detail && event.detail.date;
                            if (!date) {
                                return;
                            }
                            var iso = isoFromDate(date);
                            if (iso === self.date) {
                                return;
                            }
                            self.$emit('date', iso);
                        };
                        input.addEventListener('changeDate', this.onPicked);
                        this.applyDate(this.date);
                    },
                    beforeUnmount: function () {
                        if (this.onPicked && this.$refs.dateInput) {
                            this.$refs.dateInput.removeEventListener('changeDate', this.onPicked);
                        }
                        if (this.picker && typeof this.picker.destroy === 'function') {
                            this.picker.destroy();
                        }
                    },
                    template: '#absent-toolbar',
                });
                app.component('absent-card', {
                    mixins: [textMixin],
                    props: {
                        item: {type: Object, default: function () { return {}; }},
                        open: {type: Boolean, default: false},
                        images: {type: String, default: ''},
                        calendarIcon: {type: String, default: ''},
                    },
                    emits: ['toggle'],
                    methods: {
                        onPanelEnter: function (el) {
                            el.style.height = '0px';
                            el.offsetHeight;
                            el.style.height = el.scrollHeight + 'px';
                        },
                        onPanelAfter: function (el) {
                            el.style.height = '';
                        },
                        onPanelLeave: function (el) {
                            el.style.height = el.scrollHeight + 'px';
                            el.offsetHeight;
                            el.style.height = '0px';
                        },
                    },
                    computed: {
                        person: function () {
                            return this.item.person || {};
                        },
                        typeIcon: function () {
                            var type = this.item.type;
                            if (type !== 'vacation' && type !== 'trip' && type !== 'training' && type !== 'sick') {
                                type = 'other';
                            }
                            return 'icon-' + type + '.svg';
                        },
                    },
                    template: '#absent-card',
                });
                app.component('absent-skeleton', {
                    template: '#absent-skeleton',
                });
                app.component('absent-states', {
                    mixins: [textMixin],
                    props: {
                        status: {type: String, default: 'empty'},
                        images: {type: String, default: ''},
                    },
                    emits: ['reset', 'retry'],
                    computed: {
                        icon: function () {
                            if (this.status === 'error') {
                                return 'icon-error.svg';
                            }
                            if (this.status === 'none') {
                                return 'icon-none.svg';
                            }
                            return 'icon-empty.svg';
                        },
                        title: function () {
                            if (this.status === 'error') {
                                return message('BELVEB_ABSENT_ERROR_TITLE');
                            }
                            if (this.status === 'none') {
                                return message('BELVEB_ABSENT_NONE_TITLE');
                            }
                            return message('BELVEB_ABSENT_EMPTY_TITLE');
                        },
                        caption: function () {
                            if (this.status === 'error') {
                                return message('BELVEB_ABSENT_ERROR_TEXT');
                            }
                            if (this.status === 'none') {
                                return message('BELVEB_ABSENT_NONE_TEXT');
                            }
                            return message('BELVEB_ABSENT_EMPTY_TEXT');
                        },
                    },
                    template: '#absent-states',
                });
            },
        };
    };

    BX.ready(function () {
        var node = document.getElementById('absent-data');
        var root = document.getElementById('absent-root');
        if (!node || !root || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var payload = {};
        try {
            payload = JSON.parse(node.textContent || '{}');
        } catch (error) {
            return;
        }
        var created = BX.Belveb.AbsentManagers.create(payload);
        var bitrixVue = BX.Vue3.BitrixVue;
        var vueApp = bitrixVue.createApp(created.app);
        Object.keys(bitrixVue.components).forEach(function (name) {
            vueApp.component(name, bitrixVue.getMutableComponent(name));
        });
        created.register(vueApp);
        vueApp.mount('#absent-root');
    });
})();
