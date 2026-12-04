<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/status-chip.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/people/person-card.php';

$app = is_array($arResult['APP'] ?? null) ? $arResult['APP'] : [];
$calendar = belvebTemplateImage('icon-calendar-sm.svg');

$keys = [
    'BELVEB_BIRTHDAYS_TITLE',
    'BELVEB_BIRTHDAYS_PERIOD_TODAY',
    'BELVEB_BIRTHDAYS_PERIOD_WEEK',
    'BELVEB_BIRTHDAYS_PERIOD_MONTH',
    'BELVEB_BIRTHDAYS_STATUS_ALL',
    'BELVEB_BIRTHDAYS_STATUS_TODO',
    'BELVEB_BIRTHDAYS_STATUS_DONE',
    'BELVEB_BIRTHDAYS_STATUS_LABEL',
    'BELVEB_BIRTHDAYS_GROUP_TODAY',
    'BELVEB_BIRTHDAYS_GROUP_TOMORROW',
    'BELVEB_BIRTHDAYS_GROUP_AFTER_TOMORROW',
    'BELVEB_BIRTHDAYS_GROUP_DAY',
    'BELVEB_BIRTHDAYS_COLLEAGUES_1',
    'BELVEB_BIRTHDAYS_COLLEAGUES_2',
    'BELVEB_BIRTHDAYS_COLLEAGUES_5',
    'BELVEB_BIRTHDAYS_CONGRATULATE',
    'BELVEB_BIRTHDAYS_DONE',
    'BELVEB_BIRTHDAYS_EMPTY_TODAY',
    'BELVEB_BIRTHDAYS_EMPTY_TODAY_LINK',
    'BELVEB_BIRTHDAYS_EMPTY_WEEK',
    'BELVEB_BIRTHDAYS_EMPTY_MONTH',
    'BELVEB_BIRTHDAYS_EMPTY_DONE',
    'BELVEB_BIRTHDAYS_EMPTY_TODO',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}
?>
<script>
BX.message(<?= Json::encode($messages) ?>);
</script>
<div id="employers-birthdays" class="mt-[30px]"></div>
<script type="application/json" id="birthdays-data"><?= Json::encode($app) ?></script>
<template id="employers-birthdays-root">
<div>
    <h2 class="text-[30px] font-bold text-foreground">{{ text('BELVEB_BIRTHDAYS_TITLE') }}</h2>
    <div class="mt-6 flex flex-wrap items-center gap-5">
        <div class="birthdays-periods" role="tablist" :aria-label="text('BELVEB_BIRTHDAYS_TITLE')">
            <button v-for="(item, index) in periods" :key="item.id" type="button" role="tab" class="pill" :class="{'pill-active': period === item.id}" :aria-selected="period === item.id ? 'true' : 'false'" @click="setPeriod(item.id)" @keydown="onPeriodKey($event, index)">{{ item.label }}</button>
        </div>
        <span class="h-[30px] w-px bg-border" aria-hidden="true"></span>
        <div class="birthdays-status" role="tablist" :aria-label="text('BELVEB_BIRTHDAYS_STATUS_LABEL')">
            <span class="birthdays-status__thumb" aria-hidden="true"></span>
            <button v-for="(option, index) in statuses" :key="option.id" type="button" role="tab" class="birthdays-status__tab" :aria-selected="status === option.id ? 'true' : 'false'" @click="setStatus(option.id)" @keydown="onStatusKey($event, index)">{{ option.label }}<span class="birthdays-status__count">&nbsp;({{ option.count }})</span></button>
        </div>
    </div>
    <div v-if="emptyKind === 'today'" class="mt-8">
        <p class="text-[17px] text-heading">{{ text('BELVEB_BIRTHDAYS_EMPTY_TODAY') }}</p>
        <button type="button" class="text-button-empty mt-3 text-primary" @click="setPeriod('week')">{{ text('BELVEB_BIRTHDAYS_EMPTY_TODAY_LINK') }}</button>
    </div>
    <p v-else-if="emptyKind" class="mt-8 text-[17px] text-heading">{{ emptyText }}</p>
    <div v-else>
        <section v-for="group in groups" :key="group.key" class="mt-[30px]">
            <h3 v-if="group.title" class="mb-[15px] text-[20px] font-medium text-heading">{{ group.title }} <span class="text-primary">•</span> {{ group.count }}</h3>
            <div class="birthdays-grid grid grid-cols-3 gap-5">
                <belveb-person-card v-for="person in group.items" :key="person.id" :person="person" :avatar-size="80" avatar-kind="birthday">
                    <template #meta>
                        <span class="inline-flex items-center gap-2 text-[15px] text-muted">
                            <img src="<?= $calendar ?>" width="16" height="16" alt="">
                            {{ person.dateLabel }}
                        </span>
                    </template>
                    <template #actions>
                        <button v-if="period === 'today' && person.state === 'open'" type="button" class="btn btn-primary-sm" :data-birthday-congratulate="person.id" @click="active = person">{{ text('BELVEB_BIRTHDAYS_CONGRATULATE') }}</button>
                        <span v-else-if="period === 'today' && person.state === 'done'" data-birthday-done>
                            <ui-status-chip kind="success" icon="party">{{ text('BELVEB_BIRTHDAYS_DONE') }}</ui-status-chip>
                        </span>
                    </template>
                </belveb-person-card>
            </div>
        </section>
    </div>
    <birthday-congratulate v-if="active" :person="active" @close="active = null" @done="markDone" @blocked="markBlocked"></birthday-congratulate>
