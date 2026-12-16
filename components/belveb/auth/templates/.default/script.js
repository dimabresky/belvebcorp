(function () {
    function storageApi() {
        return window.BX
            && BX.Belveb
            && BX.Belveb.AuthConsentStorage
            ? BX.Belveb.AuthConsentStorage
            : null;
    }

    function masterFromChecked(agreements, checked) {
        if (!Array.isArray(agreements) || agreements.length === 0) {
            return false;
        }
        return agreements.some(function (item) {
            return checked[item.id] === true;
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
                    checked: initial.checked,
                    hasStoredState: initial.hasStoredState === true,
                    userTouched: false,
                    login: '',
                    password: '',
                    pending: false,
                    failed: false,
                    stateLogin: '',
                    stateRequestSeq: 0,
                    stateTimer: null,
                    syncingFromServer: false,
                    checksEpoch: 0,
                };
            },
            watch: {
                checked: {
                    deep: true,
                    handler: function () {
                        if (this.syncingFromServer) {
                            return;
                        }
                        this.checksEpoch += 1;
                        this.userTouched = true;
                        this.persist();
                    },
                },
                login: function () {
                    if (String(this.login || '').trim() === '') {
                        this.stateRequestSeq += 1;
                        this.stateLogin = '';
                    }
                    this.queueState();
                },
            },
            methods: {
                onTermsClick: function () {
                    /* placeholder link — modal/terms TBD */
                },
                toggleConsent: function (id) {
                    this.checked[id] = !this.checked[id];
                },
                persist: function () {
                    if (!this.userTouched) {
                        return;
                    }
                    var api = storageApi();
                    if (!api) {
                        return;
                    }
                    api.storeUiState(
                        masterFromChecked(this.agreements, this.checked),
                        this.checked,
                        this.agreements,
                    );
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
                    if (store.shouldLoadServerConsentUi(this.hasStoredState, this.userTouched)) {
                        var login = String(this.login || '').trim();
                        if (login === '' || login === this.stateLogin) {
                            return;
                        }
                        var self = this;
                        var seq = self.stateRequestSeq + 1;
                        self.stateRequestSeq = seq;
                        BX.ajax.runComponentAction(this.component, 'consentState', {
                            mode: 'class',
                            data: {login: login},
                        }).then(function (response) {
                            if (epoch !== self.checksEpoch) {
                                return;
                            }
                            if (seq !== self.stateRequestSeq) {
                                return;
                            }
                            var currentLogin = String(self.login || '').trim();
                            if (currentLogin === '' || currentLogin !== login) {
                                return;
                            }
                            if (!store.shouldLoadServerConsentUi(self.hasStoredState, self.userTouched)) {
                                return;
                            }
                            var data = response && response.data ? response.data : null;
                            if (!data) {
                                return;
                            }
                            self.stateLogin = login;
                            var checked = store.checkedFromServerIds(
                                self.agreements,
                                store.serverConsentIds(data),
                            );
                            self.syncingFromServer = true;
                            self.checked = checked;
                            self.syncingFromServer = false;
                        }).catch(function () {
                            return;
                        });
                    }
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
                        self.userTouched = true;
                        self.persist();
                        window.location.href = redirect;
                    }).catch(function () {
                        self.pending = false;
                        self.failed = true;
                    });
                },
            },
        }).mount('#belveb-auth');
    }

    BX.ready(boot);
}());