(function () {
    'use strict';

    BX.namespace('BX.Belveb.Awards');

    var SKELETON_MS = 300;
    var TIMEOUT_MS = 15000;

    function message(key) {
        return BX.message(key) || '';
    }

    function authLost(result) {
        if (!result) {
            return false;
        }
        if (result.status === 401 || result.status === '401') {
            return true;
        }
        var errors = result.errors || [];
        for (var i = 0; i < errors.length; i++) {
            var code = String(errors[i].code || '');
            var text = String(errors[i].message || '');
            if (code === 'invalid_csrf' || text === 'invalid_csrf') {
                return true;
            }
        }
        return false;
    }

    function run(action, data, signed) {
        return new Promise(function (resolve, reject) {
            var settled = false;
            var timer = setTimeout(function () {
                if (settled) {
                    return;
                }
                settled = true;
                reject({ timeout: true });
            }, TIMEOUT_MS);
            BX.ajax.runComponentAction('belveb:awards', action, {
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

    function parseUrl(search, tabs) {
        var params = new URLSearchParams(search);
        var tab = params.get('tab') || '';
        var page = parseInt(params.get('page') || '1', 10);
        var year = parseInt(params.get('year') || '0', 10);
        var department = params.get('department') || '';
        if (!page || page < 1) {
            page = 1;
        }
        if (!year || year < 1) {
            year = 0;
        }
        var known = false;
        for (var i = 0; i < tabs.length; i++) {
            if (tabs[i].code === tab) {
                known = true;
                break;
            }
        }
        if (!known) {
            tab = tabs[0] ? tabs[0].code : '';
        }
        return { tab: tab, page: page, year: year, department: department };
    }

    function urlFor(pageUrl, target) {
        var params = new URLSearchParams();
        if (target.tab) {
            params.set('tab', target.tab);
        }
        if (target.year > 0) {
            params.set('year', String(target.year));
        }
        if (target.department) {
            params.set('department', target.department);
        }
        if (target.page > 1) {
            params.set('page', String(target.page));
        }
        var qs = params.toString();
        return pageUrl + (qs ? '?' + qs : '');
    }

    BX.Belveb.Awards.create = function (payload) {
        var state = payload.state || {};
        var pageUrl = payload.pageUrl || '/employers/awards/';
        var signed = payload.signed || '';
        var images = payload.images || '';
        var pageSize = Number(payload.pageSize) || 12;

        return {
            data: function () {
                return {
                    tabs: state.tabs || [],
                    tab: state.tab || '',
                    banner: state.banner || { title: '', tizer: '', textHtml: '', image: '' },
                    items: state.items || [],
                    total: Number(state.total) || 0,
                    page: Number(state.page) || 1,
                    pages: Number(state.pages) || 1,
                    year: Number(state.year) || 0,
                    department: state.department || '',
                    years: state.years || [],
                    departments: state.departments || [],
                    deptOpen: false,
                    deptQuery: '',
                    status: state.status || 'ready',
                    busy: false,
                    seq: 0,
                    skeletonTimer: null,
                    showSkeleton: false,
                    showBannerSkeleton: false,
                    lockedHeight: '',
                    pending: null,
                    pageSize: pageSize,
                    switchBanner: false,
                };
            },
            computed: {
                pagerLabels: function () {
                    return {
                        nav: message('BELVEB_AWARDS_PAGER_NAV'),
                        prev: message('BELVEB_AWARDS_PAGER_PREV'),
                        next: message('BELVEB_AWARDS_PAGER_NEXT'),
                    };
                },
                yearOptions: function () {
                    var options = [{id: '0', label: message('BELVEB_AWARDS_ALL_YEARS')}];
                    (this.years || []).forEach(function (year) {
                        options.push({id: String(year), label: String(year)});
                    });
                    return options;
                },
                filteredDepartments: function () {
                    var query = this.deptQuery.trim().toLowerCase();
                    if (query === '') {
                        return this.departments || [];
                    }
                    return (this.departments || []).filter(function (name) {
                        return String(name).toLowerCase().indexOf(query) !== -1;
                    });
                },
                skelCount: function () {
                    var n = this.items.length;
                    if (n < 3) {
                        n = 3;
                    }
                    if (n > this.pageSize) {
                        n = this.pageSize;
                    }
                    return Math.ceil(n / 3) * 3;
                },
            },
            methods: {
                text: message,
                icon: function (name) {
                    return images + 'icon-' + name + '.svg';
                },
                onTabClick: function (event, code) {
                    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                        return;
                    }
                    event.preventDefault();
                    this.setTab(code);
                },
                setTab: function (code) {
                    if (code === this.tab || this.busy) {
                        return;
                    }
                    this.navigate({ tab: code, page: 1, year: 0, department: '' }, { push: true, banner: true });
                },
                setPage: function (n) {
                    if (n === this.page || this.busy) {
                        return;
                    }
                    this.navigate(this.target(n), { push: true, scroll: true });
                },
                setYear: function (year) {
                    year = parseInt(year, 10) || 0;
                    if (year === this.year || this.busy) {
                        return;
                    }
                    this.navigate(this.target(1, year, this.department), { push: true });
                },
                setDepartment: function (department) {
                    department = department || '';
                    this.deptOpen = false;
                    this.deptQuery = '';
                    if (department === this.department || this.busy) {
                        return;
                    }
                    this.navigate(this.target(1, this.year, department), { push: true });
                },
                toggleDept: function () {
                    this.deptOpen = !this.deptOpen;
                    this.deptQuery = '';
                    if (!this.deptOpen) {
                        return;
                    }
                    var self = this;
                    this.$nextTick(function () {
                        if (self.$refs.deptSearch) {
                            self.$refs.deptSearch.focus();
                        }
                    });
                },
                target: function (page, year, department) {
                    return {
                        tab: this.tab,
                        page: page,
                        year: year === undefined ? this.year : year,
                        department: department === undefined ? this.department : department,
                    };
                },
                navigate: function (target, opts) {
                    opts = opts || {};
                    if (opts.push) {
                        history.pushState({ awards: JSON.parse(JSON.stringify(target)) }, '', urlFor(pageUrl, target));
                    }
                    this.load(target, opts);
                },
                lockHeight: function () {
                    var grid = this.$refs.grid;
                    this.lockedHeight = grid ? grid.offsetHeight + 'px' : '';
                },
                unlockHeight: function () {
                    this.lockedHeight = '';
                },
                scheduleSkeleton: function (banner) {
                    var self = this;
                    this.clearSkeleton(false);
                    this.switchBanner = !!banner;
                    this.skeletonTimer = setTimeout(function () {
                        self.showSkeleton = true;
                        self.showBannerSkeleton = self.switchBanner;
                    }, SKELETON_MS);
                },
                clearSkeleton: function (hide) {
                    if (this.skeletonTimer) {
                        clearTimeout(this.skeletonTimer);
                        this.skeletonTimer = null;
                    }
                    if (hide !== false) {
                        this.showSkeleton = false;
                        this.showBannerSkeleton = false;
                    }
                },
                apply: function (data) {
                    this.tab = data.tab || this.tab;
                    this.banner = data.banner || this.banner;
                    this.items = data.items || [];
                    this.total = Number(data.total) || 0;
                    this.page = Number(data.page) || 1;
                    this.pages = Number(data.pages) || 1;
                    this.year = Number(data.year) || 0;
                    this.department = data.department || '';
                    this.years = data.years || [];
                    this.departments = data.departments || [];
                    this.status = data.status || 'ready';
                },
                load: function (target, opts) {
                    var seq = ++this.seq;
                    var self = this;
                    var previous = {
                        tab: this.tab,
                        page: this.page,
                        year: this.year,
                        department: this.department,
                    };
                    this.tab = target.tab;
                    this.page = target.page;
                    this.year = Number(target.year) || 0;
                    this.department = target.department || '';
                    this.deptOpen = false;
                    this.deptQuery = '';
                    this.busy = true;
                    this.pending = target;
                    this.lockHeight();
                    this.scheduleSkeleton(opts && opts.banner);
                    return run('list', {
                        tab: target.tab,
                        page: target.page,
                        year: target.year,
                        department: target.department,
                    }, signed).then(function (data) {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.apply(data);
                        var current = { tab: String(self.tab), page: Number(self.page), year: Number(self.year), department: String(self.department || '') };
                        history.replaceState({ awards: current }, '', urlFor(pageUrl, current));
                        self.clearSkeleton();
                        self.busy = false;
                        self.$nextTick(function () {
                            self.unlockHeight();
                            if (opts && opts.scroll) {
                                var grid = self.$refs.grid;
                                if (grid && grid.scrollIntoView) {
                                    grid.scrollIntoView({ block: 'start' });
                                }
                                var first = grid && grid.querySelector('[data-awards-card]');
                                if (first && first.focus) {
                                    first.focus();
                                }
                            }
                        });
                    }, function (error) {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.clearSkeleton();
                        self.busy = false;
                        self.unlockHeight();
                        self.tab = previous.tab;
                        self.page = previous.page;
                        self.year = previous.year;
                        self.department = previous.department;
                        history.replaceState({ awards: previous }, '', urlFor(pageUrl, previous));
                        if (authLost(error)) {
                            return;
                        }
                        if (self.switchBanner) {
                            self.banner = { title: '', tizer: '', textHtml: '', image: '' };
                        }
                        self.status = 'error';
                    });
                },
                retry: function () {
                    if (this.pending) {
                        this.load(this.pending, { banner: this.switchBanner });
                    }
                },
                onPopState: function () {
                    var target = parseUrl(location.search, this.tabs);
                    if (target.tab === this.tab && target.page === this.page && target.year === this.year && target.department === this.department && this.status !== 'error') {
                        return;
                    }
                    this.load(target, { push: false, banner: target.tab !== this.tab });
                },
            },
            mounted: function () {
                var self = this;
                var current = {
                    tab: String(this.tab),
                    page: Number(this.page),
                    year: Number(this.year),
                    department: String(this.department || ''),
                };
                history.replaceState({ awards: current }, '', urlFor(pageUrl, current));
                window.addEventListener('popstate', this.onPopState);
                this.onDocClick = function (event) {
                    if (!self.deptOpen || (self.$refs.dept && self.$refs.dept.contains(event.target))) {
                        return;
                    }
                    self.deptOpen = false;
                    self.deptQuery = '';
                };
                document.addEventListener('click', this.onDocClick);
            },
            beforeUnmount: function () {
                window.removeEventListener('popstate', this.onPopState);
                document.removeEventListener('click', this.onDocClick);
                this.clearSkeleton();
            },
            template: '#awards-page',
        };
    };

    BX.ready(function () {
        var node = document.getElementById('awards-data');
        var root = document.getElementById('awards-root');
        if (!node || !root || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var payload = JSON.parse(node.textContent);
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp(BX.Belveb.Awards.create(payload));
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.mount('#awards-root');
    });
})();