</div>
</template>
<?php
$APPLICATION->IncludeComponent(
    'belveb:birthday.congratulate',
    '',
    [],
    $component,
    ['HIDE_ICONS' => 'Y']
);
?>
<script>
BX.ready(function () {
    var payload = JSON.parse(document.getElementById('birthdays-data').textContent);
    var weekdays = ['Воскресенье', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'];
    var start = function () {
        if (!BX.BelvebModal) {
            return;
        }
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp({
            data: function () {
                return {
                    today: payload.today,
                    weekEnd: payload.weekEnd,
                    monthStart: payload.monthStart,
                    monthEnd: payload.monthEnd,
                    period: payload.period || 'today',
                    status: payload.status || 'all',
                    people: payload.people || [],
                    active: null,
                };
            },
            computed: {
                periods: function () {
                    return [
                        {id: 'today', label: this.text('BELVEB_BIRTHDAYS_PERIOD_TODAY')},
                        {id: 'week', label: this.text('BELVEB_BIRTHDAYS_PERIOD_WEEK')},
                        {id: 'month', label: this.text('BELVEB_BIRTHDAYS_PERIOD_MONTH')},
                    ];
                },
                todayPeople: function () {
                    var today = this.today;
                    return this.people.filter(function (person) {
                        return person.celebration === today;
                    });
                },
                counts: function () {
                    var todo = 0;
                    var done = 0;
                    this.todayPeople.forEach(function (person) {
                        if (person.state === 'open') {
                            todo++;
                        }
                        if (person.state === 'done') {
                            done++;
                        }
                    });
                    return {all: this.todayPeople.length, todo: todo, done: done};
                },
                statuses: function () {
                    return [
                        {id: 'all', label: this.text('BELVEB_BIRTHDAYS_STATUS_ALL'), count: this.counts.all},
                        {id: 'todo', label: this.text('BELVEB_BIRTHDAYS_STATUS_TODO'), count: this.counts.todo},
                        {id: 'done', label: this.text('BELVEB_BIRTHDAYS_STATUS_DONE'), count: this.counts.done},
                    ];
                },
                statusTrack: function () {
                    return this.status + ':' + this.counts.all + ':' + this.counts.todo + ':' + this.counts.done;
                },
                periodPeople: function () {
                    var self = this;
                    return this.people.filter(function (person) {
                        return self.inPeriod(person.celebration);
                    });
                },
                visible: function () {
                    if (this.period !== 'today') {
                        return this.periodPeople;
                    }
                    var status = this.status;
                    return this.periodPeople.filter(function (person) {
                        if (status === 'todo') {
                            return person.state === 'open';
                        }
                        if (status === 'done') {
                            return person.state === 'done';
                        }
                        return true;
                    });
                },
                emptyKind: function () {
                    if (this.visible.length > 0) {
                        return '';
                    }
                    if (this.period === 'today' && this.todayPeople.length > 0) {
                        return this.status === 'todo' && this.counts.done > 0 ? 'todo' : 'done';
                    }
                    return this.period;
                },
                emptyText: function () {
                    if (this.emptyKind === 'week') {
                        return this.text('BELVEB_BIRTHDAYS_EMPTY_WEEK');
                    }
                    if (this.emptyKind === 'month') {
                        return this.text('BELVEB_BIRTHDAYS_EMPTY_MONTH');
                    }
                    if (this.emptyKind === 'todo') {
                        return this.text('BELVEB_BIRTHDAYS_EMPTY_TODO');
                    }
                    return this.text('BELVEB_BIRTHDAYS_EMPTY_DONE');
                },
                groups: function () {
                    var self = this;
                    if (this.period === 'today') {
                        return [{key: 'today', title: '', count: '', items: this.visible}];
                    }
                    var order = [];
                    var map = {};
                    this.visible.forEach(function (person) {
                        if (!map[person.celebration]) {
                            map[person.celebration] = [];
                            order.push(person.celebration);
                        }
                        map[person.celebration].push(person);
                    });
                    return order.map(function (date) {
                        var items = map[date];
                        return {
                            key: date,
                            title: self.groupTitle(date, items[0] ? items[0].dateLabel : ''),
                            count: self.colleagues(items.length),
                            items: items,
                        };
                    });
                },
            },
            watch: {
                period: function () {
                    this.remember();
                },
                status: function () {
                    this.remember();
                },
                statusTrack: function () {
                    var self = this;
                    this.$nextTick(function () {
                        self.placeStatus(true);
                    });
                },
            },
            mounted: function () {
                this.remember();
                this.placeStatus(false);
            },
            methods: {
                text: function (key) {
                    return BX.message(key) || '';
                },
                inPeriod: function (date) {
                    if (this.period === 'week') {
                        return date >= this.today && date <= this.weekEnd;
                    }
                    if (this.period === 'month') {
                        return date >= this.monthStart && date <= this.monthEnd;
                    }
                    return date === this.today;
                },
                setPeriod: function (period) {
                    this.period = period;
                },
                setStatus: function (status) {
                    this.status = status;
                },
                placeStatus: function (animate) {
                    var bar = this.$el && this.$el.querySelector('.birthdays-status');
                    var thumb = bar && bar.querySelector('.birthdays-status__thumb');
                    var active = bar && bar.querySelector('.birthdays-status__tab[aria-selected="true"]');
                    if (!bar || !thumb || !active) {
                        return;
                    }
                    var top = active.offsetTop + 'px';
                    var height = active.offsetHeight + 'px';
                    var width = active.offsetWidth + 'px';
                    var transform = 'translateX(' + active.offsetLeft + 'px)';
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
                onStatusKey: function (event, index) {
                    if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                        return;
                    }
                    event.preventDefault();
                    var next = index + (event.key === 'ArrowRight' ? 1 : -1);
                    if (next < 0) {
                        next = this.statuses.length - 1;
                    }
                    if (next >= this.statuses.length) {
                        next = 0;
                    }
                    this.setStatus(this.statuses[next].id);
                    var buttons = event.currentTarget.parentNode.querySelectorAll('.birthdays-status__tab');
                    if (buttons[next]) {
                        buttons[next].focus();
                    }
                },
                onPeriodKey: function (event, index) {
                    if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                        return;
                    }
                    event.preventDefault();
                    var next = index + (event.key === 'ArrowRight' ? 1 : -1);
                    if (next < 0) {
                        next = this.periods.length - 1;
                    }
                    if (next >= this.periods.length) {
                        next = 0;
                    }
                    this.period = this.periods[next].id;
                    var button = event.currentTarget.parentNode.children[next];
                    if (button) {
                        button.focus();
                    }
                },
                shift: function (iso, days) {
                    var parts = iso.split('-');
                    var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
                    date.setDate(date.getDate() + days);
                    var month = String(date.getMonth() + 1).padStart(2, '0');
                    var day = String(date.getDate()).padStart(2, '0');
                    return date.getFullYear() + '-' + month + '-' + day;
                },
                groupTitle: function (date, label) {
                    var key = 'BELVEB_BIRTHDAYS_GROUP_DAY';
                    if (date === this.today) {
                        return this.text('BELVEB_BIRTHDAYS_GROUP_TODAY');
                    }
                    if (date === this.shift(this.today, 1)) {
                        key = 'BELVEB_BIRTHDAYS_GROUP_TOMORROW';
                    } else if (date === this.shift(this.today, 2)) {
                        key = 'BELVEB_BIRTHDAYS_GROUP_AFTER_TOMORROW';
                    }
                    var parts = date.split('-');
                    var weekday = weekdays[new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2])).getDay()];
                    return this.text(key).replace('#DATE#', label).replace('#WEEKDAY#', weekday);
                },
                colleagues: function (count) {
                    var n = Math.abs(count) % 100;
                    var n1 = n % 10;
                    var form = 5;
                    if (!(n > 10 && n < 20)) {
                        if (n1 > 1 && n1 < 5) {
                            form = 2;
                        } else if (n1 === 1) {
                            form = 1;
                        }
                    }
                    return this.text('BELVEB_BIRTHDAYS_COLLEAGUES_' + form).replace('#N#', String(count));
                },
                markDone: function () {
                    if (!this.active) {
                        return;
                    }
                    var id = this.active.id;
                    this.people.forEach(function (person) {
                        if (person.id === id) {
                            person.state = 'done';
                        }
                    });
                },
                markBlocked: function () {
                    if (!this.active) {
                        return;
                    }
                    var id = this.active.id;
                    this.people.forEach(function (person) {
                        if (person.id === id) {
                            person.state = '';
                        }
                    });
                },
                remember: function () {
                    var params = new URLSearchParams(window.location.search);
                    params.set('period', this.period);
                    params.set('status', this.status);
                    var query = params.toString();
                    history.replaceState(null, '', query ? ('?' + query) : window.location.pathname);
                },
            },
            template: '#employers-birthdays-root',
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        BX.BelvebModal.install(app);
        app.mount('#employers-birthdays');
    };
    BX.BelvebModal.ready(start);
});
</script>
