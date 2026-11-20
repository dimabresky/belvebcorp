(function () {
    'use strict';

    BX.namespace('BX.Belveb.AwardsMy');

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
            BX.ajax.runComponentAction('belveb:awards.my', action, {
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

    function parseUrl(search, years) {
        var params = new URLSearchParams(search);
        var year = parseInt(params.get('year') || '0', 10);
        if (years.indexOf(year) === -1) {
            year = years[0] || 0;
        }
        return { year: year };
    }

    function urlFor(pageUrl, year) {
        if (!year) {
            return pageUrl;
        }
        return pageUrl + '?year=' + encodeURIComponent(String(year));
    }

    BX.Belveb.AwardsMy.create = function (payload) {
        var state = payload.state || {};
        var pageUrl = payload.pageUrl || '/profile/awards/';
        var signed = payload.signed || '';
        var images = payload.images || '';

        return {
            data: function () {
                return {
                    years: state.years || [],
                    year: Number(state.year) || 0,
                    items: state.items || [],
                    awardsUrl: payload.awardsUrl || state.awardsUrl || '/employers/awards/',
                    status: state.status || 'ready',
                    busy: false,
                    seq: 0,
                    skeletonTimer: null,
                    showSkeleton: false,
                    lockedHeight: '',
                    pending: null,
                    yearOpen: false,
                    scanBusy: 0,
                    scanError: 0,
                };
            },
            computed: {
                skelCount: function () {
                    var n = this.items.length;
                    if (n < 1) {
                        n = 1;
                    }
                    if (n > 6) {
                        n = 6;
                    }
                    return n;
                },
            },
            methods: {
                text: message,
                icon: function (name) {
                    return images + 'icon-' + name + '.svg';
                },
                yearUrl: function (year) {
                    return urlFor(pageUrl, year);
                },
                onYearClick: function (event, year) {
                    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                        return;
                    }
                    event.preventDefault();
                    this.yearOpen = false;
                    this.setYear(year);
                },
                setYear: function (year) {
                    if (year === this.year || this.busy) {
                        return;
                    }
                    this.navigate({ year: year }, { push: true });
                },
                navigate: function (target, opts) {
                    opts = opts || {};
                    if (opts.push) {
                        history.pushState({ awardsMy: target }, '', urlFor(pageUrl, target.year));
                        this.year = target.year;
                    }
                    this.load(target);
                },
                lockHeight: function () {
                    var list = this.$refs.list;
                    this.lockedHeight = list ? list.offsetHeight + 'px' : '';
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
                load: function (target) {
                    var seq = ++this.seq;
                    var self = this;
                    this.busy = true;
                    this.pending = target;
                    this.lockHeight();
                    this.scheduleSkeleton();
                    return run('list', { year: target.year }, signed).then(function (data) {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.year = Number(data.year) || self.year;
                        self.years = data.years || self.years;
                        self.items = data.items || [];
                        self.status = data.status || 'ready';
                        if (Number(data.year) !== target.year) {
                            history.replaceState(
                                { awardsMy: { year: self.year } },
                                '',
                                urlFor(pageUrl, self.year)
                            );
                        }
                        self.clearSkeleton();
                        self.busy = false;
                        self.$nextTick(function () {
                            self.unlockHeight();
                        });
                    }, function (error) {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.clearSkeleton();
                        self.busy = false;
                        self.unlockHeight();
                        if (authLost(error)) {
                            return;
                        }
                        self.status = 'error';
                    });
                },
                retry: function () {
                    if (this.pending) {
                        this.load(this.pending);
                    }
                },
                onPopState: function () {
                    var target = parseUrl(location.search, this.years);
                    if (target.year === this.year && this.status !== 'error') {
                        return;
                    }
                    this.load(target);
                },
                onDocumentClick: function (event) {
                    if (!this.yearOpen) {
                        return;
                    }
                    if (this.$el && this.$el.contains(event.target) && event.target.closest('.awards-my-year, .awards-my-year__list')) {
                        return;
                    }
                    this.yearOpen = false;
                },
                downloadScan: function (card) {
                    if (!card || this.scanBusy) {
                        return;
                    }
                    var self = this;
                    this.scanBusy = card.id;
                    this.scanError = 0;
                    var url = '/bitrix/services/main/ajax.php?' + new URLSearchParams({
                        mode: 'class',
                        c: 'belveb:awards.my',
                        action: 'scan',
                        id: String(card.id),
                        sessid: BX.bitrix_sessid(),
                    }).toString();
                    fetch(url, { credentials: 'same-origin' }).then(function (response) {
                        var type = response.headers.get('content-type') || '';
                        if (!response.ok || type.indexOf('json') !== -1) {
                            throw new Error('scan');
                        }
                        return response.blob();
                    }).then(function (blob) {
                        var href = URL.createObjectURL(blob);
                        var link = document.createElement('a');
                        link.href = href;
                        link.download = 'award-' + card.id;
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                        URL.revokeObjectURL(href);
                    }).catch(function () {
                        self.scanError = card.id;
                    }).then(function () {
                        if (self.scanBusy === card.id) {
                            self.scanBusy = 0;
                        }
                    });
                },
            },
            mounted: function () {
                history.replaceState({ awardsMy: { year: this.year } }, '', location.href);
                window.addEventListener('popstate', this.onPopState);
                document.addEventListener('click', this.onDocumentClick);
            },
            beforeUnmount: function () {
                window.removeEventListener('popstate', this.onPopState);
                document.removeEventListener('click', this.onDocumentClick);
                this.clearSkeleton();
            },
            template: '#awards-my',
        };
    };

    BX.ready(function () {
        var node = document.getElementById('awards-my-data');
        var root = document.getElementById('awards-my-root');
        if (!node || !root || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var payload = JSON.parse(node.textContent);
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp(BX.Belveb.AwardsMy.create(payload));
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.mount('#awards-my-root');
    });
})();
