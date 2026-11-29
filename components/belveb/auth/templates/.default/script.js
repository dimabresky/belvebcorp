(function () {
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
                    gate: false,
                    login: '',
                    password: '',
                    open: true,
                    pending: false,
                    failed: false,
                    stateLogin: '',
                    stateTimer: null,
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
                gate: function () {
                    this.store();
                },
                checked: {
                    deep: true,
                    handler: function () {
                        this.store();
                    },
                },
                login: function () {
                    this.queueState();
                },
            },
            methods: {
                store: function () {
                    var next = {gate: this.gate === true};
                    this.agreements.forEach(function (item) {
                        if (this.checked[item.id] === true) {
                            next[item.id] = true;
                        }
                    }, this);
                    try {
                        localStorage.setItem('belveb.auth.consents', JSON.stringify(next));
                    } catch (error) {
                        return;
                    }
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
                        self.gate = data.gate === true;
                        var ids = Array.isArray(data.ids) ? data.ids : [];
                        var checked = {};
                        self.agreements.forEach(function (item) {
                            checked[item.id] = ids.indexOf(item.id) !== -1;
                        });
                        self.checked = checked;
                        self.store();
                    }).catch(function () {
                        return;
                    });
                },
                applyLocal: function () {
                    var stored = null;
                    try {
                        stored = localStorage.getItem('belveb.auth.consents');
                    } catch (error) {
                        stored = null;
                    }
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
                    this.gate = saved.gate === true;
                    var checked = {};
                    this.agreements.forEach(function (item) {
                        checked[item.id] = saved[item.id] === true;
                    });
                    this.checked = checked;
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
                            gate: this.gate === true,
                        },
                    }).then(function (response) {
                        var redirect = response && response.data ? response.data.redirect : '';
                        if (typeof redirect !== 'string' || redirect === '') {
                            self.pending = false;
                            self.failed = true;
                            return;
                        }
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