<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');

$keys = [
    'BELVEB_NEW_TITLE',
    'BELVEB_NEW_SUBTITLE',
    'BELVEB_NEW_HINT',
    'BELVEB_NEW_PERIOD',
    'BELVEB_NEW_TODAY',
    'BELVEB_NEW_WEEK',
    'BELVEB_NEW_DEPARTMENTS',
    'BELVEB_NEW_CITIES',
    'BELVEB_NEW_SEARCH',
    'BELVEB_NEW_NOT_FOUND',
    'BELVEB_NEW_DROPDOWN_ERROR',
    'BELVEB_NEW_RETRY',
    'BELVEB_NEW_TAB_ALL',
    'BELVEB_NEW_TAB_UNGREETED',
    'BELVEB_NEW_TAB_GREETED',
    'BELVEB_NEW_TABS',
    'BELVEB_NEW_STAFF_1',
    'BELVEB_NEW_STAFF_2',
    'BELVEB_NEW_STAFF_5',
    'BELVEB_NEW_DUTIES',
    'BELVEB_NEW_MANAGER',
    'BELVEB_NEW_GREET',
    'BELVEB_NEW_GREETED',
    'BELVEB_NEW_MORE',
    'BELVEB_NEW_MORE_ERROR',
    'BELVEB_NEW_TOAST',
    'BELVEB_NEW_EMPTY_TODAY_TITLE',
    'BELVEB_NEW_EMPTY_TODAY_TEXT',
    'BELVEB_NEW_EMPTY_TODAY_BUTTON',
    'BELVEB_NEW_EMPTY_FILTERS_TITLE',
    'BELVEB_NEW_EMPTY_FILTERS_TEXT',
    'BELVEB_NEW_EMPTY_FILTERS_BUTTON',
    'BELVEB_NEW_EMPTY_DONE_TITLE',
    'BELVEB_NEW_EMPTY_DONE_TEXT',
    'BELVEB_NEW_EMPTY_NONE_TITLE',
    'BELVEB_NEW_EMPTY_NONE_TEXT',
    'BELVEB_NEW_EMPTY_WEEK_TITLE',
    'BELVEB_NEW_EMPTY_WEEK_TEXT',
    'BELVEB_NEW_SHOW_ALL',
    'BELVEB_NEW_ERROR_TITLE',
    'BELVEB_NEW_ERROR_TEXT',
    'BELVEB_NEW_ERROR_BUTTON',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}
$filter = is_array($arResult['FILTER'] ?? null) ? $arResult['FILTER'] : [];
$payload = [
    'filter' => [
        'period' => (string) ($filter['period'] ?? '') === 'today' ? 'today' : 'week',
        'departmentId' => max(0, (int) ($filter['departmentId'] ?? 0)),
        'city' => (string) ($filter['city'] ?? ''),
        'tab' => in_array(($filter['tab'] ?? ''), ['greeted', 'ungreeted'], true) ? (string) $filter['tab'] : 'all',
    ],
    'signed' => $this->getComponent()->getSignedParameters(),
    'images' => $this->GetFolder() . '/images/',
    'phoneIcon' => belvebTemplateImage('profile/icon-phone.svg'),
    'mailIcon' => belvebTemplateImage('profile/icon-mail.svg'),
    'officeIcon' => belvebTemplateImage('profile/icon-office.svg'),
    'giftIcon' => $this->GetFolder() . '/images/icon-gift.png',
];
?>
<script>
BX.message(<?= Json::encode($messages) ?>);
</script>
<div id="new-root" class="w-full min-w-0">
    <h2 class="text-[30px] font-bold text-foreground"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_NEW_TITLE')) ?></h2>
    <p class="mt-2 max-w-[520px] text-[15px] leading-5 text-muted"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_NEW_SUBTITLE')) ?></p>
    <div class="new-grid mt-6" aria-hidden="true">
        <?php for ($i = 0; $i < 3; $i++) { ?>
            <div class="new-card flex items-start gap-4 rounded-[20px] bg-surface p-6">
                <span class="new-skel new-skel-avatar shrink-0 rounded-full"></span>
                <span class="flex min-w-0 flex-1 flex-col gap-2">
                    <span class="new-skel h-4 w-2/5 rounded"></span>
                    <span class="new-skel h-3 w-3/5 rounded"></span>
                    <span class="new-skel h-3 w-1/2 rounded"></span>
                </span>
            </div>
        <?php } ?>
    </div>
