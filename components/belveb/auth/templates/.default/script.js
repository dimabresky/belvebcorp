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
        agreements.forEach(function (item, index) {
            checked[item.id] = saved === null ? index > 0 : saved[item.id] === true;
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
                    login: '',
                    password: '',
                    open: true,
                    pending: false,
                    failed: false,
                };
            },
            computed: {
                parent: function () {
                    return this.agreements[0] || null;
                },
                children: function () {
                    return this.agreements.slice(1);
                },
                countLabel: function () {
                    var chosen = this.children.filter(function (item) {
                        return this.checked[item.id] === true;
                    }, this).length;
                    return this.countPattern
                        .replace('#N#', String(chosen))
                        .replace('#M#', String(this.children.length));
                },
            },
            watch: {
                checked: {
                    deep: true,
                    handler: function () {
                        var next = {};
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
                },
            },
            methods: {
                submit: function () {
                    if (this.pending) {
                        return;
                    }
                    var ids = [];
                    if (this.parent && this.checked[this.parent.id] === true) {
                        ids.push(this.parent.id);
                        this.children.forEach(function (item) {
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
