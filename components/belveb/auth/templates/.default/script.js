(function () {
    function storageApi() {
        return window.BX
            && BX.Belveb
            && BX.Belveb.AuthConsentStorage
            ? BX.Belveb.AuthConsentStorage
            : null;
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

    function boot() {
        var node = document.getElementById('belveb-auth-data');
        var root = document.getElementById('belveb-auth');
        if (!node || !root || !window.BX || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var store = storageApi();
        if (!store) {
            return;
        }
        var payload = {};
        try {
            payload = JSON.parse(node.textContent || '{}');
        } catch (error) {
            payload = {};
        }
        var agreements = Array.isArray(payload.agreements) ? payload.agreements : [];
        var initial = store.initialUiState(agreements);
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
                        this.persist();
                    },
                },
                master: function () {
                    if (!this.syncingMaster) {
                        this.persist();
                    }
                },
                login: function () {
                    this.queueState();
                },
            },
            methods: {
                persist: function () {
                    var api = storageApi();
                    if (!api) {
                        return;
                    }
                    api.storeUiState(this.master, this.checked, this.agreements);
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
                    this.persist();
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
                        self.persist();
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
                        self.persist();
                        window.location.href = redirect;
                    }).catch(function () {
                        self.pending = false;
                        self.failed = true;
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