</div>
<script type="application/json" id="new-data"><?= Json::encode($payload) ?></script>
<?php
include __DIR__ . '/ui/page.php';
include __DIR__ . '/ui/toolbar.php';
include __DIR__ . '/ui/tabs.php';
include __DIR__ . '/ui/card.php';
include __DIR__ . '/ui/states.php';
include __DIR__ . '/ui/skeleton.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/period-pills.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar-frame.php';

/** @global CMain $APPLICATION */
/** @var CBitrixComponent $component */
$APPLICATION->IncludeComponent(
    'belveb:welcome.greet',
    '',
    [],
    $component,
    ['HIDE_ICONS' => 'Y']
);
?>
<script>
(function () {
    'use strict';

    var TIMEOUT_MS = 15000;

    function message(key) {
        return BX.message(key) || '';
    }

    function plain(value) {
        return JSON.parse(JSON.stringify(value));
    }

    function tabOf(value) {
        return value === 'greeted' || value === 'ungreeted' ? value : 'all';
    }

    function filterOf(payload) {
        var filter = payload && payload.filter ? payload.filter : {};
        return {
            period: filter.period === 'today' ? 'today' : 'week',
            departmentId: Math.max(0, parseInt(filter.departmentId, 10) || 0),
            city: String(filter.city || ''),
            tab: tabOf(filter.tab),
        };
    }

    function fromLocation() {
        var params = new URLSearchParams(location.search);
        return {
            period: params.get('period') === 'today' ? 'today' : 'week',
            departmentId: Math.max(0, parseInt(params.get('department') || '0', 10) || 0),
            city: String(params.get('city') || ''),
            tab: tabOf(params.get('tab')),
        };
    }

    function urlFor(filter) {
        var params = new URLSearchParams();
        params.set('period', filter.period === 'today' ? 'today' : 'week');
        params.set('tab', tabOf(filter.tab));
        if (Number(filter.departmentId) > 0) {
            params.set('department', String(filter.departmentId));
        }
        if (filter.city) {
            params.set('city', filter.city);
        }
        var query = params.toString();
        return location.pathname + (query ? '?' + query : '');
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
            BX.ajax.runComponentAction('belveb:employers.new', action, {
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

    function staffWord(count) {
        var n = Math.abs(Number(count) || 0) % 100;
        var n1 = n % 10;
        var form = 5;
        if (!(n > 10 && n < 20)) {
            if (n1 > 1 && n1 < 5) {
                form = 2;
            } else if (n1 === 1) {
                form = 1;
            }
        }
        return message('BELVEB_NEW_STAFF_' + form);
    }

    var textMixin = {
        methods: {
            text: function (key) {
                return message(key);
            },
        },
    };

    function start() {
        if (!BX.BelvebModal) {
            return;
        }
        var node = document.getElementById('new-data');
        var root = document.getElementById('new-root');
        if (!node || !root || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        var payload = {};
        try {
            payload = JSON.parse(node.textContent || '{}');
        } catch (error) {
            return;
        }
        var bitrixVue = BX.Vue3.BitrixVue;
        var signed = payload.signed || '';
        var app = bitrixVue.createApp({
            mixins: [textMixin],
            data: function () {
                return {
                    filter: filterOf(payload),
                    items: [],
                    total: 0,
                    counts: {all: 0, ungreeted: 0, greeted: 0},
                    countsReady: false,
                    departments: [],
                    cities: [],
                    status: 'loading',
                    seq: 0,
                    active: null,
                    images: payload.images || '',
                    phoneIcon: payload.phoneIcon || '',
                    mailIcon: payload.mailIcon || '',
                    officeIcon: payload.officeIcon || '',
                    giftIcon: payload.giftIcon || '',
                    signed: signed,
                };
            },
            computed: {
                catalogsLoading: function () {
                    return this.status === 'loading' && this.departments.length === 0 && this.cities.length === 0;
                },
                catalogsFailed: function () {
                    return this.status === 'error' && this.departments.length === 0 && this.cities.length === 0;
                },
                tabs: function () {
                    var mark = this.countsReady ? null : '…';
                    return [
                        {id: 'all', label: message('BELVEB_NEW_TAB_ALL'), count: mark === null ? (Number(this.counts.all) || 0) : mark},
                        {id: 'ungreeted', label: message('BELVEB_NEW_TAB_UNGREETED'), count: mark === null ? (Number(this.counts.ungreeted) || 0) : mark},
                        {id: 'greeted', label: message('BELVEB_NEW_TAB_GREETED'), count: mark === null ? (Number(this.counts.greeted) || 0) : mark},
                    ];
                },
                showHeading: function () {
                    return this.items.length > 0 && this.status !== 'error';
                },
                heading: function () {
                    var count = Number(this.counts.all) || 0;
                    var period = this.filter.period === 'today' ? message('BELVEB_NEW_TODAY') : message('BELVEB_NEW_WEEK');
                    return period + ' • ' + count + ' ' + staffWord(count);
                },
                hasMore: function () {
                    if (this.status !== 'ready' && this.status !== 'more' && this.status !== 'more-error') {
                        return false;
                    }
                    return this.items.length < (Number(this.total) || 0);
                },
                emptyKind: function () {
                    if (this.status === 'error') {
                        return 'error';
                    }
                    if (this.status !== 'ready' || this.items.length > 0) {
                        return '';
                    }
                    if (this.filter.departmentId > 0 || this.filter.city !== '') {
                        return 'filters';
                    }
                    var all = Number(this.counts.all) || 0;
                    if (this.filter.tab === 'ungreeted' && all > 0 && (Number(this.counts.ungreeted) || 0) === 0) {
                        return 'done';
                    }
                    if (this.filter.tab === 'greeted' && all > 0 && (Number(this.counts.greeted) || 0) === 0) {
                        return 'none';
                    }
                    if (this.filter.period === 'today' && this.filter.tab === 'all') {
                        return 'today';
                    }
                    return 'week';
                },
            },
            methods: {
                remember: function () {
                    history.replaceState({welcome: plain(this.filter)}, '', urlFor(this.filter));
                },
                load: function (append) {
                    var seq = ++this.seq;
                    var self = this;
                    var sent = plain(this.filter);
                    var offset = append ? this.items.length : 0;
                    if (append) {
                        this.status = 'more';
                    } else {
                        this.items = [];
                        this.countsReady = false;
                        this.status = 'loading';
                    }
                    return run('list', {
                        period: sent.period,
                        departmentId: sent.departmentId,
                        city: sent.city,
                        tab: sent.tab,
                        offset: offset,
                    }, this.signed).then(function (data) {
                        if (seq !== self.seq) {
                            return;
                        }
                        var page = Array.isArray(data.items) ? data.items : [];
                        self.items = append ? self.items.concat(page) : page;
                        self.total = Number(data.total) || 0;
                        self.counts = data.counts || {all: 0, ungreeted: 0, greeted: 0};
                        self.countsReady = true;
                        if (Array.isArray(data.departments)) {
                            self.departments = data.departments;
                        }
                        if (Array.isArray(data.cities)) {
                            self.cities = data.cities;
                        }
                        self.filter = {
                            period: data.period === 'today' ? 'today' : 'week',
                            departmentId: Math.max(0, Number(data.departmentId) || 0),
                            city: String(data.city || ''),
                            tab: tabOf(data.tab),
                        };
                        self.status = 'ready';
                        self.remember();
                    }, function () {
                        if (seq !== self.seq) {
                            return;
                        }
                        self.status = append ? 'more-error' : 'error';
                    });
                },
                setPeriod: function (period) {
                    var next = period === 'today' ? 'today' : 'week';
                    if (next === this.filter.period) {
                        return;
                    }
                    this.filter.period = next;
                    this.remember();
                    this.load(false);
                },
                setDepartment: function (id) {
                    var next = Math.max(0, parseInt(id, 10) || 0);
                    if (next === this.filter.departmentId) {
                        return;
                    }
                    this.filter.departmentId = next;
                    this.remember();
                    this.load(false);
                },
                setCity: function (city) {
                    var next = city == null ? '' : String(city);
                    if (next === this.filter.city) {
                        return;
                    }
                    this.filter.city = next;
                    this.remember();
                    this.load(false);
                },
                setTab: function (tab) {
                    var next = tabOf(tab);
                    if (next === this.filter.tab) {
                        return;
                    }
                    this.filter.tab = next;
                    this.remember();
                    this.load(false);
                },
                resetFilters: function () {
                    if (!this.filter.departmentId && !this.filter.city) {
                        return;
                    }
                    this.filter.departmentId = 0;
                    this.filter.city = '';
                    this.remember();
                    this.load(false);
                },
                showWeek: function () {
                    this.filter.period = 'week';
                    this.filter.tab = 'all';
                    this.remember();
                    this.load(false);
                },
                showAll: function () {
                    if (this.filter.tab === 'all') {
                        return;
                    }
                    this.filter.tab = 'all';
                    this.remember();
                    this.load(false);
                },
                more: function () {
                    if (this.status === 'more' || !this.hasMore) {
                        return;
                    }
                    this.load(true);
                },
                retry: function () {
                    this.load(false);
                },
                retryMore: function () {
                    this.load(true);
                },
                openGreet: function (person) {
                    if (!person || !person.canGreet) {
                        return;
                    }
                    this.active = person;
                },
                markGreeted: function (id) {
                    var touched = false;
                    this.items.forEach(function (item) {
                        if (Number(item.id) !== Number(id) || item.greeted) {
                            return;
                        }
                        item.greeted = true;
                        item.canGreet = false;
                        touched = true;
                    });
                    if (!touched) {
                        return;
                    }
                    this.counts.greeted = (Number(this.counts.greeted) || 0) + 1;
                    this.counts.ungreeted = Math.max(0, (Number(this.counts.ungreeted) || 0) - 1);
                    if (this.filter.tab !== 'ungreeted') {
                        return;
                    }
                    this.items = this.items.filter(function (item) {
                        return Number(item.id) !== Number(id);
                    });
                    this.total = Math.max(0, (Number(this.total) || 0) - 1);
                    if (this.counts.ungreeted > this.items.length) {
                        this.load(this.items.length > 0);
                    }
                },
                onGreeted: function (person) {
                    if (!person) {
                        return;
                    }
                    this.markGreeted(person.id);
                    if (BX.BelvebToast) {
                        BX.BelvebToast.show('success', message('BELVEB_NEW_TOAST'));
                    }
                },
                onAlready: function (person) {
                    if (!person) {
                        return;
                    }
                    this.markGreeted(person.id);
                },
                onPopState: function () {
                    this.filter = fromLocation();
                    this.load(false);
                },
            },
            mounted: function () {
                this.remember();
                window.addEventListener('popstate', this.onPopState);
                this.load(false);
            },
            beforeUnmount: function () {
                window.removeEventListener('popstate', this.onPopState);
            },
            template: '#new-employees-page',
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.component('new-toolbar', {
            mixins: [textMixin],
            props: {
                period: {type: String, default: 'week'},
                departmentId: {type: Number, default: 0},
                city: {type: String, default: ''},
                departments: {type: Array, default: function () { return []; }},
                cities: {type: Array, default: function () { return []; }},
                loading: {type: Boolean, default: false},
                failed: {type: Boolean, default: false},
            },
            emits: ['period', 'department', 'city', 'retry'],
            computed: {
                periods: function () {
                    return [
                        {id: 'today', label: message('BELVEB_NEW_TODAY')},
                        {id: 'week', label: message('BELVEB_NEW_WEEK')},
                    ];
                },
                cityOptions: function () {
                    return (this.cities || []).map(function (city) {
                        return {id: city, name: city};
                    });
                },
            },
            template: '#new-toolbar',
        });
        app.component('new-select', {
            mixins: [textMixin],
            props: {
                label: {type: String, default: ''},
                value: {type: [String, Number], default: ''},
                emptyValue: {type: [String, Number], default: ''},
                options: {type: Array, default: function () { return []; }},
                searchable: {type: Boolean, default: false},
                loading: {type: Boolean, default: false},
                failed: {type: Boolean, default: false},
                placeholder: {type: String, default: ''},
            },
            emits: ['pick', 'retry'],
            data: function () {
                return {open: false, query: '', onDoc: null};
            },
            computed: {
                isAll: function () {
                    return String(this.value) === String(this.emptyValue);
                },
                currentLabel: function () {
                    var value = String(this.value);
                    var found = (this.options || []).find(function (option) {
                        return String(option.id) === value;
                    });
                    if (found) {
                        return found.name;
                    }
                    if (!this.isAll && typeof this.value === 'string' && this.value !== '') {
                        return this.value;
                    }
                    return this.label;
                },
                filtered: function () {
                    var query = this.query.trim().toLowerCase();
                    if (!this.searchable || query === '') {
                        return this.options || [];
                    }
                    return (this.options || []).filter(function (option) {
                        return String(option.name || '').toLowerCase().indexOf(query) !== -1;
                    });
                },
            },
            methods: {
                chosen: function (option) {
                    return String(option.id) === String(this.value);
                },
                toggle: function () {
                    this.open = !this.open;
                    if (!this.open) {
                        this.query = '';
                        return;
                    }
                    if (!this.searchable) {
                        return;
                    }
                    var self = this;
                    this.$nextTick(function () {
                        if (self.$refs.search) {
                            self.$refs.search.focus();
                        }
                    });
                },
                choose: function (id) {
                    this.open = false;
                    this.query = '';
                    this.$emit('pick', id);
                },
            },
            mounted: function () {
                var self = this;
                this.onDoc = function (event) {
                    if (!self.open || (self.$el && self.$el.contains(event.target))) {
                        return;
                    }
                    self.open = false;
                    self.query = '';
                };
                document.addEventListener('click', this.onDoc);
            },
            beforeUnmount: function () {
                document.removeEventListener('click', this.onDoc);
            },
            template: '#new-select',
        });
        app.component('new-tabs', {
            mixins: [textMixin],
            props: {
                options: {type: Array, default: function () { return []; }},
                modelValue: {type: String, default: 'all'},
            },
            emits: ['update:modelValue'],
            computed: {
                track: function () {
                    var parts = [this.modelValue];
                    var options = this.options || [];
                    var index;
                    for (index = 0; index < options.length; index++) {
                        parts.push(options[index].id + ':' + options[index].count);
                    }
                    return parts.join('|');
                },
            },
            watch: {
                track: function () {
                    var self = this;
                    this.$nextTick(function () {
                        self.place(true);
                    });
                },
            },
            mounted: function () {
                this.place(false);
            },
            methods: {
                place: function (animate) {
                    var bar = this.$el;
                    var thumb = bar && bar.querySelector('.new-status__thumb');
                    var active = bar && bar.querySelector('.new-status__tab[aria-selected="true"]');
                    if (!bar || !thumb || !active) {
                        return;
                    }
                    if (!animate) {
                        thumb.style.transition = 'none';
                    }
                    thumb.style.top = active.offsetTop + 'px';
                    thumb.style.height = active.offsetHeight + 'px';
                    thumb.style.width = active.offsetWidth + 'px';
                    thumb.style.transform = 'translateX(' + active.offsetLeft + 'px)';
                    if (!animate) {
                        thumb.offsetWidth;
                        thumb.style.transition = '';
                    }
                    bar.classList.add('is-ready');
                },
                onKey: function (event, index) {
                    if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                        return;
                    }
                    event.preventDefault();
                    var next = index + (event.key === 'ArrowRight' ? 1 : -1);
                    var options = this.options || [];
                    if (next < 0) {
                        next = options.length - 1;
                    }
                    if (next >= options.length) {
                        next = 0;
                    }
                    if (!options[next]) {
                        return;
                    }
                    this.$emit('update:modelValue', options[next].id);
                    var buttons = event.currentTarget.parentNode.querySelectorAll('.new-status__tab');
                    if (buttons[next]) {
                        buttons[next].focus();
                    }
                },
            },
            template: '#new-tabs',
        });
        app.component('new-card', {
            mixins: [textMixin],
            props: {
                person: {type: Object, default: function () { return {}; }},
                phoneIcon: {type: String, default: ''},
                mailIcon: {type: String, default: ''},
                officeIcon: {type: String, default: ''},
                giftIcon: {type: String, default: ''},
            },
            emits: ['greet'],
            template: '#new-card',
        });
        app.component('new-states', {
            mixins: [textMixin],
            props: {
                kind: {type: String, default: 'week'},
                images: {type: String, default: ''},
            },
            emits: ['week', 'reset', 'all', 'retry'],
            computed: {
                icon: function () {
                    if (this.kind === 'error') {
                        return 'icon-error.svg';
                    }
                    if (this.kind === 'filters') {
                        return 'icon-none.svg';
                    }
                    if (this.kind === 'done') {
                        return 'icon-done.svg';
                    }
                    return 'icon-empty.svg';
                },
                title: function () {
                    var key = {
                        error: 'BELVEB_NEW_ERROR_TITLE',
                        filters: 'BELVEB_NEW_EMPTY_FILTERS_TITLE',
                        done: 'BELVEB_NEW_EMPTY_DONE_TITLE',
                        none: 'BELVEB_NEW_EMPTY_NONE_TITLE',
                        today: 'BELVEB_NEW_EMPTY_TODAY_TITLE',
                    }[this.kind] || 'BELVEB_NEW_EMPTY_WEEK_TITLE';
                    return message(key);
                },
                caption: function () {
                    var key = {
                        error: 'BELVEB_NEW_ERROR_TEXT',
                        filters: 'BELVEB_NEW_EMPTY_FILTERS_TEXT',
                        done: 'BELVEB_NEW_EMPTY_DONE_TEXT',
                        none: 'BELVEB_NEW_EMPTY_NONE_TEXT',
                        today: 'BELVEB_NEW_EMPTY_TODAY_TEXT',
                    }[this.kind] || 'BELVEB_NEW_EMPTY_WEEK_TEXT';
                    return message(key);
                },
                button: function () {
                    var key = {
                        error: 'BELVEB_NEW_ERROR_BUTTON',
                        filters: 'BELVEB_NEW_EMPTY_FILTERS_BUTTON',
                        done: 'BELVEB_NEW_SHOW_ALL',
                        none: 'BELVEB_NEW_SHOW_ALL',
                        today: 'BELVEB_NEW_EMPTY_TODAY_BUTTON',
                    }[this.kind];
                    return key ? message(key) : '';
                },
                action: function () {
                    if (this.kind === 'error') {
                        return 'retry';
                    }
                    if (this.kind === 'filters') {
                        return 'reset';
                    }
                    if (this.kind === 'today') {
                        return 'week';
                    }
                    if (this.kind === 'done' || this.kind === 'none') {
                        return 'all';
                    }
                    return '';
                },
            },
            template: '#new-states',
        });
        app.component('new-skeleton', {
            template: '#new-skeleton',
        });
        BX.BelvebModal.install(app);
        app.mount('#new-root');
    }

    BX.ready(function () {
        if (!BX.BelvebModal || typeof BX.BelvebModal.ready !== 'function') {
            return;
        }
        BX.BelvebModal.ready(start);
    });
})();
</script>
