(function () {
    var COOKIE_NAME = 'belveb_auth_consents';
    var LEGACY_STORAGE = 'belveb.auth.consents';
    var COOKIE_MAX_AGE = 31536000;

    function readCookie(name) {
        var prefix = name + '=';
        var parts = document.cookie.split(';');
        for (var i = 0; i < parts.length; i++) {
            var chunk = parts[i].replace(/^\s+/, '');
            if (chunk.indexOf(prefix) === 0) {
                return decodeURIComponent(chunk.substring(prefix.length));
            }
        }
        return null;
    }

    function writeCookie(name, value) {
        document.cookie = name + '=' + encodeURIComponent(value)
            + '; path=/; max-age=' + String(COOKIE_MAX_AGE)
            + '; samesite=lax';
    }

    function migrateLegacyStorage() {
        var legacy = null;
        try {
            legacy = localStorage.getItem(LEGACY_STORAGE);
        } catch (error) {
            return;
        }
        if (legacy === null) {
            return;
        }
        try {
            if (readCookie(COOKIE_NAME) === null) {
                writeCookie(COOKIE_NAME, legacy);
            }
            localStorage.removeItem(LEGACY_STORAGE);
        } catch (error) {
            return;
        }
    }

    function boot() {
        var node = document.getElementById('belveb-auth-data');
        var root = document.getElementById('belveb-auth');
        if (!node || !root || !window.BX || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var payload = {};
        try {
            payload = JSON.parse(node.textContent || '{}');
        } catch (error) {
            payload = {};
        }
        var agreements = Array.isArray(payload.agreements) ? payload.agreements : [];
        BX.Vue3.BitrixVue.createApp({
            template: '#belveb-auth-form',
            data: function () {
                var checked = {};
                agreements.forEach(function (item) {
                    checked[item.id] = false;
                });
                return {
                    component: payload.component || 'belveb:auth',
                    agreements: agreements,
                    supportEmail: payload.supportEmail || '',
                    backurl: payload.backurl || '/',
                    countPattern: payload.count || '',
                    checked: checked,
                    master: false,
                    login: '',
                    password: '',
                    open: true,
                    pending: false,
                    failed: false,
                    stateLogin: '',
                    stateTimer: null,
                    syncingMaster: false,
                };
            },
            computed: {
                countLabel: function () {
                    var chosen = this.agreements.filter(function (item) {
                        return this.checked[item.id] === true;
                    }, this).length;
                    return this.countPattern
                        .replace('#N#', String(chosen))
                        .replace('#M#', String(this.agreements.length));
                },
            },
            watch: {
                checked: {
                    deep: true,
                    handler: function () {
                        if (!this.syncingMaster) {
                            this.syncMasterFromChildren();
                        }
                        this.store();
                    },
                },
                login: function () {
                    this.queueState();
                },
            },
            methods: {
                store: function () {
                    var next = {master: this.master === true};
                    this.agreements.forEach(function (item) {
                        if (this.checked[item.id] === true) {
                            next[item.id] = true;
                        }
                    }, this);
                    try {
                        writeCookie(COOKIE_NAME, JSON.stringify(next));
                    } catch (error) {
                        return;
                    }
                },
                applyMaster: function () {
                    var on = this.master === true;
                    var self = this;
                    if (on && this.agreements.length > 0) {
                        this.open = true;
                    }
                    self.syncingMaster = true;
                    this.agreements.forEach(function (item) {
                        self.checked[item.id] = on;
                    });
                    self.syncingMaster = false;
                    this.store();
                },
                syncMasterFromChildren: function () {
                    if (this.agreements.length === 0) {
                        this.master = false;
                        return;
                    }
                    this.master = this.agreements.every(function (item) {
                        return this.checked[item.id] === true;
                    }, this);
                },
                queueState: function () {
                    var self = this;
                    if (self.stateTimer) {
                        clearTimeout(self.stateTimer);
                    }
                    self.stateTimer = setTimeout(function () {
                        self.stateTimer = null;
                        self.loadState();
                    }, 300);
                },
                loadState: function () {
                    var login = String(this.login || '').trim();
                    if (login === '' || login === this.stateLogin) {
                        return;
                    }
                    var self = this;
                    BX.ajax.runComponentAction(this.component, 'consentState', {
                        mode: 'class',
                        data: {login: login},
                    }).then(function (response) {
                        var data = response && response.data ? response.data : null;
                        if (!data) {
                            return;
                        }
                        self.stateLogin = login;
                        var ids = Array.isArray(data.ids) ? data.ids : [];
                        var checked = {};
                        self.agreements.forEach(function (item) {
                            checked[item.id] = ids.indexOf(item.id) !== -1;
                        });
                        self.checked = checked;
                        self.syncMasterFromChildren();
                        self.store();
                    }).catch(function () {
                        return;
                    });
                },
                applyLocal: function () {
                    migrateLegacyStorage();
                    var stored = readCookie(COOKIE_NAME);
                    if (stored === null) {
                        return;
                    }
                    var saved = null;
                    try {
                        saved = JSON.parse(stored);
                    } catch (error) {
                        saved = {};
                    }
                    if (!saved || typeof saved !== 'object' || Array.isArray(saved)) {
                        return;
                    }
                    if (this.stateLogin !== '') {
                        return;
                    }
                    var checked = {};
                    this.agreements.forEach(function (item) {
                        checked[item.id] = saved[item.id] === true;
                    });
                    this.checked = checked;
                    if (saved.master === true || saved.gate === true) {
                        this.master = true;
                        this.applyMaster();
                    } else if (saved.master === false || saved.gate === false) {
                        this.master = false;
                        this.applyMaster();
                    } else {
                        this.syncMasterFromChildren();
                    }
                },
                submit: function () {
                    if (this.pending) {
                        return;
                    }
                    var ids = [];
                    this.agreements.forEach(function (item) {
                        if (this.checked[item.id] === true) {
                            ids.push(item.id);
                        }
                    }, this);
                    this.pending = true;
                    this.failed = false;
                    var self = this;
                    BX.ajax.runComponentAction(this.component, 'login', {
                        mode: 'class',
                        data: {
                            login: this.login,
                            password: this.password,
                            agreementIds: ids,
                            backurl: this.backurl,
                        },
                    }).then(function (response) {
                        var redirect = response && response.data ? response.data.redirect : '';
                        if (typeof redirect !== 'string' || redirect === '') {
                            self.pending = false;
                            self.failed = true;
                            return;
                        }
                        self.store();
                        window.location.href = redirect;
                    }).catch(function () {
                        self.pending = false;
                        self.failed = true;
                    });
                },
            },
            mounted: function () {
                this.applyLocal();
            },
        }).mount('#belveb-auth');
    }

    BX.ready(boot);
}());