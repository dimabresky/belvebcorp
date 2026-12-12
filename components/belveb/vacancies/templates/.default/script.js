(function () {
    'use strict';

    BX.namespace('BX.Belveb.Vacancies');

    var SKELETON_MS = 300;
    var TIMEOUT_MS = 15000;
    var DEBOUNCE_MS = 400;
    var APPLY_TIMEOUT_MS = 60000;

    function message(key) {
        return BX.message(key) || '';
    }

    function firstError(result) {
        var errors = (result && result.errors) || [];
        if (errors[0]) {
            return {code: String(errors[0].code || ''), message: String(errors[0].message || '')};
        }
        return {code: '', message: ''};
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
            BX.ajax.runComponentAction('belveb:vacancies', action, {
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

    function filterFrom(raw) {
        raw = raw || {};
        return {
            tab: raw.tab === 'service' ? 'service' : 'central',
            q: String(raw.q || ''),
            city: String(raw.city || ''),
            dept: Number(raw.dept) || 0,
            sort: raw.sort === 'old' || raw.sort === 'name' ? raw.sort : 'new',
            manager: Number(raw.manager) === 1 ? 1 : 0,
            page: Math.max(1, Number(raw.page) || 1),
        };
    }

    function parseUrl(search) {
        var params = new URLSearchParams(search);
        return filterFrom({
            tab: params.get('tab') || '',
            q: params.get('q') || '',
            city: params.get('city') || '',
            dept: params.get('dept') || 0,
            sort: params.get('sort') || '',
            manager: params.get('manager') || 0,
            page: params.get('page') || 1,
        });
    }

    function queryOf(filter) {
        var params = new URLSearchParams();
        if (filter.tab && filter.tab !== 'central') {
            params.set('tab', filter.tab);
        }
        if (filter.q) {
            params.set('q', filter.q);
        }
        if (filter.city) {
            params.set('city', filter.city);
        }
        if (filter.dept > 0) {
            params.set('dept', String(filter.dept));
        }
        if (filter.sort && filter.sort !== 'new') {
            params.set('sort', filter.sort);
        }
        if (filter.manager === 1) {
            params.set('manager', '1');
        }
        if (filter.page > 1) {
            params.set('page', String(filter.page));
        }
        return params.toString();
    }

    function urlFor(pageUrl, filter, openId) {
        var qs = queryOf(filter);
        var hash = openId ? '#vacancy-' + openId : '';
        return pageUrl + (qs ? '?' + qs : '') + hash;
    }

    function hashId() {
        var match = String(location.hash || '').match(/^#vacancy-(\d+)$/);
        return match ? parseInt(match[1], 10) : 0;
    }

    function emptyForm() {
        return {
            comment: '',
            file: null,
            fileSizeText: '',
            consent: false,
            errors: {},
            sending: false,
            progress: 0,
        };
    }

    function fileSizeText(bytes) {
        if (bytes < 1024) {
            return bytes + ' B';
        }
        if (bytes < 1048576) {
            return String(Math.round(bytes / 1024)) + ' KB';
        }
        return String(Math.round(bytes / 1048576 * 10) / 10) + ' MB';
    }

    function toast(kind, text) {
        if (window.BX && BX.BelvebToast && typeof BX.BelvebToast.show === 'function') {
            BX.BelvebToast.show(kind, text);
        }
    }

    function register(app) {
        var text = {methods: {text: message}};
        app.component('vacancies-header', {
            mixins: [text],
            props: {subtitle: {type: String, default: ''}},
            template: '#vacancies-header',
        });
        app.component('vacancies-tabs', {
            mixins: [text],
            props: {
                tab: {type: String, default: 'central'},
                centralHref: {type: String, default: ''},
                serviceHref: {type: String, default: ''},
                busy: {type: Boolean, default: false},
            },
            emits: ['select'],
            methods: {
                onClick: function (event, code) {
                    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                        return;
                    }
                    event.preventDefault();
                    if (!this.busy) {
                        this.$emit('select', code);
                    }
                },
            },
            template: '#vacancies-tabs',
        });
        app.component('vacancies-filters', {
            mixins: [text],
            props: {
                filter: {type: Object, default: function () { return {}; }},
                searchText: {type: String, default: ''},
                options: {type: Object, default: function () { return {cities: [], departments: []}; }},
                busy: {type: Boolean, default: false},
                dirty: {type: Boolean, default: false},
                images: {type: String, default: ''},
            },
            emits: ['search', 'enter', 'city', 'dept', 'sort', 'manager', 'reset'],
            data: function () {
                return {menu: ''};
            },
            computed: {
                cityLabel: function () {
                    return this.filter.city || this.text('BELVEB_VACANCIES_FILTER_CITY_ALL');
                },
                deptLabel: function () {
                    var id = Number(this.filter.dept) || 0;
                    var list = (this.options && this.options.departments) || [];
                    var index;
                    for (index = 0; index < list.length; index++) {
                        if (Number(list[index].id) === id) {
                            return list[index].name;
                        }
                    }
                    return this.text('BELVEB_VACANCIES_FILTER_DEPT_ALL');
                },
                sortLabel: function () {
                    if (this.filter.sort === 'old') {
                        return this.text('BELVEB_VACANCIES_FILTER_SORT_OLD');
                    }
                    if (this.filter.sort === 'name') {
                        return this.text('BELVEB_VACANCIES_FILTER_SORT_NAME');
                    }
                    return this.text('BELVEB_VACANCIES_FILTER_SORT_NEW');
                },
            },
            mounted: function () {
                var self = this;
                this.onDocClick = function () {
                    self.menu = '';
                };
                document.addEventListener('click', this.onDocClick);
            },
            beforeUnmount: function () {
                document.removeEventListener('click', this.onDocClick);
            },
            methods: {
                toggleMenu: function (name) {
                    if (this.busy) {
                        return;
                    }
                    this.menu = this.menu === name ? '' : name;
                },
                pickCity: function (city) {
                    this.menu = '';
                    this.$emit('city', city);
                },
                pickDept: function (dept) {
                    this.menu = '';
                    this.$emit('dept', Number(dept) || 0);
                },
                pickSort: function (sort) {
                    this.menu = '';
                    this.$emit('sort', sort);
                },
            },
            template: '#vacancies-filters',
        });
        app.component('vacancies-list', {
            props: {
                items: {type: Array, default: function () { return []; }},
                page: {type: Number, default: 1},
                pages: {type: Number, default: 1},
                openId: {type: Number, default: 0},
                user: {type: Object, default: null},
                urls: {type: Object, default: function () { return {}; }},
                busy: {type: Boolean, default: false},
                images: {type: String, default: ''},
                pagerLabels: {type: Object, default: function () { return {}; }},
            },
            emits: ['toggle', 'apply', 'page'],
            template: '#vacancies-list',
        });
        app.component('vacancies-card', {
            mixins: [text],
            props: {
                item: {type: Object, required: true},
                open: {type: Boolean, default: false},
                user: {type: Object, default: null},
                urls: {type: Object, default: function () { return {}; }},
                busy: {type: Boolean, default: false},
                images: {type: String, default: ''},
            },
            emits: ['toggle', 'apply'],
            methods: {
                onCardClick: function (event) {
                    var target = event.target;
                    if (!target.closest) {
                        return;
                    }
                    if (target.closest('.vacancy-more')) {
                        this.$emit('toggle');
                        return;
                    }
                    if (target.closest('.vacancy-panel')) {
                        return;
                    }
                    if (window.getSelection && String(window.getSelection()).trim() !== '') {
                        return;
                    }
                    if (target.closest('a, button, input, textarea, select, label')) {
                        return;
                    }
                    this.$emit('toggle');
                },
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
                loginHref: function () {
                    var auth = this.urls.auth || '/auth/';
                    var back = location.pathname + location.search + '#vacancy-' + this.item.id;
                    var glue = auth.indexOf('?') >= 0 ? '&' : '?';
                    return auth + glue + 'backurl=' + encodeURIComponent(back);
                },
            },
            template: '#vacancies-card',
        });
        app.component('vacancies-blocks', {
            props: {blocks: {type: Array, default: function () { return []; }}},
            template: '#vacancies-blocks',
        });
        app.component('vacancies-documents', {
            mixins: [text],
            props: {
                documents: {type: Array, default: function () { return []; }},
                images: {type: String, default: ''},
            },
            methods: {
                fileIcon: function (ext) {
                    var key = String(ext || '').toLowerCase();
                    if (key === 'docx') {
                        key = 'doc';
                    } else if (key === 'xlsx') {
                        key = 'xls';
                    } else if (key === 'ppt') {
                        key = 'pptx';
                    }
                    if (key === 'doc' || key === 'pdf' || key === 'xls' || key === 'pptx') {
                        return 'file-' + key + '.png';
                    }
                    return 'icon-file.svg';
                },
            },
            template: '#vacancies-documents',
        });
        app.component('vacancies-contact', {
            mixins: [text],
            props: {
                contact: {type: Object, required: true},
                images: {type: String, default: ''},
            },
            computed: {
                contactPhones: function () {
                    if (Array.isArray(this.contact.phones) && this.contact.phones.length) {
                        return this.contact.phones;
                    }
                    var phone = String(this.contact.phone || '').trim();
                    if (!phone) {
                        return [];
                    }
                    var digits = phone.replace(/[^\d+]/g, '');

                    return [{text: phone, href: digits ? 'tel:' + digits : ''}];
                },
            },
            template: '#vacancies-contact',
        });
        app.component('vacancies-apply-modal', {
            mixins: [text],
            props: {
                vacancy: {type: Object, required: true},
                user: {type: Object, default: null},
                urls: {type: Object, default: function () { return {}; }},
                limits: {type: Object, default: function () { return {}; }},
                form: {type: Object, required: true},
                images: {type: String, default: ''},
            },
            emits: ['close', 'send', 'file', 'clear-file', 'update:comment', 'update:consent'],
            methods: {
                onClose: function () {
                    if (!this.form.sending) {
                        this.$emit('close');
                    }
                },
                onPick: function (event) {
                    var input = event.target;
                    var file = input.files && input.files[0] ? input.files[0] : null;
                    input.value = '';
                    this.$emit('file', file);
                },
            },
            template: '#vacancies-apply-modal',
        });
        app.component('vacancies-states', {
            mixins: [text],
            props: {
                status: {type: String, default: ''},
                busy: {type: Boolean, default: false},
                images: {type: String, default: ''},
            },
            emits: ['retry', 'reset'],
            computed: {
                title: function () {
                    if (this.status === 'emptyTab') {
                        return message('BELVEB_VACANCIES_EMPTY_TAB');
                    }
                    if (this.status === 'notConfigured') {
                        return message('BELVEB_VACANCIES_NOT_CONFIGURED');
                    }
                    if (this.status === 'error') {
                        return message('BELVEB_VACANCIES_LOAD_ERROR');
                    }
                    return message('BELVEB_VACANCIES_EMPTY');
                },
            },
            template: '#vacancies-states',
        });
        app.component('vacancies-skeleton', {template: '#vacancies-skeleton'});
    }

    BX.Belveb.Vacancies.create = function (payload) {
        var state = payload.state || {};
        var signed = state.signedParameters || '';
        var pageUrl = (state.urls && state.urls.page) || '/employers/career/';
        var images = payload.images || '';
        var initial = filterFrom(state.filter);

        return {
            data: function () {
                return {
                    filter: initial,
                    options: state.options || {cities: [], departments: []},
                    counts: state.counts || {central: 0, service: 0},
                    items: state.items || [],
                    total: Number(state.total) || 0,
                    page: Number(state.page) || 1,
                    pages: Number(state.pages) || 1,
                    status: state.status || 'ready',
                    subtitle: state.subtitle || '',
                    user: state.user || null,
                    urls: state.urls || {page: pageUrl, auth: '/auth/', consent: '', profile: '/profile/'},
                    limits: state.limits || {resumeExt: ['pdf', 'doc', 'docx'], maxBytes: 10485760, commentMax: 2000},
                    images: images,
                    openId: 0,
                    busy: false,
                    seq: 0,
                    skeletonTimer: null,
                    showSkeleton: false,
                    lockedHeight: '',
                    pending: null,
                    qInput: initial.q || '',
                    searchTimer: null,
                    skipPush: false,
                    modal: null,
                    form: emptyForm(),
                    applyFocus: null,
                };
            },
            computed: {
                pagerLabels: function () {
                    return {
                        nav: message('BELVEB_VACANCIES_PAGER_NAV'),
                        prev: message('BELVEB_VACANCIES_PAGER_PREV'),
                        next: message('BELVEB_VACANCIES_PAGER_NEXT'),
                    };
                },
                filterDirty: function () {
                    return !!(this.filter.q || this.filter.city || this.filter.dept || this.filter.manager || this.filter.sort !== 'new');
                },
            },
            methods: {
                tabHref: function (tab) {
                    return urlFor(pageUrl, Object.assign({}, this.filter, {tab: tab, page: 1, city: '', dept: 0}));
                },
                onTabClick: function (code) {
                    if (code === this.filter.tab || this.busy) {
                        return;
                    }
                    var next = Object.assign({}, this.filter, {tab: code, page: 1, city: '', dept: 0});
                    this.navigate(next, {push: true});
                },
                onSearchInput: function (value) {
                    var self = this;
                    this.qInput = value;
                    if (this.searchTimer) {
                        clearTimeout(this.searchTimer);
                    }
                    this.searchTimer = setTimeout(function () {
                        self.applySearch();
                    }, DEBOUNCE_MS);
                },
                onSearchEnter: function () {
                    if (this.searchTimer) {
                        clearTimeout(this.searchTimer);
                        this.searchTimer = null;
                    }
                    this.applySearch();
                },
                applySearch: function () {
                    var q = String(this.qInput || '').trim();
                    if (q.length > 0 && q.length < 2) {
                        q = '';
                    }
                    this.changeFilter({q: q});
                },
                setCity: function (city) {
                    this.changeFilter({city: city});
                },
                setDept: function (dept) {
                    this.changeFilter({dept: dept});
                },
                setSort: function (sort) {
                    this.changeFilter({sort: sort});
                },
                setManager: function (checked) {
                    this.changeFilter({manager: checked ? 1 : 0});
                },
                resetFilters: function () {
                    this.qInput = '';
                    this.changeFilter({q: '', city: '', dept: 0, sort: 'new', manager: 0});
                },
                setPage: function (n) {
                    if (n === this.filter.page || this.busy) {
                        return;
                    }
                    this.navigate(Object.assign({}, this.filter, {page: n}), {push: true, scroll: true});
                },
                changeFilter: function (patch) {
                    var next = Object.assign({}, this.filter, patch, {page: 1});
                    this.navigate(next, {push: true});
                },
                navigate: function (target, opts) {
                    opts = opts || {};
                    this.openId = 0;
                    if (opts.push) {
                        history.pushState({vacancies: JSON.parse(JSON.stringify(target))}, '', urlFor(pageUrl, target, 0));
                    }
                    this.filter = filterFrom(target);
                    this.load(this.filter, opts);
                },
                lockHeight: function () {
                    var wrap = this.$refs.listWrap;
                    this.lockedHeight = wrap ? wrap.offsetHeight + 'px' : '';
                },
                unlockHeight: function () {
                    this.lockedHeight = '';
                },
                scheduleSkeleton: function () {
                    var self = this;
                    this.clearSkeleton(false);
                    this.skeletonTimer = setTimeout(function () {
                        self.showSkeleton = true;
                    }, SKELETON_MS);
                },
                clearSkeleton: function (hide) {
                    if (this.skeletonTimer) {
                        clearTimeout(this.skeletonTimer);
                        this.skeletonTimer = null;
                    }
                    if (hide !== false) {
                        this.showSkeleton = false;
                    }
                },
                applyList: function (data) {
                    this.filter = filterFrom(data.filter);
                    this.qInput = this.filter.q;
                    this.options = data.options || this.options;
                    this.counts = data.counts || this.counts;
                    this.items = data.items || [];
                    this.total = Number(data.total) || 0;
                    this.page = Number(data.page) || 1;
                    this.pages = Number(data.pages) || 1;
                    this.status = data.status || 'ready';
                    this.filter.page = this.page;
                },
                load: function (target, opts) {
                    var seq = ++this.seq;
                    var self = this;
                    this.busy = true;
                    this.pending = target;
                    this.lockHeight();
                    this.scheduleSkeleton();
                    var data = {
                        tab: target.tab,
                        q: target.q,
                        city: target.city,
                        dept: target.dept,
                        sort: target.sort,
                        manager: target.manager,
                        page: target.page,
                    };
                    if (opts && opts.locate) {
                        data.locate = opts.locate;
                    }
                    return run('list', data, signed).then(function (result) {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.applyList(result);
                        var keepHash = (opts && opts.locate) ? opts.locate : self.openId;
                        if (queryOf(filterFrom(target)) !== queryOf(self.filter)) {
                            history.replaceState(
                                {vacancies: JSON.parse(JSON.stringify(self.filter))},
                                '',
                                urlFor(pageUrl, self.filter, keepHash)
                            );
                        }
                        self.clearSkeleton();
                        self.busy = false;
                        self.$nextTick(function () {
                            self.unlockHeight();
                            if (opts && opts.scroll) {
                                var wrap = self.$refs.listWrap;
                                if (wrap && wrap.scrollIntoView) {
                                    wrap.scrollIntoView({block: 'start'});
                                }
                            }
                            if (opts && opts.locate) {
                                self.openLocated(opts.locate);
                            }
                        });
                    }, function (error) {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.clearSkeleton();
                        self.busy = false;
                        self.unlockHeight();
                        self.status = 'error';
                    });
                },
                retry: function () {
                    if (this.pending) {
                        this.load(this.pending, {});
                    }
                },
                toggleCard: function (id) {
                    this.openId = this.openId === id ? 0 : id;
                    history.replaceState(
                        {vacancies: JSON.parse(JSON.stringify(this.filter))},
                        '',
                        urlFor(pageUrl, this.filter, this.openId)
                    );
                },
                openLocated: function (id) {
                    var found = false;
                    for (var i = 0; i < this.items.length; i++) {
                        if (this.items[i].id === id) {
                            found = true;
                            break;
                        }
                    }
                    if (!found) {
                        return;
                    }
                    this.openId = id;
                    this.$nextTick(function () {
                        var node = document.getElementById('vacancy-' + id);
                        if (node && node.scrollIntoView) {
                            node.scrollIntoView({block: 'start'});
                        }
                    });
                },
                openFromHash: function () {
                    var id = hashId();
                    if (!id) {
                        return;
                    }
                    var onPage = false;
                    for (var i = 0; i < this.items.length; i++) {
                        if (this.items[i].id === id) {
                            onPage = true;
                            break;
                        }
                    }
                    if (onPage) {
                        this.openLocated(id);
                        return;
                    }
                    this.load(this.filter, {locate: id});
                },
                openApply: function (item) {
                    if (!this.user || item.applied) {
                        return;
                    }
                    this.applyFocus = document.activeElement;
                    this.modal = item;
                    this.form = emptyForm();
                },
                closeApply: function () {
                    if (this.form.sending) {
                        return;
                    }
                    this.modal = null;
                    this.form = emptyForm();
                    var focus = this.applyFocus;
                    this.applyFocus = null;
                    this.$nextTick(function () {
                        if (focus && focus.focus) {
                            focus.focus();
                        }
                    });
                },
                onResume: function (file) {
                    this.form.errors = Object.assign({}, this.form.errors, {file: ''});
                    if (!file) {
                        this.form.file = null;
                        this.form.fileSizeText = '';
                        return;
                    }
                    var ext = String(file.name || '').split('.').pop().toLowerCase();
                    var allowed = this.limits.resumeExt || ['pdf', 'doc', 'docx'];
                    if (allowed.indexOf(ext) === -1) {
                        this.form.file = null;
                        this.form.errors.file = message('BELVEB_VACANCIES_FILE_TYPE');
                        return;
                    }
                    if (file.size > (this.limits.maxBytes || 10485760)) {
                        this.form.file = null;
                        this.form.errors.file = message('BELVEB_VACANCIES_FILE_SIZE');
                        return;
                    }
                    this.form.file = file;
                    this.form.fileSizeText = fileSizeText(file.size);
                },
                clearResume: function () {
                    this.form.file = null;
                    this.form.fileSizeText = '';
                    this.form.errors = Object.assign({}, this.form.errors, {file: ''});
                },
                sendApply: function () {
                    if (!this.modal || this.form.sending) {
                        return;
                    }
                    this.form.errors = {};
                    if (!this.form.consent) {
                        this.form.errors.consent = message('BELVEB_VACANCIES_CONSENT_REQUIRED');
                        return;
                    }
                    if ((this.form.comment || '').length > (this.limits.commentMax || 2000)) {
                        this.form.errors.comment = message('BELVEB_VACANCIES_APPLY_FAILED');
                        return;
                    }
                    var self = this;
                    var vacancyId = this.modal.id;
                    var body = new FormData();
                    body.append('sessid', BX.bitrix_sessid());
                    body.append('signedParameters', signed);
                    body.append('vacancyId', String(vacancyId));
                    body.append('comment', this.form.comment || '');
                    body.append('consent', 'Y');
                    if (this.form.file) {
                        body.append('resume', this.form.file);
                    }
                    this.form.sending = true;
                    this.form.progress = 0;
                    var xhr = new XMLHttpRequest();
                    var timer = setTimeout(function () {
                        xhr.abort();
                    }, APPLY_TIMEOUT_MS);
                    xhr.open('POST', '/bitrix/services/main/ajax.php?mode=class&c=' + encodeURIComponent('belveb:vacancies') + '&action=apply');
                    xhr.withCredentials = true;
                    xhr.upload.onprogress = function (event) {
                        if (!event.lengthComputable || event.total <= 0) {
                            return;
                        }
                        self.form.progress = Math.min(100, Math.round(event.loaded / event.total * 100));
                    };
                    xhr.onload = function () {
                        clearTimeout(timer);
                        self.form.sending = false;
                        var bodyJson = {};
                        try {
                            bodyJson = JSON.parse(xhr.responseText || '{}');
                        } catch (error) {
                            bodyJson = {};
                        }
                        if (xhr.status === 401) {
                            location.href = self.loginBack();
                            return;
                        }
                        if (bodyJson.status === 'success') {
                            self.markApplied(vacancyId);
                            self.modal = null;
                            self.form = emptyForm();
                            toast('success', message('BELVEB_VACANCIES_APPLY_SUCCESS'));
                            return;
                        }
                        self.handleApplyError(bodyJson, vacancyId);
                    };
                    xhr.onerror = function () {
                        clearTimeout(timer);
                        self.form.sending = false;
                        toast('error', message('BELVEB_VACANCIES_APPLY_FAILED'));
                    };
                    xhr.onabort = function () {
                        clearTimeout(timer);
                        self.form.sending = false;
                        toast('error', message('BELVEB_VACANCIES_APPLY_FAILED'));
                    };
                    xhr.send(body);
                },
                handleApplyError: function (bodyJson, vacancyId) {
                    var err = firstError(bodyJson);
                    if (err.code === 'already_applied') {
                        this.markApplied(vacancyId);
                        this.modal = null;
                        this.form = emptyForm();
                        toast('error', err.message || message('BELVEB_VACANCIES_APPLY_FAILED'));
                        return;
                    }
                    if (err.code === 'vacancy_closed') {
                        toast('error', err.message || message('BELVEB_VACANCIES_APPLY_FAILED'));
                        this.modal = null;
                        this.form = emptyForm();
                        this.load(this.filter, {});
                        return;
                    }
                    if (err.code === 'file_size' || err.code === 'file_type' || err.code === 'file_required' || err.code === 'file_upload') {
                        this.form.errors.file = err.message || message('BELVEB_VACANCIES_FILE_TYPE');
                        return;
                    }
                    if (err.code === 'comment_too_long') {
                        this.form.errors.comment = err.message;
                        return;
                    }
                    if (err.code === 'consent_required') {
                        this.form.errors.consent = err.message || message('BELVEB_VACANCIES_CONSENT_REQUIRED');
                        return;
                    }
                    toast('error', err.message || message('BELVEB_VACANCIES_APPLY_FAILED'));
                },
                markApplied: function (vacancyId) {
                    for (var i = 0; i < this.items.length; i++) {
                        if (this.items[i].id === vacancyId) {
                            this.items[i].applied = true;
                        }
                    }
                },
                loginBack: function () {
                    var auth = this.urls.auth || '/auth/';
                    var glue = auth.indexOf('?') >= 0 ? '&' : '?';
                    return auth + glue + 'backurl=' + encodeURIComponent(location.pathname + location.search + location.hash);
                },
                onPopState: function () {
                    var target = parseUrl(location.search);
                    this.openId = hashId();
                    this.load(target, {locate: this.openId || 0});
                },
            },
            mounted: function () {
                history.replaceState({vacancies: JSON.parse(JSON.stringify(this.filter))}, '', location.href);
                window.addEventListener('popstate', this.onPopState);
                this.openFromHash();
            },
            beforeUnmount: function () {
                window.removeEventListener('popstate', this.onPopState);
                this.clearSkeleton();
                if (this.searchTimer) {
                    clearTimeout(this.searchTimer);
                }
            },
            template: '#vacancies-page',
        };
    };

    BX.ready(function () {
        var node = document.getElementById('vacancies-state');
        var root = document.getElementById('vacancies-root');
        if (!node || !root || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var payload = JSON.parse(node.textContent);
        var started = false;
        var start = function () {
            if (started) {
                return;
            }
            started = true;
            var bitrixVue = BX.Vue3.BitrixVue;
            var app = bitrixVue.createApp(BX.Belveb.Vacancies.create(payload));
            Object.keys(bitrixVue.components).forEach(function (name) {
                app.component(name, bitrixVue.getMutableComponent(name));
            });
            register(app);
            if (BX.BelvebModal && BX.BelvebModal.install) {
                BX.BelvebModal.install(app);
            }
            app.mount('#vacancies-root');
        };
        if (BX.BelvebModal || !payload.modalJs) {
            start();
            return;
        }
        BX.load([payload.modalJs], start, document, start);
    });
})();
