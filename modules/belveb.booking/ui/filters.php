<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-booking-search-bar">
<div class="card mt-[43px] flex h-20 items-center justify-between border-border px-5 shadow-[0_4px_9px_rgba(154,154,154,0.12)]">
    <div class="flex items-center gap-5">
        <div class="belveb-booking-date relative flex items-center gap-[25px]">
            <button type="button" class="flex w-[260px] items-center gap-[10px] rounded-[15px] bg-canvas px-2 py-[11px] text-left" @click.stop="toggle('date')">
                <img :src="assets.calendar" width="25" height="25" alt="">
                <span class="flex flex-col gap-[5px]">
                    <span class="text-[13px] font-medium leading-[14px] text-muted"><?= GetMessage('BELVEB_BOOKING_DATE') ?></span>
                    <span class="text-[15px] font-medium leading-[15px] text-foreground">{{ filter.date }}</span>
                </span>
            </button>
            <input ref="dateInput" type="text" class="pointer-events-none absolute inset-0" style="opacity:0" readonly tabindex="-1" aria-hidden="true">
            <span class="h-[34px] w-0.5 rounded-[2px] bg-[#d2d2d2]" aria-hidden="true"></span>
        </div>
        <div class="relative">
            <button type="button" class="flex w-[260px] items-center justify-between rounded-[15px] bg-canvas px-2 py-[11px] text-left" @click="toggle('time')">
                <span class="inline-flex items-center gap-[10px]">
                    <img :src="assets.time" width="22" height="22" alt="">
                    <span class="flex flex-col gap-[5px]">
                        <span class="text-[13px] font-medium leading-[14px] text-muted"><?= GetMessage('BELVEB_BOOKING_TIME_LABEL') ?></span>
                        <span class="text-[15px] font-medium leading-[15px] text-foreground">{{ filter.timeLabel }}</span>
                    </span>
                </span>
                <img :src="assets.chevronSm" width="20" height="20" alt="">
            </button>
            <div v-if="open === 'time'" class="absolute top-[70px] z-10 flex w-[260px] overflow-hidden rounded-[15px] border border-border bg-white shadow">
                <ul class="max-h-[240px] flex-1 overflow-y-auto border-r border-border py-2">
                    <li v-for="hour in hours" :key="hour">
                        <button type="button" class="w-full px-3 py-2 text-left text-[15px]" :class="hour === startHour ? 'bg-primary text-white' : 'hover:bg-canvas'" @click="pickHour(hour)">{{ hour }}</button>
                    </li>
                </ul>
                <ul class="max-h-[240px] flex-1 overflow-y-auto py-2">
                    <li v-for="minute in minutes" :key="minute">
                        <button type="button" class="w-full px-3 py-2 text-left text-[15px]" :class="minute === startMinute ? 'bg-primary text-white' : 'hover:bg-canvas'" @click="pickMinute(minute)">{{ minute }}</button>
                    </li>
                </ul>
            </div>
        </div>
        <span class="h-[34px] w-0.5 rounded-[2px] bg-[#d2d2d2]" aria-hidden="true"></span>
        <div class="relative">
            <button type="button" class="flex w-[202px] items-center justify-between rounded-[15px] bg-canvas px-2 py-[11px] text-left" @click="toggle('people')">
                <span class="inline-flex items-center gap-[10px]">
                    <img :src="assets.people" width="24" height="23" alt="">
                    <span class="flex flex-col gap-[5px]">
                        <span class="text-[13px] font-medium leading-[14px] text-muted"><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS') ?></span>
                        <span class="text-[15px] font-medium leading-[15px] text-foreground">{{ filter.participants }}</span>
                    </span>
                </span>
                <img :src="assets.chevronSm" width="20" height="20" alt="">
            </button>
            <ul v-if="open === 'people'" class="absolute top-[70px] z-10 w-[202px] rounded-[15px] border border-border bg-white p-2 shadow">
                <li v-for="count in options.participants" :key="count">
                    <button type="button" class="w-full rounded-lg px-3 py-2 text-left text-[15px] hover:bg-canvas" @click="$emit('participants', count); open = ''">{{ count }}</button>
                </li>
            </ul>
        </div>
    </div>
    <button type="button" class="flex h-14 w-[85px] cursor-pointer items-center justify-center rounded-lg border-0 bg-[#4470e2]" aria-label="<?= GetMessage('BELVEB_BOOKING_SEARCH') ?>" @click="$emit('search')">
        <img :src="assets.search" width="25" height="25" alt="">
    </button>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-search-bar', {
    props: {
        filter: {type: Object, required: true},
        options: {type: Object, required: true},
        assets: {type: Object, required: true},
        grid: {type: Object, required: true},
        clock: {type: Object, required: true},
    },
    data: function () {
        return {open: ''};
    },
    computed: {
        startHour: function () {
            return this.filter.timeFrom.slice(0, 2);
        },
        startMinute: function () {
            return this.filter.timeFrom.slice(3, 5);
        },
        hours: function () {
            var from = this.parts(this.grid.workFrom);
            var to = this.parts(this.grid.workTo);
            var last = to.minute === 0 ? to.hour - 1 : to.hour;
            var list = [];
            var hour;
            for (hour = from.hour; hour <= last && hour < 24; hour += 1) {
                list.push(this.pad(hour));
            }
            return list;
        },
        minutes: function () {
            return this.minutesFor(this.startHour);
        },
    },
    watch: {
        'filter.date': function (value) {
            if (this.picker) {
                this.picker.setDate(value, {autohide: false});
            }
        },
    },
    mounted: function () {
        var input = this.$refs.dateInput;
        var Domain = BX.Belveb.Booking.Domain;
        var today = new Domain.CalendarDate(this.clock.date);
        var last = today.plusDays(Domain.rules.horizonDays);
        var self = this;
        this.picker = new Datepicker(input, {
            language: 'ru',
            format: 'dd.mm.yyyy',
            autohide: true,
            weekStart: 1,
            todayHighlight: true,
            showOnClick: false,
            showOnFocus: false,
            minDate: new Date(today.stamp),
            maxDate: new Date(last.stamp),
        });
        this.picker.setDate(this.filter.date, {autohide: false});
        this.onPicked = function (event) {
            var date = event.detail.date;
            if (!date) {
                return;
            }
            var text = self.pad(date.getDate()) + '.' + self.pad(date.getMonth() + 1) + '.' + date.getFullYear();
            if (text === self.filter.date) {
                return;
            }
            self.$emit('date', text);
        };
        this.onPickerHide = function () {
            if (self.open === 'date') {
                self.open = '';
            }
        };
        input.addEventListener('changeDate', this.onPicked);
        input.addEventListener('hide', this.onPickerHide);
    },
    beforeUnmount: function () {
        var input = this.$refs.dateInput;
        if (input && this.onPicked) {
            input.removeEventListener('changeDate', this.onPicked);
            input.removeEventListener('hide', this.onPickerHide);
        }
        if (this.picker) {
            this.picker.destroy();
        }
    },
    methods: {
        pad: function (value) {
            return String(value).padStart(2, '0');
        },
        parts: function (hhmm) {
            var bits = hhmm.split(':');
            return {hour: Number(bits[0]), minute: Number(bits[1])};
        },
        minutesFor: function (hourText) {
            var step = this.grid.stepMinutes || 10;
            var from = this.parts(this.grid.workFrom);
            var to = this.parts(this.grid.workTo);
            var hour = Number(hourText);
            var fromTotal = from.hour * 60 + from.minute;
            var toTotal = to.hour * 60 + to.minute;
            var list = [];
            var minute;
            for (minute = 0; minute < 60; minute += step) {
                var total = hour * 60 + minute;
                if (total >= fromTotal && total < toTotal) {
                    list.push(this.pad(minute));
                }
            }
            return list;
        },
        toggle: function (name) {
            var next = this.open === name ? '' : name;
            if (this.picker && next !== 'date') {
                this.picker.hide();
            }
            this.open = next;
            if (next === 'date' && this.picker) {
                this.picker.show();
            }
        },
        pickHour: function (hour) {
            var minutes = this.minutesFor(hour);
            var minute = minutes.indexOf(this.startMinute) >= 0 ? this.startMinute : minutes[0];
            if (!minute) {
                return;
            }
            this.$emit('time', hour + ':' + minute);
        },
        pickMinute: function (minute) {
            this.$emit('time', this.startHour + ':' + minute);
            this.open = '';
        },
    },
    template: '#belveb-booking-search-bar',
});
</script>
<template id="belveb-booking-filter-chips">
<div class="mt-[27px] flex items-center justify-between gap-5">
    <div class="flex items-center gap-5">
        <div class="relative">
            <button type="button" class="flex w-[155px] cursor-pointer items-center justify-between rounded-[20px] border border-border bg-white px-[10px] py-4 text-[15px] font-medium leading-[22px] text-[#211c1c]" @click="open = open === 'floor' ? '' : 'floor'">
                <span>{{ floorLabel }}</span>
                <img :src="assets.chevron" width="24" height="24" alt="">
            </button>
            <ul v-if="open === 'floor'" class="absolute top-[60px] z-10 w-[155px] rounded-[15px] border border-border bg-white p-2 shadow">
                <li><button type="button" class="w-full px-3 py-2 text-left text-[15px]" @click="$emit('floor', ''); open = ''"><?= GetMessage('BELVEB_BOOKING_ALL') ?></button></li>
                <li v-for="floor in options.floors" :key="floor">
                    <button type="button" class="w-full px-3 py-2 text-left text-[15px]" @click="$emit('floor', String(floor)); open = ''">{{ floorName(floor) }}</button>
                </li>
            </ul>
        </div>
        <div class="relative">
            <button type="button" class="flex cursor-pointer items-center gap-[65px] rounded-[20px] border border-border bg-white px-[10px] py-4 text-[15px] font-medium leading-[22px] text-[#211c1c]" @click="open = open === 'type' ? '' : 'type'">
                <span>{{ typeLabel }}</span>
                <img :src="assets.chevron" width="24" height="24" alt="">
            </button>
            <ul v-if="open === 'type'" class="absolute top-[60px] z-10 min-w-full rounded-[15px] border border-border bg-white p-2 shadow">
                <li><button type="button" class="w-full px-3 py-2 text-left text-[15px]" @click="$emit('type', ''); open = ''"><?= GetMessage('BELVEB_BOOKING_ALL') ?></button></li>
                <li v-for="type in options.types" :key="type.xmlId">
                    <button type="button" class="w-full px-3 py-2 text-left text-[15px]" @click="$emit('type', type.xmlId); open = ''">{{ type.name }}</button>
                </li>
            </ul>
        </div>
    </div>
    <button type="button" class="cursor-pointer border-0 bg-transparent text-[15px] font-medium leading-[22px] text-primary" @click="$emit('reset')"><?= GetMessage('BELVEB_BOOKING_RESET') ?></button>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-filter-chips', {
    props: {
        filter: {type: Object, required: true},
        options: {type: Object, required: true},
        assets: {type: Object, required: true},
    },
    data: function () {
        return {open: ''};
    },
    computed: {
        floorLabel: function () {
            return this.filter.floor
                ? BX.message('BELVEB_BOOKING_FLOOR_LABEL').replace('#FLOOR#', this.filter.floor)
                : BX.message('BELVEB_BOOKING_FLOOR');
        },
        typeLabel: function () {
            var selected = this.options.types.find(function (type) {
                return type.xmlId === this.filter.type;
            }, this);
            return selected ? selected.name : BX.message('BELVEB_BOOKING_TYPE');
        },
    },
    methods: {
        floorName: function (floor) {
            return BX.message('BELVEB_BOOKING_FLOOR_LABEL').replace('#FLOOR#', floor);
        },
    },
    template: '#belveb-booking-filter-chips',
});
</script>
