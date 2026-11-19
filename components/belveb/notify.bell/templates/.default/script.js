(function () {
    'use strict';

    BX.namespace('BX.Belveb.NotifyBell');

    var MAX_ITEMS = 50;
    var PAGE_SIZE = 10;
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

    function plural(n, one, few, many) {
        var mod10 = n % 10;
        var mod100 = n % 100;
        if (mod10 === 1 && mod100 !== 11) {
            return one;
        }
        if (mod10 >= 2 && mod10 <= 4 && (mod100 < 10 || mod100 >= 20)) {
            return few;
        }
        return many;
    }

    function stamp(iso) {
        var match = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/);
        if (!match) {
            return null;
        }
        return {
            y: +match[1],
            mo: +match[2],
            d: +match[3],
            h: +match[4],
            mi: +match[5],
            utc: Date.UTC(+match[1], +match[2] - 1, +match[3], +match[4], +match[5]),
        };
    }

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function dateLabel(parts, withYear) {
        var month = message('BELVEB_NOTIFY_BELL_MONTH_' + parts.mo);
        var label = parts.d + ' ' + month;
        return withYear ? label + ' ' + parts.y : label;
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

    BX.Belveb.NotifyBell.create = function (payload) {
        var state = payload.state || {};
        var images = payload.images || '';

        return {
            data: function () {
                return {
                    open: false,
                    shaking: false,
                    unread: Number(state.unread) || 0,
                    latestId: Number(state.latestId) || 0,
                    seenId: Number(state.seenId) || 0,
                    pollAfter: Number(payload.poll) || 30,
                    listUrl: payload.listUrl || '/profile/notifications/',
                    tab: 'all',
                    panelStatus: 'loading',
                    showSkeleton: false,
                    retrying: false,
                    items: [],
                    nextCursor: null,
                    pagedCount: 0,
                    nowIso: '',
                    receivedAt: 0,
                    tick: 0,
                    loadingMore: false,
                    moreError: false,
                    busyIds: {},
                    busyAll: false,
                    stopped: false,
                    pollTimer: null,
                    skeletonTimer: null,
                    tickTimer: null,
                    observer: null,
                    backoff: 0,
                };
            },
            computed: {
                badgeText: function () {
                    if (this.unread < 1) {
                        return '';
                    }
                    return this.unread > 99 ? '99+' : String(this.unread);
                },
                buttonLabel: function () {
                    if (this.unread < 1) {
                        return message('BELVEB_NOTIFY_BELL_BUTTON');
                    }
                    return message('BELVEB_NOTIFY_BELL_BUTTON_UNREAD', { '#COUNT#': this.unread });
                },
                groups: function () {
                    this.tick;
                    var now = stamp(this.nowIso);
                    var groups = [];
                    var index = {};
                    this.items.forEach(function (item) {
                        var created = stamp(item.createdAt);
                        var key = 'date';
                        var title = item.createdAt;
                        if (now && created) {
                            var diff = (Date.UTC(now.y, now.mo - 1, now.d) - Date.UTC(created.y, created.mo - 1, created.d)) / 86400000;
                            if (diff === 0) {
                                key = 'today';
                                title = message('BELVEB_NOTIFY_BELL_TODAY');
                            } else if (diff === 1) {
                                key = 'yesterday';
                                title = message('BELVEB_NOTIFY_BELL_YESTERDAY');
                            } else {
                                key = created.y + '-' + created.mo + '-' + created.d;
                                title = dateLabel(created, created.y !== now.y);
                            }
                        }
                        if (!index[key]) {
                            index[key] = { key: key, title: title, items: [] };
                            groups.push(index[key]);
                        }
                        index[key].items.push(item);
                    });
                    return groups;
                },
                atLimit: function () {
                    return this.pagedCount >= MAX_ITEMS && this.nextCursor !== null;
                },
                canObserveMore: function () {
                    return this.panelStatus === 'list'
                        && this.nextCursor !== null
                        && !this.atLimit
                        && !this.loadingMore
                        && !this.moreError;
                },
            },
            methods: {
                text: message,
                icon: function (name) {
                    return images + 'icon-' + name + '.svg';
                },
                isBusy: function (id) {
                    return !!this.busyIds[id];
                },
                sourceClass: function (item) {
                    if (item.type === 'urgent') {
                        return 'bg-danger';
                    }
                    return 'bg-primary';
                },
                cardTitle: function (item) {
                    if (item.type === 'meeting') {
                        var kind = item.view && item.view.kind;
                        if (kind === 'moved') {
                            return message('BELVEB_NOTIFY_BELL_MEETING_MOVED');
                        }
                        if (kind === 'cancelled') {
                            return message('BELVEB_NOTIFY_BELL_MEETING');
                        }
                        return message('BELVEB_NOTIFY_BELL_MEETING_INVITE');
                    }
                    if (item.type === 'birthday') {
                        return item.view && item.view.author ? item.view.author.name : '';
                    }
                    return item.view && item.view.title ? item.view.title : '';
                },
                meetingText: function (item) {
                    var view = item.view || {};
                    var author = view.author && view.author.name ? view.author.name : '';
                    return message('BELVEB_NOTIFY_BELL_MEETING_TEXT', {
                        '#AUTHOR#': author,
                        '#TITLE#': view.title || '',
                    });
                },
                meetingOthers: function (item) {
                    var n = item.view && item.view.othersCount ? Number(item.view.othersCount) : 0;
                    if (n < 1) {
                        return '';
                    }
                    return message(plural(
                        n,
                        'BELVEB_NOTIFY_BELL_MEETING_OTHERS_ONE',
                        'BELVEB_NOTIFY_BELL_MEETING_OTHERS_FEW',
                        'BELVEB_NOTIFY_BELL_MEETING_OTHERS_MANY'
                    ), { '#N#': n });
                },
                urgentSource: function (item) {
                    if (item.view && item.view.author && item.view.author.name) {
                        return item.view.author.name;
                    }
                    return message('BELVEB_NOTIFY_BELL_FROM_ADMIN');
                },
                relativeTime: function (item) {
                    this.tick;
                    var created = stamp(item.createdAt);
                    var now = stamp(this.nowIso);
                    if (!created || !now) {
                        return '';
                    }
                    var elapsed = (now.utc + Math.max(0, Date.now() - this.receivedAt)) - created.utc;
                    var minutes = Math.floor(elapsed / 60000);
                    if (minutes < 1) {
                        return message('BELVEB_NOTIFY_BELL_JUST_NOW');
                    }
                    if (minutes < 60) {
                        return message(plural(
                            minutes,
                            'BELVEB_NOTIFY_BELL_MINUTES_ONE',
                            'BELVEB_NOTIFY_BELL_MINUTES_FEW',
                            'BELVEB_NOTIFY_BELL_MINUTES_MANY'
                        ), { '#N#': minutes });
                    }
                    var hours = Math.floor(minutes / 60);
                    if (hours < 24) {
                        var dayDiff = (Date.UTC(now.y, now.mo - 1, now.d) - Date.UTC(created.y, created.mo - 1, created.d)) / 86400000;
                        if (dayDiff === 0) {
                            return message(plural(
                                hours,
                                'BELVEB_NOTIFY_BELL_HOURS_ONE',
                                'BELVEB_NOTIFY_BELL_HOURS_FEW',
                                'BELVEB_NOTIFY_BELL_HOURS_MANY'
                            ), { '#N#': hours });
                        }
                    }
                    var time = pad(created.h) + ':' + pad(created.mi);
                    var dayDiff2 = (Date.UTC(now.y, now.mo - 1, now.d) - Date.UTC(created.y, created.mo - 1, created.d)) / 86400000;
                    if (dayDiff2 === 1) {
                        return message('BELVEB_NOTIFY_BELL_YESTERDAY') + ' ' + message('BELVEB_NOTIFY_BELL_AT') + ' ' + time;
                    }
                    return dateLabel(created, created.y !== now.y) + ' ' + message('BELVEB_NOTIFY_BELL_AT') + ' ' + time;
                },
                applyUnread: function (unread) {
                    if (typeof unread === 'number') {
                        this.unread = unread;
                    }
                },
                failAuth: function (error) {
                    if (authLost(error)) {
                        this.stopped = true;
                        this.clearPoll();
                        return true;
                    }
                    return false;
                },
                toast: function (kind, key) {
                    if (window.BX && BX.BelvebToast && typeof BX.BelvebToast.show === 'function') {
                        BX.BelvebToast.show(kind, message(key));
                    }
                },
                toggle: function () {
                    if (this.open) {
                        this.close(false);
                        return;
                    }
                    this.openPanel();
                },
                openPanel: function () {
                    this.open = true;
                    this.shaking = false;
                    this.loadList(true);
                    var self = this;
                    run('unread', {}).then(function (data) {
                        self.applyUnread(data.unread);
                        var latest = Number(data.latestId) || 0;
                        self.latestId = Math.max(self.latestId, latest);
                        self.markSeen();
                    }, function (error) {
                        if (!self.failAuth(error)) {
                            self.markSeen();
                        }
                    });
                    this.$nextTick(function () {
                        var title = document.getElementById('notify-bell-title');
                        if (title) {
                            title.focus();
                        }
                        self.watchMore();
                    });
                },
                close: function (restoreFocus) {
                    this.open = false;
                    this.showSkeleton = false;
                    this.clearSkeleton();
                    this.unwatchMore();
                    this.stopTick();
                    if (restoreFocus) {
                        var button = document.querySelector('[data-notify-bell-button]');
                        if (button) {
                            button.focus();
                        }
                    }
                },
                setTab: function (tab) {
                    if (this.tab === tab) {
                        return;
                    }
                    this.tab = tab;
                    this.loadList(true);
                },
                loadList: function (reset) {
                    var self = this;
                    if (reset) {
                        this.panelStatus = 'loading';
                        this.showSkeleton = false;
                        this.retrying = true;
                        this.moreError = false;
                        this.nextCursor = null;
                        this.pagedCount = 0;
                        this.clearSkeleton();
                        this.skeletonTimer = setTimeout(function () {
                            if (self.panelStatus === 'loading') {
                                self.showSkeleton = true;
                            }
                        }, SKELETON_MS);
                    }
                    var cursor = reset ? 0 : this.nextCursor;
                    run('list', {
                        cursor: cursor || 0,
                        limit: PAGE_SIZE,
                        filter: this.tab === 'unread' ? 'unread' : 'all',
                    }).then(function (data) {
                        self.retrying = false;
                        self.clearSkeleton();
                        self.showSkeleton = false;
                        self.applyUnread(data.unread);
                        if (data.now) {
                            self.nowIso = data.now;
                            self.receivedAt = Date.now();
                        }
                        var incoming = data.items || [];
                        if (reset) {
                            self.items = incoming.slice();
                            self.pagedCount = incoming.length;
                            self.nextCursor = data.nextCursor === undefined ? null : data.nextCursor;
                            self.panelStatus = incoming.length ? 'list' : 'empty';
                            self.startTick();
                            self.$nextTick(function () {
                                self.watchMore();
                            });
                            return;
                        }
                        self.items = self.items.concat(incoming);
                        self.pagedCount += incoming.length;
                        self.nextCursor = data.nextCursor === undefined ? null : data.nextCursor;
                        self.loadingMore = false;
                        self.moreError = false;
                        self.$nextTick(function () {
                            self.watchMore();
                        });
                    }, function (error) {
                        self.retrying = false;
                        self.clearSkeleton();
                        self.showSkeleton = false;
                        if (self.failAuth(error)) {
                            return;
                        }
                        if (reset) {
                            self.panelStatus = 'error';
                            return;
                        }
                        self.loadingMore = false;
                        self.moreError = true;
                    });
                },
                retry: function () {
                    this.loadList(true);
                },
                loadMore: function () {
                    if (!this.canObserveMore && !this.moreError) {
                        return;
                    }
                    if (this.nextCursor === null || this.atLimit || this.loadingMore) {
                        return;
                    }
                    this.loadingMore = true;
                    this.moreError = false;
                    this.loadList(false);
                },
                watchMore: function () {
                    this.unwatchMore();
                    if (!this.canObserveMore || !this.$refs.sentinel || !this.$refs.feed) {
                        return;
                    }
                    var self = this;
                    this.observer = new IntersectionObserver(function (entries) {
                        if (entries.some(function (entry) { return entry.isIntersecting; })) {
                            self.loadMore();
                        }
                    }, { root: this.$refs.feed, rootMargin: '40px' });
                    this.observer.observe(this.$refs.sentinel);
                },
                unwatchMore: function () {
                    if (this.observer) {
                        this.observer.disconnect();
                        this.observer = null;
                    }
                },
                markSeen: function () {
                    var self = this;
                    run('seen', { latestId: this.latestId }).then(function (data) {
                        if (typeof data.seenId === 'number') {
                            self.seenId = data.seenId;
                        }
                    }, function () {
                        // opening still stops the shake
                    });
                },
                markRead: function (item) {
                    if (!item || item.isRead || this.isBusy(item.id)) {
                        return;
                    }
                    var self = this;
                    var previous = item.isRead;
                    var unread = this.unread;
                    this.busyIds = Object.assign({}, this.busyIds, { [item.id]: true });
                    item.isRead = true;
                    this.unread = Math.max(0, this.unread - 1);
                    run('read', { ids: [item.id] }).then(function (data) {
                        self.applyUnread(data.unread);
                        self.clearBusy(item.id);
                    }, function (error) {
                        item.isRead = previous;
                        self.unread = unread;
                        self.clearBusy(item.id);
                        if (!self.failAuth(error)) {
                            self.toast('error', 'BELVEB_NOTIFY_BELL_READ_FAILED');
                        }
                    });
                },
                readAll: function () {
                    if (this.busyAll) {
                        return;
                    }
                    var self = this;
                    var snapshot = this.items.map(function (item) { return item.isRead; });
                    var unread = this.unread;
                    this.busyAll = true;
                    this.items.forEach(function (item) {
                        item.isRead = true;
                    });
                    this.unread = 0;
                    run('readAll', {}).then(function (data) {
                        self.applyUnread(data.unread);
                        self.busyAll = false;
                    }, function (error) {
                        self.items.forEach(function (item, i) {
                            item.isRead = snapshot[i];
                        });
                        self.unread = unread;
                        self.busyAll = false;
                        if (!self.failAuth(error)) {
                            self.toast('error', 'BELVEB_NOTIFY_BELL_READ_ALL_FAILED');
                        }
                    });
                },
                hideItem: function (item) {
                    if (!item || this.isBusy(item.id)) {
                        return;
                    }
                    var self = this;
                    var index = this.items.indexOf(item);
                    this.busyIds = Object.assign({}, this.busyIds, { [item.id]: true });
                    item.leaving = true;
                    run('hide', { ids: [item.id] }).then(function (data) {
                        self.applyUnread(data.unread);
                        self.clearBusy(item.id);
                        self.toast('success', 'BELVEB_NOTIFY_BELL_DELETED');
                        setTimeout(function () {
                            self.items = self.items.filter(function (row) { return row.id !== item.id; });
                            if (self.items.length === 0) {
                                self.panelStatus = 'empty';
                            }
                        }, 200);
                    }, function (error) {
                        item.leaving = false;
                        self.clearBusy(item.id);
                        if (index > -1 && self.items.indexOf(item) === -1) {
                            self.items.splice(index, 0, item);
                        }
                        if (!self.failAuth(error)) {
                            self.toast('error', 'BELVEB_NOTIFY_BELL_DELETE_FAILED');
                        }
                    });
                },
                onCardClick: function (event, item) {
                    if (event.target && event.target.closest && event.target.closest('a, button')) {
                        return;
                    }
                    this.markRead(item);
                },
                onHtmlClick: function (event) {
                    if (event.target && event.target.closest && event.target.closest('a')) {
                        event.stopPropagation();
                    }
                },
                clearBusy: function (id) {
                    var next = Object.assign({}, this.busyIds);
                    delete next[id];
                    this.busyIds = next;
                },
                clearSkeleton: function () {
                    if (this.skeletonTimer) {
                        clearTimeout(this.skeletonTimer);
                        this.skeletonTimer = null;
                    }
                },
                startTick: function () {
                    this.stopTick();
                    var self = this;
                    this.tickTimer = setInterval(function () {
                        if (self.open) {
                            self.tick += 1;
                        }
                    }, TICK_MS);
                },
                stopTick: function () {
                    if (this.tickTimer) {
                        clearInterval(this.tickTimer);
                        this.tickTimer = null;
                    }
                },
                clearPoll: function () {
                    if (this.pollTimer) {
                        clearTimeout(this.pollTimer);
                        this.pollTimer = null;
                    }
                },
                schedulePoll: function (seconds) {
                    this.clearPoll();
                    if (this.stopped) {
                        return;
                    }
                    var self = this;
                    this.pollTimer = setTimeout(function () {
                        self.poll();
                    }, Math.max(1, seconds) * 1000);
                },
                poll: function () {
                    if (this.stopped || document.hidden) {
                        return;
                    }
                    var self = this;
                    run('unread', {}).then(function (data) {
                        self.backoff = 0;
                        self.applyUnread(data.unread);
                        if (typeof data.pollAfter === 'number' && data.pollAfter > 0) {
                            self.pollAfter = data.pollAfter;
                        }
                        if (typeof data.seenId === 'number') {
                            self.seenId = data.seenId;
                        }
                        var latest = Number(data.latestId) || 0;
                        var grew = latest > self.latestId;
                        self.latestId = Math.max(self.latestId, latest);
                        if (grew && self.open) {
                            self.pullNew();
                            self.markSeen();
                        } else if (grew && !self.open && self.unread > 0) {
                            self.shaking = true;
                        }
                        if (!self.open && self.latestId > self.seenId && self.unread > 0) {
                            self.shaking = true;
                        }
                        if (self.unread < 1) {
                            self.shaking = false;
                        }
                        self.schedulePoll(self.pollAfter);
                    }, function (error) {
                        if (self.failAuth(error)) {
                            return;
                        }
                        var next = self.backoff > 0 ? Math.min(self.backoff * 2, BACKOFF_MAX) : Math.min(self.pollAfter * 2, BACKOFF_MAX);
                        self.backoff = next;
                        self.schedulePoll(next);
                    });
                },
                pullNew: function () {
                    var self = this;
                    run('list', {
                        cursor: 0,
                        limit: PAGE_SIZE,
                        filter: this.tab === 'unread' ? 'unread' : 'all',
                    }).then(function (data) {
                        self.applyUnread(data.unread);
                        if (data.now) {
                            self.nowIso = data.now;
                            self.receivedAt = Date.now();
                        }
                        var incoming = data.items || [];
                        var known = {};
                        self.items.forEach(function (item) {
                            known[item.id] = true;
                        });
                        var fresh = incoming.filter(function (item) {
                            return !known[item.id];
                        });
                        var overlap = incoming.some(function (item) {
                            return known[item.id];
                        });
                        if (self.items.length > 0 && incoming.length > 0 && !overlap) {
                            self.items = incoming.slice();
                            self.pagedCount = incoming.length;
                            self.nextCursor = data.nextCursor === undefined ? null : data.nextCursor;
                            self.panelStatus = incoming.length ? 'list' : 'empty';
                            return;
                        }
                        if (fresh.length) {
                            self.items = fresh.concat(self.items);
                            self.panelStatus = 'list';
                        }
                    }, function (error) {
                        self.failAuth(error);
                    });
                },
                onVisibility: function () {
                    if (this.stopped) {
                        return;
                    }
                    if (document.hidden) {
                        this.clearPoll();
                        return;
                    }
                    this.poll();
                },
                onKey: function (event) {
                    if (event.key === 'Escape' && this.open) {
                        this.close(true);
                    }
                },
                onPointer: function (event) {
                    if (!this.open) {
                        return;
                    }
                    var wrap = this.$el && this.$el.closest
                        ? this.$el.closest('[data-notify-bell]')
                        : document.querySelector('[data-notify-bell]');
                    if (wrap && wrap.contains(event.target)) {
                        return;
                    }
                    this.close(false);
                },
            },
            mounted: function () {
                if (this.latestId > this.seenId && this.unread > 0) {
                    this.shaking = true;
                }
                document.addEventListener('visibilitychange', this.onVisibility);
                document.addEventListener('keydown', this.onKey);
                document.addEventListener('pointerdown', this.onPointer);
                this.schedulePoll(this.pollAfter);
            },
            beforeUnmount: function () {
                document.removeEventListener('visibilitychange', this.onVisibility);
                document.removeEventListener('keydown', this.onKey);
                document.removeEventListener('pointerdown', this.onPointer);
                this.clearPoll();
                this.clearSkeleton();
                this.stopTick();
                this.unwatchMore();
            },
            template: '#notify-bell',
        };
    };

    BX.ready(function () {
        var node = document.getElementById('notify-bell-data');
        var root = document.getElementById('notify-bell-root');
        if (!node || !root || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var payload = JSON.parse(node.textContent);
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp(BX.Belveb.NotifyBell.create(payload));
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.mount('#notify-bell-root');
    });
})();
