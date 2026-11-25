<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');

$errorIcon = $templateFolder . '/images/icon-load-error.svg';
$view = is_array($arResult['VIEW'] ?? null) ? $arResult['VIEW'] : ['status' => 'error', 'rows' => []];
$calendar = is_array($arResult['CALENDAR'] ?? null) ? $arResult['CALENDAR'] : ['status' => 'error', 'days' => new \stdClass()];
$keys = [
    'BELVEB_HOME_EVENTS_TAB_EVENTS',
    'BELVEB_HOME_EVENTS_TAB_CALENDAR',
    'BELVEB_HOME_EVENTS_TODAY',
    'BELVEB_HOME_EVENTS_PREV',
    'BELVEB_HOME_EVENTS_NEXT',
    'BELVEB_HOME_EVENTS_EMPTY_DAY',
    'BELVEB_HOME_EVENTS_BIRTHDAY',
    'BELVEB_HOME_EVENTS_ERROR_TITLE',
    'BELVEB_HOME_EVENTS_ERROR_TEXT',
    'BELVEB_HOME_EVENTS_RETRY',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}
$payload = [
    'component' => (string) ($arResult['COMPONENT'] ?? 'belveb:home.events'),
    'signed' => (string) ($arResult['SIGNED'] ?? ''),
    'status' => (string) ($view['status'] ?? 'error'),
    'rows' => is_array($view['rows'] ?? null) ? $view['rows'] : [],
    'calendar' => $calendar,
];
?>
<section class="home-events card flex h-full min-h-[382px] w-full min-w-0 flex-col overflow-hidden" aria-labelledby="events-title">
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="home-events-root" class="flex min-h-0 flex-1 flex-col"></div>
    <script type="application/json" id="home-events-data"><?= Json::encode($payload) ?></script>
    <template id="home-events">
        <div class="flex min-h-0 flex-1 flex-col">
            <?php include __DIR__ . '/ui/tabs.php'; ?>
            <div v-if="tab === 'events' && status === 'error'" class="flex flex-1 flex-col items-center justify-center px-4 py-8 text-center">
                <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-[#ffd9dd]">
                    <img src="<?= htmlspecialcharsbx($errorIcon) ?>" width="30" height="30" alt="">
                </span>
                <p class="home-events__error-title">{{ text('BELVEB_HOME_EVENTS_ERROR_TITLE') }}</p>
                <p class="home-events__error-text">{{ text('BELVEB_HOME_EVENTS_ERROR_TEXT') }}</p>
                <button type="button" class="home-events__retry" @click="reload">{{ text('BELVEB_HOME_EVENTS_RETRY') }}</button>
            </div>
            <?php include __DIR__ . '/ui/summary.php'; ?>
            <?php include __DIR__ . '/ui/calendar.php'; ?>
        </div>
    </template>
    <script>
    BX.ready(function () {
        var payload = JSON.parse(document.getElementById('home-events-data').textContent);
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp({
            data: function () {
                var calendar = payload.calendar || { status: 'error', days: {} };
                return {
                    tab: 'events',
                    status: payload.status || 'error',
                    rows: payload.rows || [],
                    calendar: calendar,
                    calendarStatus: calendar.status || 'error',
                    selected: '',
                    calendarBusy: false,
                    indicatorLeft: '0px',
                    indicatorWidth: '80px',
                };
            },
            computed: {
                cells: function () {
                    var year = Number(this.calendar.year);
                    var month = Number(this.calendar.month);
                    if (!year || !month) {
                        return [];
                    }
                    var lead = (new Date(year, month - 1, 1).getDay() + 6) % 7;
                    var count = new Date(year, month, 0).getDate();
                    var cells = [];
                    var index;
                    for (index = 0; index < lead; index++) {
                        cells.push(0);
                    }
                    for (index = 1; index <= count; index++) {
                        cells.push(index);
                    }
                    while (cells.length % 7 !== 0) {
                        cells.push(0);
                    }
                    return cells;
                },
                currentMonth: function () {
                    var today = this.calendar.today || '';
                    return today.slice(0, 7) === this.monthPrefix(this.calendar);
                },
                selectedItems: function () {
                    var days = this.calendar.days;
                    if (!days || Array.isArray(days)) {
                        return [];
                    }
                    var list = days[this.selected];
                    return Array.isArray(list) ? list : [];
                },
                eventItems: function () {
                    return this.selectedItems.filter(function (item) {
                        return item.kind !== 'birthday';
                    });
                },
                birthdayItems: function () {
                    return this.selectedItems.filter(function (item) {
                        return item.kind === 'birthday';
                    });
                },
                indicatorStyle: function () {
                    return { left: this.indicatorLeft, width: this.indicatorWidth };
                },
            },
            watch: {
                tab: function (tab) {
                    var self = this;
                    if (tab === 'calendar' && this.calendarStatus === 'idle') {
                        this.loadMonth(Number(this.calendar.year), Number(this.calendar.month), this.calendar.today);
                    }
                    this.$nextTick(function () {
                        self.placeIndicator();
                    });
                },
            },
            mounted: function () {
                this.selected = this.defaultDay(this.calendar);
                var self = this;
                this.onResize = function () {
                    self.placeIndicator();
                };
                window.addEventListener('resize', this.onResize);
                this.$nextTick(function () {
                    self.placeIndicator();
                });
            },
            beforeUnmount: function () {
                window.removeEventListener('resize', this.onResize);
            },
            methods: {
                text: function (key) {
                    return BX.message(key) || '';
                },
                monthPrefix: function (calendar) {
                    return calendar.year + '-' + String(calendar.month).padStart(2, '0');
                },
                defaultDay: function (calendar) {
                    var today = calendar.today || '';
                    var prefix = this.monthPrefix(calendar);
                    if (today.slice(0, 7) === prefix) {
                        return today;
                    }
                    if (!calendar.year || !calendar.month) {
                        return '';
                    }
                    return prefix + '-01';
                },
                dateKey: function (day) {
                    if (!day) {
                        return '';
                    }
                    return this.monthPrefix(this.calendar) + '-' + String(day).padStart(2, '0');
                },
                isToday: function (day) {
                    return this.dateKey(day) === (this.calendar.today || '');
                },
                isSelected: function (day) {
                    var key = this.dateKey(day);
                    return key !== '' && key === this.selected && key !== (this.calendar.today || '');
                },
                marked: function (day) {
                    var days = this.calendar.days;
                    if (!days || Array.isArray(days)) {
                        return false;
                    }
                    var list = days[this.dateKey(day)];
                    return Array.isArray(list) && list.length > 0;
                },
                select: function (day) {
                    if (!day) {
                        return;
                    }
                    this.selected = this.dateKey(day);
                },
                placeIndicator: function () {
                    var button = this.$refs[this.tab === 'calendar' ? 'tabCalendar' : 'tabEvents'];
                    if (!button) {
                        return;
                    }
                    this.indicatorLeft = button.offsetLeft + 'px';
                    this.indicatorWidth = button.offsetWidth + 'px';
                },
                reload: function () {
                    var self = this;
                    this.status = 'loading';
                    BX.ajax.runComponentAction(payload.component, 'summary', {
                        mode: 'class',
                        signedParameters: payload.signed,
                        data: {},
                    }).then(function (response) {
                        var data = response && response.data ? response.data : {};
                        self.rows = data.rows || [];
                        self.status = data.status || 'ready';
                    }, function () {
                        self.status = 'error';
                    });
                },
                shift: function (delta) {
                    if (this.calendarBusy) {
                        return;
                    }
                    var year = Number(this.calendar.year);
                    var month = Number(this.calendar.month) + delta;
                    if (month < 1) {
                        month = 12;
                        year -= 1;
                    }
                    if (month > 12) {
                        month = 1;
                        year += 1;
                    }
                    this.loadMonth(year, month);
                },
                goToday: function () {
                    var parts = (this.calendar.today || '').split('-');
                    if (parts.length < 2) {
                        return;
                    }
                    this.loadMonth(Number(parts[0]), Number(parts[1]), this.calendar.today);
                },
                reloadMonth: function () {
                    this.loadMonth(Number(this.calendar.year), Number(this.calendar.month), this.selected);
                },
                loadMonth: function (year, month, select) {
                    var self = this;
                    this.calendarBusy = true;
                    if (this.calendarStatus !== 'ready') {
                        this.calendarStatus = 'loading';
                    }
                    BX.ajax.runComponentAction(payload.component, 'month', {
                        mode: 'class',
                        signedParameters: payload.signed,
                        data: { year: year, month: month },
                    }).then(function (response) {
                        var data = response && response.data ? response.data : {};
                        if (data.status === 'error') {
                            self.calendarStatus = 'error';
                            self.calendarBusy = false;
                            return;
                        }
                        self.calendar = data;
                        self.calendarStatus = 'ready';
                        self.selected = select || self.defaultDay(data);
                        self.calendarBusy = false;
                    }, function () {
                        self.calendarStatus = 'error';
                        self.calendarBusy = false;
                    });
                },
            },
            template: '#home-events',
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.mount('#home-events-root');
    });
    </script>
</section>
