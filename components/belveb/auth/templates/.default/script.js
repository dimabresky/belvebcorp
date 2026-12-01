(function () {
    var COOKIE_NAME = 'belveb_auth_consents';
    var LEGACY_STORAGE = 'belveb.auth.consents';
    var COOKIE_MAX_AGE = 31536000;

    function idKey(id) {
        return String(id);
    }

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

    function parseSaved(raw) {
        if (raw === null) {
            return null;
        }
        try {
            var saved = JSON.parse(raw);
            if (!saved || typeof saved !== 'object' || Array.isArray(saved)) {
                return null;
            }
            return saved;
        } catch (error) {
            return null;
        }
    }

    function idsMatch(list, id) {
        var target = Number(id);
        if (!Number.isFinite(target)) {
            return false;
        }
        return list.some(function (item) {
            return Number(item) === target;
        });
    }

    function isChecked(saved, id) {
        if (!saved) {
            return false;
        }
        return saved[id] === true || saved[idKey(id)] === true || saved[String(id)] === true;
    }

    function initialUiState(agreements) {
        migrateLegacyStorage();
        var checked = {};
        agreements.forEach(function (item) {
            checked[item.id] = false;
        });
        var master = false;
        var saved = parseSaved(readCookie(COOKIE_NAME));
        if (saved !== null) {
            agreements.forEach(function (item) {
                checked[item.id] = isChecked(saved, item.id);
            });
            if (saved.master === true || saved.gate === true) {
                master = true;
            } else if (saved.master === false || saved.gate === false) {
                master = false;
            } else {
                master = agreements.length > 0 && agreements.every(function (item) {
                    return checked[item.id] === true;
                });
            }
        }
        return {
            checked: checked,
            master: master,
        };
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
        var initial = initialUiState(agreements);
        BX.Vue3.BitrixVue.createApp({
            template: '#belveb-auth-form',
            data: function () {
                return {
                    component: payload.component || 'belveb:auth',
                    agreements: agreements,
                    supportEmail: payload.supportEmail || '',
                    backurl: payload.backurl || '/',
                    countPattern: payload.count || '',
                    checked: initial.checked,
                    master: initial.master,
                    login: '',
                    password: '',
                    open: true,
                    pending: false,
                    failed: false,
                    failureText: '',
                    stateLogin: '',
                    stateTimer: null,
                    syncingMaster: false,
                    checksEpoch: 0,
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
                            this.checksEpoch += 1;
                            this.syncMasterFromChildren();
                        }
                        this.store();
                    },
                },
                master: function () {
                    if (!this.syncingMaster) {
                        this.store();
                    }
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
                            next[idKey(item.id)] = true;
                        }
                    }, this);
                    try {
                        writeCookie(COOKIE_NAME, JSON.stringify(next));
                    } catch (error) {
                        return;
                    }
                },
                applyMaster: function () {
                    this.checksEpoch += 1;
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
                    var epoch = self.checksEpoch;
                    if (self.stateTimer) {
                        clearTimeout(self.stateTimer);
                    }
                    self.stateTimer = setTimeout(function () {
                        self.stateTimer = null;
                        if (epoch !== self.checksEpoch) {
                            return;
                        }
                        self.loadState(epoch);
                    }, 300);
                },
                loadState: function (epoch) {
                    var login = String(this.login || '').trim();
                    if (login === '' || login === this.stateLogin) {
                        return;
                    }
                    var self = this;
                    BX.ajax.runComponentAction(this.component, 'consentState', {
                        mode: 'class',
                        data: {login: login},
                    }).then(function (response) {
                        if (epoch !== self.checksEpoch) {
                            return;
                        }
                        var data = response && response.data ? response.data : null;
                        if (!data) {
                            return;
                        }
                        self.stateLogin = login;
                        var ids = Array.isArray(data.ids) ? data.ids : [];
                        var checked = {};
                        self.agreements.forEach(function (item) {
                            checked[item.id] = idsMatch(ids, item.id);
                        });
                        self.syncingMaster = true;
                        self.checked = checked;
                        self.syncMasterFromChildren();
                        self.syncingMaster = false;
                        self.store();
                    }).catch(function () {
                        return;
                    });
                },
                submit: function () {
                    if (this.pending) {
                        return;
                    }
                    var ids = [];
                    this.agreements.forEach(function (item) {
                        if (this.checked[item.id] === true) {
                            ids.push(Number(item.id));
                        }
                    }, this);
                    this.pending = true;
                    this.failed = false;
                    this.failureText = '';
                    var self = this;
                    var data = {
                        login: this.login,
                        password: this.password,
                        backurl: this.backurl,
                        agreementIds: ids,
                        agreementIdsPosted: 'Y',
                    };
                    BX.ajax.runComponentAction(this.component, 'login', {
                        mode: 'class',
                        data: data,
                    }).then(function (response) {
                        var redirect = response && response.data ? response.data.redirect : '';
                        if (typeof redirect !== 'string' || redirect === '') {
                            self.pending = false;
                            self.failed = true;
                            return;
                        }
                        self.store();
                        window.location.href = redirect;
                    }).catch(function (response) {
                        self.pending = false;
                        self.failed = true;
                        var errors = response && response.errors;
                        var message = errors && errors[0] && errors[0].message ? String(errors[0].message) : '';
                        self.failureText = message.indexOf(' [') !== -1 ? message : '';
                    });
                },
            },
            mounted: function () {
                return;
            },
        }).mount('#belveb-auth');
    }

    BX.ready(boot);
}());