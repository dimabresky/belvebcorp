(function () {
    'use strict';

    BX.namespace('BX.Belveb.NotifyList');

    var DEBOUNCE_MS = 400;
    var SKELETON_MS = 300;
    var TIMEOUT_MS = 15000;
    var BACKOFF_MAX = 300;
    var TICK_MS = 60000;

    function message(key, replace) {
        var text = BX.message(key) || '';
        if (!replace) {
            return text;
        }
        Object.keys(replace).forEach(function (token) {
            text = text.split(token).join(String(replace[token]));
        });
        return text;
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

    function run(action, data) {
        return new Promise(function (resolve, reject) {
            var settled = false;
            var timer = setTimeout(function () {
                if (settled) {
                    return;
                }
                settled = true;
                reject({ timeout: true });
            }, TIMEOUT_MS);
            BX.ajax.runComponentAction('belveb:notify', action, {
                mode: 'class',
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

    BX.Belveb.NotifyList.create = function (payload) {
        var state = payload.state || {};
        var images = payload.images || '';
        var Format = BX.Belveb.NotifyFormat || {};

        return {
            data: function () {
                var counts = state.counts || {};
                return {
                    items: state.items || [],
                    total: Number(state.total) || 0,
                    page: Number(state.page) || 1,
                    pages: Number(state.pages) || 1,
                    counts: {
                        all: Number(counts.all) || 0,
                        unread: Number(counts.unread) || 0,
                        read: Number(counts.read) || 0,
                    },
                    latestId: Number(state.latestId) || 0,
                    tab: state.tab || 'all',
                    q: state.q || '',
                    qInput: state.q || '',
                    nowIso: state.now || '',
                    status: state.status || 'ready',
                    pollAfter: Number(payload.poll) || 30,
                    pageSize: Number(payload.pageSize) || 20,
                    selected: {},
                    busy: false,
                    confirmOpen: false,
                    newer: 0,
                    seq: 0,
                    searchTimer: null,
                    pollTimer: null,
                    backoff: 0,
                    skeletonTimer: null,
                    showSkeleton: false,
                    receivedAt: Date.now(),
                    tick: 0,
                    tickTimer: null,
                    snapshot: null,
                };
            },
            computed: {
                tabs: function () {
                    return [
                        { id: 'all', count: this.counts.all, label: message('BELVEB_NOTIFY_LIST_TAB_ALL', { '#COUNT#': this.counts.all }) },
                        { id: 'unread', count: this.counts.unread, label: message('BELVEB_NOTIFY_LIST_TAB_UNREAD', { '#COUNT#': this.counts.unread }) },
                        { id: 'read', count: this.counts.read, label: message('BELVEB_NOTIFY_LIST_TAB_READ', { '#COUNT#': this.counts.read }) },
                    ];
                },
                selectedIds: function () {
                    return Object.keys(this.selected).filter(function (id) {
                        return this.selected[id];
                    }, this).map(Number);
                },
                selectedCount: function () {
                    return this.selectedIds.length;
                },
                allSelected: function () {
                    return this.items.length > 0 && this.selectedCount === this.items.length;
                },
                canMarkRead: function () {
                    var selected = this.selected;
                    return this.items.some(function (item) {
                        return selected[item.id] && !item.isRead;
                    });
                },
                selectAllLabel: function () {
                    return message('BELVEB_NOTIFY_LIST_SELECT_ALL', { '#COUNT#': this.items.length });
                },
                pagerLabels: function () {
                    return {
                        nav: message('BELVEB_NOTIFY_LIST_PAGER_NAV'),
                        prev: message('BELVEB_NOTIFY_LIST_PAGER_PREV'),
                        next: message('BELVEB_NOTIFY_LIST_PAGER_NEXT'),
                    };
                },
            },
            watch: {
                selectedCount: function () {
                    this.$nextTick(this.syncIndeterminate);
                },
                items: function () {
                    this.$nextTick(this.syncIndeterminate);
                },
            },
            methods: {
                text: message,
                icon: function (name) {
                    return images + 'icon-' + name + '.svg';
                },
                isMeetingCancelled: function (item) {
                    return item.type === 'meeting'
                        && item.view
                        && item.view.kind === 'cancelled';
                },
                typeIcon: function (item) {
                    if (this.isMeetingCancelled(item)) {
                        return this.icon('meeting-cancelled');
                    }
                    return this.icon(item.type === 'birthday' ? 'cake' : 'office');
                },
                typeIconSize: function (item) {
                    return this.isMeetingCancelled(item) ? 25 : 16;
                },
                sourceClass: function (item) {
                    if (item.type === 'urgent') {
                        return 'bg-danger';
                    }
                    if (item.type === 'birthday') {
                        return 'bg-notify-birthday';
                    }
                    if (this.isMeetingCancelled(item)) {
                        return '';
                    }
                    return 'bg-primary';
                },
                cardClass: function (item) {
                    if (this.isSelected(item.id)) {
                        return 'bg-notify-selected border-notify-selected-border';
                    }
                    if (!item.isRead) {
                        return 'bg-tint border-primary';
                    }
                    return 'bg-surface border-muted-soft';
                },
                isSelected: function (id) {
                    return !!this.selected[id];
                },
                cardTitle: function (item) {
                    if (item.type === 'meeting') {
                        var kind = item.view && item.view.kind;
                        if (kind === 'moved') {
                            return message('BELVEB_NOTIFY_LIST_MEETING_MOVED');
                        }
                        if (kind === 'changed') {
                            return message('BELVEB_NOTIFY_LIST_MEETING_CHANGED');
                        }
                        if (kind === 'cancelled') {
                            return message('BELVEB_NOTIFY_LIST_MEETING_CANCELLED');
                        }
                        if (kind === 'invite') {
                            return message('BELVEB_NOTIFY_LIST_MEETING_INVITE');
                        }
                        return message('BELVEB_NOTIFY_LIST_MEETING');
                    }
                    if (item.type === 'birthday') {
                        return item.view && item.view.author ? item.view.author.name : '';
                    }
                    return item.view && item.view.title ? item.view.title : '';
                },
                meetingText: function (item) {
                    var view = item.view || {};
                    var author = view.author && view.author.name ? view.author.name : '';
                    var kind = view.kind || '';
                    if (kind === 'cancelled') {
                        return message('BELVEB_NOTIFY_LIST_MEETING_CANCELLED_TEXT', {
                            '#AUTHOR#': author,
                            '#TITLE#': view.title || '',
                        });
                    }
                    if ((kind === 'changed' || kind === 'moved') && view.changeSummary) {
                        return view.changeSummary;
                    }
                    return message('BELVEB_NOTIFY_LIST_MEETING_TEXT', {
                        '#AUTHOR#': author,
                        '#TITLE#': view.title || '',
                    });
                },
                meetingOthers: function (item) {
                    var n = item.view && item.view.othersCount ? Number(item.view.othersCount) : 0;
                    if (n < 1) {
                        return '';
                    }
                    var key = Format.plural
                        ? Format.plural(n, 'BELVEB_NOTIFY_LIST_MEETING_OTHERS_ONE', 'BELVEB_NOTIFY_LIST_MEETING_OTHERS_FEW', 'BELVEB_NOTIFY_LIST_MEETING_OTHERS_MANY')
                        : 'BELVEB_NOTIFY_LIST_MEETING_OTHERS_MANY';
                    return message(key, { '#N#': n });
                },
                urgentSource: function (item) {
                    if (item.view && item.view.author && item.view.author.name) {
                        return item.view.author.name;
                    }
                    return message('BELVEB_NOTIFY_LIST_FROM_ADMIN');
                },
                relativeTime: function (item) {
                    this.tick;
                    if (!Format.relative) {
                        return '';
                    }
                    return Format.relative(item.createdAt, this.nowIso, Date.now() - this.receivedAt);
                },
                absoluteTime: function (item) {
                    return Format.absolute ? Format.absolute(item.createdAt) : '';
                },
                toast: function (kind, key) {
                    if (BX.BelvebToast) {
                        BX.BelvebToast.show(kind, message(key));
                    }
                },
                syncIndeterminate: function () {
                    var el = this.$refs.selectAll;
                    if (el) {
                        el.indeterminate = this.selectedCount > 0 && this.selectedCount < this.items.length;
                    }
                },
                toggleAll: function (event) {
                    var next = {};
                    if (event.target.checked) {
                        this.items.forEach(function (item) {
                            next[item.id] = true;
                        });
                    }
                    this.selected = next;
                },
                toggleOne: function (id, event) {
                    var next = Object.assign({}, this.selected);
                    if (event.target.checked) {
                        next[id] = true;
                    } else {
                        delete next[id];
                    }
                    this.selected = next;
                },
                onHtmlClick: function (event) {
                    event.stopPropagation();
                },
                onCardClick: function (event, item) {
                    if (event.target.closest('a, input, button')) {
                        return;
                    }
                    if (item.isRead || this.busy) {
                        return;
                    }
                    this.markReadIds([item.id], false);
                },
                writeUrl: function () {
                    var params = new URLSearchParams();
                    if (this.tab !== 'all') {
                        params.set('tab', this.tab);
                    }
                    if (this.q) {
                        params.set('q', this.q);
                    }
                    if (this.page > 1) {
                        params.set('page', String(this.page));
                    }
                    var qs = params.toString();
                    history.replaceState(null, '', location.pathname + (qs ? '?' + qs : ''));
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
                applyPage: function (data) {
                    this.items = data.items || [];
                    this.total = Number(data.total) || 0;
                    this.page = Number(data.page) || 1;
                    this.pages = Number(data.pages) || 1;
                    if (typeof data.latestId === 'number') {
                        this.latestId = data.latestId;
                    }
                    if (data.now) {
                        this.nowIso = data.now;
                        this.receivedAt = Date.now();
                    }
                    this.selected = {};
                    this.status = this.items.length ? 'ready' : (this.q ? 'notFound' : 'empty');
                    this.writeUrl();
                },
                applyCounts: function (data) {
                    this.counts = {
                        all: Number(data.all) || 0,
                        unread: Number(data.unread) || 0,
                        read: Number(data.read) || 0,
                    };
                    this.newer = Number(data.newer) || 0;
                    var self = this;
                    this.$nextTick(function () {
                        self.placeTabs(true);
                    });
                    if (typeof data.latestId === 'number' && data.latestId > this.latestId) {
                        this.latestId = data.latestId;
                    }
                },
                load: function (opts) {
                    var seq = ++this.seq;
                    var self = this;
                    var scroll = opts && opts.scroll;
                    this.busy = true;
                    this.scheduleSkeleton();
                    return run('list', {
                        page: this.page,
                        limit: this.pageSize,
                        filter: this.tab,
                        q: this.q,
                    }).then(function (data) {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.applyPage(data);
                        self.clearSkeleton();
                        self.busy = false;
                        self.backoff = 0;
                        if (scroll) {
                            var root = document.querySelector('[data-notify-list]');
                            if (root && root.scrollIntoView) {
                                root.scrollIntoView({ block: 'start' });
                            }
                            self.$nextTick(function () {
                                var first = root && root.querySelector('[data-notify-id] [role="button"]');
                                if (first && first.focus) {
                                    first.focus();
                                }
                            });
                        }
                        return run('counts', { q: self.q, afterId: self.latestId }).then(function (counts) {
                            if (seq !== self.seq) {
                                return;
                            }
                            self.applyCounts(counts);
                        }, function () {});
                    }, function (error) {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.clearSkeleton();
                        self.busy = false;
                        if (authLost(error)) {
                            return;
                        }
                        self.status = 'error';
                    });
                },
                retry: function () {
                    this.load();
                },
                setTab: function (tab) {
                    var self = this;
                    if (tab === this.tab || this.busy) {
                        return;
                    }
                    this.tab = tab;
                    this.page = 1;
                    this.selected = {};
                    this.$nextTick(function () {
                        self.placeTabs(true);
                    });
                    this.load();
                },
                placeTabs: function (animate) {
                    var bar = this.$el && this.$el.querySelector('.notify-list-tabs');
                    var thumb = bar && bar.querySelector('.notify-list-tabs__thumb');
                    var active = bar && bar.querySelector('.notify-list-tab[aria-selected="true"]');
                    if (!bar || !thumb || !active) {
                        return;
                    }
                    var top = active.offsetTop + 'px';
                    var height = active.offsetHeight + 'px';
                    var width = active.offsetWidth + 'px';
                    var transform = 'translateX(' + active.offsetLeft + 'px)';
                    if (
                        thumb.style.top === top
                        && thumb.style.height === height
                        && thumb.style.width === width
                        && thumb.style.transform === transform
                    ) {
                        bar.classList.add('is-ready');
                        return;
                    }
                    if (!animate) {
                        thumb.style.transition = 'none';
                    }
                    thumb.style.top = top;
                    thumb.style.height = height;
                    thumb.style.width = width;
                    thumb.style.transform = transform;
                    if (!animate) {
                        thumb.offsetWidth;
                        thumb.style.transition = '';
                    }
                    bar.classList.add('is-ready');
                },
                setPage: function (page) {
                    if (page === this.page || this.busy) {
                        return;
                    }
                    this.page = page;
                    this.selected = {};
                    this.load({ scroll: true });
                },
                onSearchInput: function (event) {
                    var self = this;
                    this.qInput = event.target.value;
                    if (this.searchTimer) {
                        clearTimeout(this.searchTimer);
                    }
                    this.searchTimer = setTimeout(function () {
                        self.applySearch();
                    }, DEBOUNCE_MS);
                },
                applySearch: function () {
                    var q = this.qInput.trim().replace(/\s+/g, ' ');
                    if (q.length === 1) {
                        return;
                    }
                    this.q = q;
                    this.page = 1;
                    this.selected = {};
                    this.load();
                },
                markReadIds: function (ids, resetSelection) {
                    var self = this;
                    if (!ids.length || this.busy) {
                        return;
                    }
                    this.snapshot = this.items.map(function (item) {
                        return { id: item.id, isRead: item.isRead };
                    });
                    this.items = this.items.map(function (item) {
                        if (ids.indexOf(item.id) === -1) {
                            return item;
                        }
                        return Object.assign({}, item, { isRead: true });
                    });
                    this.busy = true;
                    run('read', { ids: ids }).then(function (data) {
                        self.busy = false;
                        self.snapshot = null;
                        if (resetSelection) {
                            self.selected = {};
                        }
                        if (data && data.unread !== undefined) {
                            self.counts.unread = Number(data.unread) || 0;
                            self.counts.read = Math.max(0, self.counts.all - self.counts.unread);
                        }
                        if (self.tab === 'unread') {
                            self.load();
                            return;
                        }
                        run('counts', { q: self.q, afterId: self.latestId }).then(function (counts) {
                            self.applyCounts(counts);
                        }, function () {});
                    }, function () {
                        self.busy = false;
                        if (self.snapshot) {
                            var prev = {};
                            self.snapshot.forEach(function (row) {
                                prev[row.id] = row.isRead;
                            });
                            self.items = self.items.map(function (item) {
                                if (prev[item.id] === undefined) {
                                    return item;
                                }
                                return Object.assign({}, item, { isRead: prev[item.id] });
                            });
                            self.snapshot = null;
                        }
                        self.toast('error', 'BELVEB_NOTIFY_LIST_READ_FAILED');
                    });
                },
                markSelectedRead: function () {
                    var ids = this.items.filter(function (item) {
                        return this.selected[item.id] && !item.isRead;
                    }, this).map(function (item) {
                        return item.id;
                    });
                    this.markReadIds(ids, true);
                },
                askDelete: function () {
                    if (this.selectedCount < 1) {
                        return;
                    }
                    this.confirmOpen = true;
                },
                confirmDelete: function () {
                    var self = this;
                    var ids = this.selectedIds.slice();
                    this.confirmOpen = false;
                    if (!ids.length) {
                        return;
                    }
                    this.busy = true;
                    run('hide', { ids: ids }).then(function () {
                        self.busy = false;
                        self.toast('success', ids.length === 1 ? 'BELVEB_NOTIFY_LIST_DELETED_ONE' : 'BELVEB_NOTIFY_LIST_DELETED_MANY');
                        if (self.items.length === ids.length && self.page > 1) {
                            self.page -= 1;
                        }
                        self.load();
                    }, function () {
                        self.busy = false;
                        self.toast('error', 'BELVEB_NOTIFY_LIST_DELETE_FAILED');
                    });
                },
                showNewer: function () {
                    this.page = 1;
                    this.newer = 0;
                    this.selected = {};
                    this.load();
                },
                schedulePoll: function (seconds) {
                    var self = this;
                    this.clearPoll();
                    this.pollTimer = setTimeout(function () {
                        self.poll();
                    }, Math.max(1, seconds) * 1000);
                },
                clearPoll: function () {
                    if (this.pollTimer) {
                        clearTimeout(this.pollTimer);
                        this.pollTimer = null;
                    }
                },
                poll: function () {
                    var self = this;
                    if (document.hidden) {
                        this.schedulePoll(this.pollAfter);
                        return;
                    }
                    run('counts', { q: this.q, afterId: this.latestId }).then(function (data) {
                        self.applyCounts(data);
                        self.backoff = 0;
                        self.schedulePoll(self.pollAfter);
                    }, function (error) {
                        if (authLost(error)) {
                            return;
                        }
                        self.backoff = Math.min(self.backoff ? self.backoff * 2 : self.pollAfter * 2, BACKOFF_MAX);
                        self.schedulePoll(self.backoff);
                    });
                },
                onVisibility: function () {
                    if (!document.hidden) {
                        this.poll();
                    }
                },
                scrollFromQuery: function () {
                    if (new URLSearchParams(location.search).get('scroll') !== 'list') {
                        return;
                    }
                    var root = document.querySelector('[data-notify-list]');
                    if (!root || !root.scrollIntoView) {
                        return;
                    }
                    this.$nextTick(function () {
                        root.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                },
                startTick: function () {
                    var self = this;
                    this.stopTick();
                    this.tickTimer = setInterval(function () {
                        self.tick += 1;
                    }, TICK_MS);
                },
                stopTick: function () {
                    if (this.tickTimer) {
                        clearInterval(this.tickTimer);
                        this.tickTimer = null;
                    }
                },
            },
            mounted: function () {
                var self = this;
                document.addEventListener('visibilitychange', this.onVisibility);
                this.onTabsResize = function () {
                    self.placeTabs(false);
                };
                window.addEventListener('resize', this.onTabsResize);
                this.schedulePoll(this.pollAfter);
                this.startTick();
                this.$nextTick(function () {
                    self.syncIndeterminate();
                    self.placeTabs(false);
                });
                this.scrollFromQuery();
            },
            beforeUnmount: function () {
                document.removeEventListener('visibilitychange', this.onVisibility);
                if (this.onTabsResize) {
                    window.removeEventListener('resize', this.onTabsResize);
                }
                this.clearPoll();
                this.stopTick();
                this.clearSkeleton();
                if (this.searchTimer) {
                    clearTimeout(this.searchTimer);
                }
            },
            template: '#notify-list',
        };
    };

    BX.Belveb.NotifyList.mount = function () {
        var node = document.getElementById('notify-list-data');
        var root = document.getElementById('notify-list-root');
        if (!node || !root || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        if (BX.Belveb.NotifyList.app) {
            BX.Belveb.NotifyList.app.unmount();
            BX.Belveb.NotifyList.app = null;
        }
        var payload = JSON.parse(node.textContent);
        var start = function () {
            if (BX.Belveb.NotifyList.app) {
                return;
            }
            var bitrixVue = BX.Vue3.BitrixVue;
            var app = bitrixVue.createApp(BX.Belveb.NotifyList.create(payload));
            Object.keys(bitrixVue.components).forEach(function (name) {
                app.component(name, bitrixVue.getMutableComponent(name));
            });
            if (BX.BelvebModal) {
                BX.BelvebModal.install(app);
            }
            app.mount('#notify-list-root');
            BX.Belveb.NotifyList.app = app;
        };
        if (BX.BelvebModal || !payload.modalJs) {
            start();
            return;
        }
        BX.load([payload.modalJs], start, document, start);
    };

    BX.ready(function () {
        BX.Belveb.NotifyList.mount();
    });
})();
