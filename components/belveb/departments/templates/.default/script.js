(function () {
    'use strict';

    BX.namespace('BX.Belveb.Departments');

    var DEBOUNCE_MS = 400;
    var TIMEOUT_MS = 15000;

    function message(key) {
        return BX.message(key) || '';
    }

    function toast(kind, text) {
        if (text && window.BX && BX.BelvebToast && typeof BX.BelvebToast.show === 'function') {
            BX.BelvebToast.show(kind, text);
        }
    }

    function firstError(result) {
        var errors = (result && result.errors) || [];
        if (errors[0]) {
            return String(errors[0].message || '');
        }
        return '';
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
            BX.ajax.runComponentAction('belveb:departments', action, {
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

    function tabOf(value) {
        return value === 'employees' || value === 'documents' ? value : 'info';
    }

    function departmentTabs(item, employees, documents) {
        var codes = [];
        if (item && ((item.heads && item.heads.length) || item.descriptionHtml || item.location)) {
            codes.push('info');
        }
        if (employees && employees.length) {
            codes.push('employees');
        }
        if (documents && documents.length) {
            codes.push('documents');
        }
        return codes;
    }

    function pickTab(value, codes) {
        value = tabOf(value);
        if (codes.indexOf(value) !== -1) {
            return value;
        }
        return codes[0] || 'info';
    }

    function locationTab() {
        return tabOf(new URLSearchParams(location.search).get('tab'));
    }

    function groupOf(value) {
        value = String(value || '');
        return /^[a-z0-9-]{1,100}$/.test(value) ? value : '';
    }

    function plain(route) {
        return JSON.parse(JSON.stringify(route));
    }

    function landingRoute(group, q) {
        return {
            view: 'landing',
            section: '',
            key: '',
            tab: 'info',
            group: group || '',
            q: q || '',
            path: '/departments/',
        };
    }

    function detailRoute(url, tab) {
        var match = String(url || '').match(/\/departments\/([^/]+)\/([^/]+)\/?$/);
        return {
            view: 'detail',
            section: match ? decodeURIComponent(match[1]) : '',
            key: match ? decodeURIComponent(match[2]) : '',
            tab: tabOf(tab),
            group: '',
            q: '',
            path: String(url || ''),
        };
    }

    function parseLocation() {
        var params = new URLSearchParams(location.search);
        var match = location.pathname.match(/\/departments\/([^/]+)\/([^/]+)\/?$/);
        if (match) {
            return detailRoute(location.pathname, params.get('tab'));
        }
        var code = params.get('code') || '';
        if (code) {
            var route = detailRoute('/departments/' + (params.get('section') || 's') + '/' + code + '/', params.get('tab'));
            route.section = params.get('section') || '';
            route.key = code;
            route.path = location.pathname + location.search;
            return route;
        }
        return landingRoute(groupOf(params.get('group')), params.get('q') || '');
    }

    function urlFor(route) {
        var params = new URLSearchParams();
        if (route.view === 'detail') {
            var path = route.path || '/departments/';
            var base = path.split('?')[0];
            if (route.tab && route.tab !== 'info') {
                params.set('tab', route.tab);
            }
            var detailQuery = params.toString();
            return base + (detailQuery ? '?' + detailQuery : '');
        }
        if (route.group) {
            params.set('group', route.group);
        }
        if (route.q) {
            params.set('q', route.q);
        }
        var query = params.toString();
        return '/departments/' + (query ? '?' + query : '');
    }

    function sameItem(item, route) {
        if (!item || route.view !== 'detail') {
            return false;
        }
        return item.code === route.key || String(item.id) === String(route.key);
    }

    function fold(value) {
        return String(value || '').toLowerCase().replace(/ё/g, 'е');
    }

    function fileHref(base, fileId, elementId) {
        var url = new URL(base, location.origin);
        url.searchParams.set('fileId', String(fileId));
        url.searchParams.set('elementId', String(elementId));
        if (window.BX && BX.bitrix_sessid) {
            url.searchParams.set('sessid', BX.bitrix_sessid());
        }
        return url.toString();
    }

    function fileBadge(ext) {
        var key = String(ext || '').toLowerCase();
        if (key === 'docx') {
            key = 'doc';
        } else if (key === 'xlsx') {
            key = 'xls';
        }
        var kind = key === 'pdf' || key === 'doc' || key === 'xls' ? key : 'other';

        return {kind: kind, label: key.slice(0, 3).toUpperCase()};
    }

    function primaryClick(event) {
        return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
    }

    BX.Belveb.Departments.create = function (payload) {
        var state = payload.state || {};
        var text = {methods: {text: message}};
        var app = {
            data: function () {
                return {
                    view: state.view === 'detail' ? 'detail' : 'landing',
                    group: state.group || '',
                    q: state.q || '',
                    qInput: state.q || '',
                    tab: pickTab(state.tab, departmentTabs(state.item, state.employees || [], state.documents || [])),
                    chips: state.chips || [],
                    groups: state.groups || [],
                    tree: state.tree || [],
                    treeQuery: '',
                    item: state.item || null,
                    employees: state.employees || [],
                    documents: state.documents || [],
                    docQuery: '',
                    status: state.status || 'ready',
                    busy: false,
                    images: payload.images || '',
                    star: payload.star || '',
                    starOff: payload.starOff || '',
                    downloadUrl: state.downloadUrl || payload.downloadUrl || '',
                    signed: state.signedParameters || '',
                    seq: 0,
                    searchTimer: null,
                };
            },
            computed: {
                visibleTree: function () {
                    var needle = fold(this.treeQuery).trim();
                    var rows = [];
                    this.tree.forEach(function (group) {
                        var items = group.items || [];
                        if (needle) {
                            items = items.filter(function (item) {
                                return fold(item.name).indexOf(needle) !== -1;
                            });
                        }
                        if (!items.length && (needle || group.code !== 'freelance')) {
                            return;
                        }
                        rows.push({code: group.code, title: group.title, items: items});
                    });
                    return rows;
                },
                contentTabs: function () {
                    return departmentTabs(this.item, this.employees, this.documents);
                },
                visibleDocs: function () {
                    var needle = fold(this.docQuery).trim();
                    if (!needle) {
                        return this.documents;
                    }
                    return this.documents.filter(function (doc) {
                        return fold(doc.name).indexOf(needle) !== -1;
                    });
                },
            },
            methods: {
                text: message,
                landingRoute: landingRoute,
                currentRoute: function () {
                    if (this.view === 'detail' && this.item) {
                        return {
                            view: 'detail',
                            section: '',
                            key: this.item.code || String(this.item.id),
                            tab: this.tab,
                            group: '',
                            q: '',
                            path: this.item.url || '',
                        };
                    }
                    return landingRoute(this.group, this.qInput);
                },
                tabHref: function (code) {
                    var route = this.currentRoute();
                    route.tab = code;
                    return urlFor(route);
                },
                applyTab: function (requested) {
                    var next = pickTab(requested, departmentTabs(this.item, this.employees, this.documents));
                    this.tab = next;
                    if (this.view !== 'detail' || !this.item || next === locationTab()) {
                        return;
                    }
                    this.commit(this.currentRoute(), 'replace');
                },
                commit: function (route, mode) {
                    var copy = plain(route);
                    var url = urlFor(copy);
                    if (mode === 'push') {
                        history.pushState({departments: copy}, '', url);
                    } else if (mode === 'replace') {
                        history.replaceState({departments: copy}, '', url);
                    }
                },
                load: function (route) {
                    var seq = ++this.seq;
                    var self = this;
                    this.busy = true;
                    if (route.view === 'detail') {
                        this.view = 'detail';
                        this.tab = route.tab;
                    } else {
                        this.view = 'landing';
                    }
                    var jobs = [run(route.view === 'detail' ? 'item' : 'list', route.view === 'detail'
                        ? {key: route.key, section: route.section}
                        : {group: route.group, q: route.q}, this.signed)];
                    if (route.view === 'detail' && !this.tree.length) {
                        jobs.push(run('tree', {q: ''}, this.signed));
                    }
                    return Promise.all(jobs).then(function (results) {
                        if (seq !== self.seq) {
                            return;
                        }
                        var result = results[0] || {};
                        if (route.view === 'detail') {
                            self.view = 'detail';
                            self.item = result.item || null;
                            self.employees = result.employees || [];
                            self.documents = result.documents || [];
                            self.docQuery = '';
                            self.status = result.status || (self.item ? 'ready' : 'missing');
                            self.applyTab(route.tab);
                            if (results[1] && results[1].tree) {
                                self.tree = results[1].tree;
                            }
                        } else {
                            self.view = 'landing';
                            self.group = result.group || '';
                            self.q = result.q || '';
                            self.qInput = self.q;
                            self.chips = result.chips || [];
                            self.groups = result.groups || [];
                            self.item = null;
                            self.employees = [];
                            self.documents = [];
                            self.tab = 'info';
                            self.status = result.status || 'ready';
                        }
                        self.busy = false;
                    }, function (error) {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.busy = false;
                        self.status = 'error';
                        toast('error', firstError(error) || message('BELVEB_DEPARTMENTS_LOAD_ERROR'));
                    });
                },
                onSearch: function (value) {
                    var self = this;
                    this.qInput = value;
                    clearTimeout(this.searchTimer);
                    this.searchTimer = setTimeout(function () {
                        var route = landingRoute(self.group, value);
                        self.commit(route, 'replace');
                        self.load(route);
                    }, DEBOUNCE_MS);
                },
                onChip: function (option) {
                    clearTimeout(this.searchTimer);
                    var route = landingRoute(option && option.code ? option.code : '', this.qInput);
                    this.commit(route, 'push');
                    this.load(route);
                },
                resetLanding: function () {
                    this.qInput = '';
                    clearTimeout(this.searchTimer);
                    var route = landingRoute('', '');
                    this.commit(route, 'push');
                    this.load(route);
                },
                openCard: function (url) {
                    clearTimeout(this.searchTimer);
                    var route = detailRoute(url, 'info');
                    this.commit(route, 'push');
                    this.load(route);
                },
                openTree: function (url) {
                    var route = detailRoute(url, this.tab);
                    this.commit(route, 'push');
                    this.load(route);
                },
                onTab: function (code) {
                    if (!this.item || code === this.tab) {
                        return;
                    }
                    this.tab = code;
                    var route = this.currentRoute();
                    this.commit(route, 'push');
                },
                retry: function () {
                    this.load(this.view === 'detail' && this.item ? this.currentRoute() : parseLocation());
                },
                onFavorite: function (doc) {
                    var self = this;
                    if (!this.item || !doc) {
                        return;
                    }
                    var next = doc.favorite ? 'N' : 'Y';
                    run('favorite', {
                        fileId: doc.id,
                        elementId: this.item.id,
                        on: next,
                    }, this.signed).then(function (result) {
                        doc.favorite = result.favorite === true;
                        toast('success', message(doc.favorite ? 'BELVEB_DEPARTMENTS_FAVORITE_ADDED' : 'BELVEB_DEPARTMENTS_FAVORITE_REMOVED'));
                    }, function (error) {
                        toast('error', firstError(error) || message('BELVEB_DEPARTMENTS_ERROR_UNAVAILABLE'));
                    });
                },
                openPerson: function (person) {
                    var url = (person && (person.profileUrl || person.directoryUrl)) || '/employers/';
                    window.location.assign(url);
                },
                onPopState: function () {
                    var route = parseLocation();
                    if (sameItem(this.item, route) && this.view === 'detail') {
                        this.applyTab(route.tab);
                        return;
                    }
                    clearTimeout(this.searchTimer);
                    this.qInput = route.q || '';
                    this.treeQuery = '';
                    this.load(route);
                },
            },
            mounted: function () {
                if (!window.__e2eMarker) {
                    window.__e2eMarker = 1;
                }
                var route = this.currentRoute();
                if (this.view === 'detail' && this.item && this.tab !== locationTab()) {
                    this.commit(route, 'replace');
                } else {
                    history.replaceState({departments: plain(route)}, '', location.href);
                }
                window.addEventListener('popstate', this.onPopState);
            },
            beforeUnmount: function () {
                window.removeEventListener('popstate', this.onPopState);
                clearTimeout(this.searchTimer);
            },
            template: '#departments-page',
        };

        return {
            app: app,
            register: function (vueApp) {
                vueApp.component('departments-search', {
                    mixins: [text],
                    props: {
                        value: {type: String, default: ''},
                        images: {type: String, default: ''},
                    },
                    emits: ['input', 'reset'],
                    template: '#departments-search',
                });
                vueApp.component('departments-landing', {
                    props: {groups: {type: Array, default: function () { return []; }}},
                    emits: ['open'],
                    methods: {
                        onOpen: function (event, url) {
                            if (!primaryClick(event)) {
                                return;
                            }
                            event.preventDefault();
                            this.$emit('open', url);
                        },
                    },
                    template: '#departments-landing',
                });
                vueApp.component('departments-tree', {
                    mixins: [text],
                    props: {
                        groups: {type: Array, default: function () { return []; }},
                        currentId: {type: Number, default: 0},
                        query: {type: String, default: ''},
                    },
                    emits: ['search', 'open'],
                    methods: {
                        onOpen: function (event, url) {
                            if (!primaryClick(event)) {
                                return;
                            }
                            event.preventDefault();
                            this.$emit('open', url);
                        },
                    },
                    template: '#departments-tree',
                });
                vueApp.component('departments-tabs', {
                    mixins: [text],
                    props: {
                        tab: {type: String, default: 'info'},
                        codes: {type: Array, default: function () { return ['info', 'employees', 'documents']; }},
                        infoHref: {type: String, default: ''},
                        employeesHref: {type: String, default: ''},
                        documentsHref: {type: String, default: ''},
                    },
                    emits: ['select'],
                    computed: {
                        items: function () {
                            var codes = this.codes;
                            return [
                                {code: 'info', href: this.infoHref, message: 'BELVEB_DEPARTMENTS_TAB_INFO'},
                                {code: 'employees', href: this.employeesHref, message: 'BELVEB_DEPARTMENTS_TAB_EMPLOYEES'},
                                {code: 'documents', href: this.documentsHref, message: 'BELVEB_DEPARTMENTS_TAB_DOCUMENTS'},
                            ].filter(function (item) {
                                return codes.indexOf(item.code) !== -1;
                            });
                        },
                    },
                    methods: {
                        onClick: function (event, code) {
                            if (!primaryClick(event)) {
                                return;
                            }
                            event.preventDefault();
                            this.$emit('select', code);
                        },
                        onKey: function (event, index) {
                            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                                return;
                            }
                            event.preventDefault();
                            var step = event.key === 'ArrowRight' ? 1 : -1;
                            var next = index + step;
                            if (next < 0) {
                                next = this.items.length - 1;
                            }
                            if (next >= this.items.length) {
                                next = 0;
                            }
                            this.$emit('select', this.items[next].code);
                            var link = event.currentTarget.parentNode.children[next];
                            if (link && link.focus) {
                                link.focus();
                            }
                        },
                    },
                    template: '#departments-tabs',
                });
                vueApp.component('departments-head', {
                    mixins: [text],
                    props: {
                        person: {type: Object, default: function () { return {}; }},
                        images: {type: String, default: ''},
                    },
                    template: '#departments-head',
                });
                vueApp.component('departments-people', {
                    mixins: [text],
                    props: {
                        people: {type: Array, default: function () { return []; }},
                        images: {type: String, default: ''},
                    },
                    emits: ['open'],
                    methods: {
                        onOpen: function (event, person) {
                            if (event.target && event.target.closest && event.target.closest('a, button')) {
                                return;
                            }
                            this.$emit('open', person);
                        },
                    },
                    template: '#departments-people',
                });
                vueApp.component('departments-documents', {
                    mixins: [text],
                    props: {
                        documents: {type: Array, default: function () { return []; }},
                        query: {type: String, default: ''},
                        images: {type: String, default: ''},
                        star: {type: String, default: ''},
                        starOff: {type: String, default: ''},
                        empty: {type: Boolean, default: false},
                        downloadUrl: {type: String, default: ''},
                        elementId: {type: Number, default: 0},
                    },
                    emits: ['search', 'clear', 'favorite'],
                    methods: {
                        badge: fileBadge,
                        href: function (doc) {
                            return fileHref(this.downloadUrl, doc.id, this.elementId);
                        },
                    },
                    template: '#departments-documents',
                });
                vueApp.component('departments-states', {
                    mixins: [text],
                    props: {
                        status: {type: String, default: 'empty'},
                        busy: {type: Boolean, default: false},
                        images: {type: String, default: ''},
                    },
                    emits: ['retry', 'reset'],
                    computed: {
                        title: function () {
                            if (this.status === 'error') {
                                return message('BELVEB_DEPARTMENTS_LOAD_ERROR');
                            }
                            if (this.status === 'missing') {
                                return message('BELVEB_DEPARTMENTS_MISSING');
                            }
                            if (this.status === 'info') {
                                return message('BELVEB_DEPARTMENTS_INFO_EMPTY');
                            }
                            if (this.status === 'employees') {
                                return message('BELVEB_DEPARTMENTS_EMPLOYEES_EMPTY');
                            }
                            if (this.status === 'documents') {
                                return message('BELVEB_DEPARTMENTS_DOCUMENTS_EMPTY');
                            }
                            if (this.status === 'docs-search') {
                                return message('BELVEB_DEPARTMENTS_DOCUMENTS_NONE');
                            }
                            return message('BELVEB_DEPARTMENTS_EMPTY');
                        },
                    },
                    template: '#departments-states',
                });
            },
        };
    };

    BX.ready(function () {
        var node = document.getElementById('departments-state');
        var root = document.getElementById('departments-root');
        if (!node || !root || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var payload = {};
        try {
            payload = JSON.parse(node.textContent || '{}');
        } catch (error) {
            return;
        }
        var created = BX.Belveb.Departments.create(payload);
        var bitrixVue = BX.Vue3.BitrixVue;
        var vueApp = bitrixVue.createApp(created.app);
        Object.keys(bitrixVue.components).forEach(function (name) {
            vueApp.component(name, bitrixVue.getMutableComponent(name));
        });
        created.register(vueApp);
        vueApp.mount('#departments-root');
    });
})();
