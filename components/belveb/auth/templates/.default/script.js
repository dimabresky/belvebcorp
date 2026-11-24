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
        var stored = null;
        try {
            stored = localStorage.getItem('belveb.auth.consents');
        } catch (error) {
            stored = null;
        }
        var saved = null;
        if (stored !== null) {
            try {
                saved = JSON.parse(stored);
            } catch (error) {
                saved = {};
            }
            if (!saved || typeof saved !== 'object' || Array.isArray(saved)) {
                saved = {};
            }
        }
        var agreements = Array.isArray(payload.agreements) ? payload.agreements : [];
        var checked = {};
        agreements.forEach(function (item) {
            checked[item.id] = saved === null ? true : saved[item.id] === true;
        });
        BX.Vue3.BitrixVue.createApp({
            template: '#belveb-auth-form',
            data: function () {
                return {
                    component: payload.component || 'belveb:auth',
                    agreements: agreements,
                    supportEmail: payload.supportEmail || '',
                    backurl: payload.backurl || '/',
                    countPattern: payload.count || '',
                    checked: checked,
                    gate: saved !== null && saved.gate === true,
                    login: '',
                    password: '',
                    open: true,
                    pending: false,
                    failed: false,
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
            },
            methods: {
                store: function () {
                    var next = { gate: this.gate === true };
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
                submit: function () {
                    if (this.pending) {
                        return;
                    }
                    var ids = [];
                    if (this.gate === true) {
                        this.agreements.forEach(function (item) {
                            if (this.checked[item.id] === true) {
                                ids.push(item.id);
                            }
                        }, this);
                    }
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
        }).mount('#belveb-auth');
    }

    BX.ready(boot);
}());
