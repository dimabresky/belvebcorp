<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-search-bar">
<div class="card relative z-20 mt-[43px] flex min-h-20 items-center justify-between border-border px-5 shadow-[0_4px_9px_rgba(154,154,154,0.12)]">
    <div class="flex items-center gap-5">
        <div class="booking-date relative flex items-center gap-[25px]">
            <button type="button" class="flex h-[52px] w-[260px] cursor-pointer items-center gap-[10px] rounded-[15px] bg-canvas px-2 text-left" @click.stop="toggle('date')">
                <img :src="assets.calendar" width="25" height="25" alt="">
                <span class="flex shrink-0 flex-col gap-[5px]">
                    <span class="h-[15px] overflow-hidden text-[15px] font-medium leading-[15px] text-muted"><?= GetMessage('BELVEB_BOOKING_DATE') ?></span>
                    <span class="h-[18px] overflow-hidden text-[18px] font-medium leading-[18px] whitespace-nowrap text-foreground">{{ filter.date }}</span>
                </span>
            </button>
            <input ref="dateInput" type="text" class="pointer-events-none absolute inset-0" style="opacity:0" readonly tabindex="-1" aria-hidden="true">
            <span class="h-[34px] w-0.5 rounded-[2px] bg-[#d2d2d2]" aria-hidden="true"></span>
        </div>
        <div class="relative">
            <button type="button" class="flex h-[52px] w-[260px] cursor-pointer items-center justify-between rounded-[15px] bg-canvas px-2 text-left" @click="toggle('time')">
                <span class="inline-flex items-center gap-[10px]">
                    <img :src="assets.time" width="22" height="22" alt="">
                    <span class="flex shrink-0 flex-col gap-[5px]">
                        <span class="h-[15px] overflow-hidden text-[15px] font-medium leading-[15px] text-muted"><?= GetMessage('BELVEB_BOOKING_TIME_LABEL') ?></span>
                        <span class="h-[18px] overflow-hidden text-[18px] font-medium leading-[18px] whitespace-nowrap text-foreground">{{ filter.timeLabel }}</span>
                    </span>
                </span>
                <img :src="assets.chevronSm" width="20" height="20" alt="">
            </button>
            <div v-if="open === 'time'" class="absolute top-full z-10 mt-2 flex w-[260px] cursor-pointer flex-col gap-3 rounded-[15px] border border-border bg-white p-2 shadow">
                <div class="relative">
                    <span class="text-[15px] font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_START') ?></span>
                    <button type="button" class="mt-1 flex w-full cursor-pointer items-center justify-between rounded-[15px] border border-border bg-white px-3 py-2 text-left text-[18px]" @click="toggleSlot('from')">
                        <span>{{ filter.timeFrom }}</span>
                        <img :src="assets.chevronSm" width="20" height="20" alt="">
                    </button>
                    <ul v-if="slot === 'from'" class="mt-1 max-h-[240px] w-full overflow-y-auto rounded-[15px] border border-border bg-white py-2 shadow">
                        <li v-for="time in startSlots" :key="time">
                            <button type="button" class="w-full cursor-pointer px-3 py-2 text-left text-[18px]" :class="time === filter.timeFrom ? 'bg-primary text-white' : 'hover:bg-canvas'" @click="pickStart(time)">{{ time }}</button>
                        </li>
                    </ul>
                </div>
                <div class="relative">
                    <span class="text-[15px] font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_END') ?></span>
                    <button type="button" class="mt-1 flex w-full cursor-pointer items-center justify-between rounded-[15px] border border-border bg-white px-3 py-2 text-left text-[18px]" @click="toggleSlot('to')">
                        <span>{{ filter.timeTo }}</span>
                        <img :src="assets.chevronSm" width="20" height="20" alt="">
                    </button>
                    <ul v-if="slot === 'to'" class="mt-1 max-h-[240px] w-full overflow-y-auto rounded-[15px] border border-border bg-white py-2 shadow">
                        <li v-for="time in endSlots" :key="time">
                            <button type="button" class="w-full cursor-pointer px-3 py-2 text-left text-[18px]" :class="time === filter.timeTo ? 'bg-primary text-white' : 'hover:bg-canvas'" @click="pickEnd(time)">{{ time }}</button>
                        </li>
                    </ul>
                </div>
                <div>
                    <span class="text-[15px] font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_DURATION') ?></span>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="duration in options.durations"
                            :key="duration"
                            type="button"
                            class="cursor-pointer rounded-[15px] border px-3 py-2 text-[18px] font-medium"
                            :class="duration === activeDuration ? 'border-primary bg-primary text-white' : 'border-border bg-white text-foreground'"
                            @click="pickDuration(duration)"
                        >{{ durationLabel(duration) }}</button>
                    </div>
                </div>
            </div>
        </div>
        <span class="h-[34px] w-0.5 rounded-[2px] bg-[#d2d2d2]" aria-hidden="true"></span>
        <div class="relative">
            <button type="button" class="flex h-[52px] w-[202px] cursor-pointer items-center justify-between rounded-[15px] bg-canvas px-2 text-left" @click="toggle('people')">
                <span class="inline-flex items-center gap-[10px]">
                    <img :src="assets.people" width="24" height="23" alt="">
                    <span class="flex shrink-0 flex-col gap-[5px]">
                        <span class="h-[15px] overflow-hidden text-[15px] font-medium leading-[15px] text-muted"><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS') ?></span>
                        <span class="h-[18px] overflow-hidden text-[18px] font-medium leading-[18px] whitespace-nowrap text-foreground">{{ filter.participants }}</span>
                    </span>
                </span>
                <img :src="assets.chevronSm" width="20" height="20" alt="">
            </button>
            <ul v-if="open === 'people'" class="absolute top-full z-10 mt-2 w-[202px] cursor-pointer rounded-[15px] border border-border bg-white p-2 shadow">
                <li v-for="count in options.participants" :key="count">
                    <button type="button" class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-[18px] hover:bg-canvas" @click="$emit('participants', count); open = ''">{{ count }}</button>
                </li>
            </ul>
        </div>
    </div>
    <button type="button" class="btn btn-search" :disabled="!canSearch" aria-label="<?= GetMessage('BELVEB_BOOKING_SEARCH') ?>" @click="$emit('search')">
        <span class="btn-search-icon" :style="{ '--icon': 'url(' + assets.search + ')' }"></span>
    </button>
</div>
</template>
<script data-skip-moving="true">
BX.Vue3.BitrixVue.mutableComponent('booking-search-bar', {
    props: {
        filter: {type: Object, required: true},
        options: {type: Object, required: true},
        assets: {type: Object, required: true},
        grid: {type: Object, required: true},
        clock: {type: Object, required: true},
    },
    data: function () {
        return {open: '', slot: ''};
    },
    computed: {
        canSearch: function () {
            var filter = this.filter;
            return Boolean(filter.date && filter.timeFrom && filter.timeTo && filter.participants);
        },
        activeDuration: function () {
            return this.total(this.filter.timeTo) - this.total(this.filter.timeFrom);
        },
        startSlots: function () {
            var shortest = this.shortest();
            var last = this.total(this.grid.workTo) - shortest;
            return this.times(this.total(this.grid.workFrom), false).filter(function (time) {
                return this.total(time) <= last;
            }, this);
        },
        endSlots: function () {
            return this.times(this.total(this.filter.timeFrom) + this.shortest(), true);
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
        var Domain = BX.Booking.Domain;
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
        this.onOutside = function (event) {
            if (self.open !== 'time' && self.open !== 'people') {
                return;
            }
            if (self.$el.contains(event.target)) {
                return;
            }
            self.open = '';
            self.slot = '';
        };
        document.addEventListener('pointerdown', this.onOutside);
    },
    beforeUnmount: function () {
        var input = this.$refs.dateInput;
        if (input && this.onPicked) {
            input.removeEventListener('changeDate', this.onPicked);
            input.removeEventListener('hide', this.onPickerHide);
        }
        if (this.onOutside) {
            document.removeEventListener('pointerdown', this.onOutside);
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
        total: function (hhmm) {
            var bits = this.parts(hhmm);
            return bits.hour * 60 + bits.minute;
        },
        hhmm: function (total) {
            return this.pad(Math.floor(total / 60)) + ':' + this.pad(total % 60);
        },
        times: function (fromTotal, includeEnd) {
            var step = this.grid.stepMinutes || 10;
            var limit = this.total(this.grid.workTo);
            var list = [];
            var cursor = Math.max(fromTotal, this.total(this.grid.workFrom));
            while (cursor < limit || (includeEnd && cursor === limit)) {
                list.push(this.hhmm(cursor));
                if (cursor === limit) {
                    break;
                }
                cursor += step;
            }
            return list;
        },
        shortest: function () {
            return Math.min.apply(null, this.options.durations);
        },
        durationLabel: function (duration) {
            if (duration === 30) {
                return BX.message('BELVEB_BOOKING_DURATION_30');
            }
            if (duration === 60) {
                return BX.message('BELVEB_BOOKING_DURATION_60');
            }
            if (duration === 90) {
                return BX.message('BELVEB_BOOKING_DURATION_90');
            }
            return BX.message('BELVEB_BOOKING_DURATION_120');
        },
        toggle: function (name) {
            var next = this.open === name ? '' : name;
            if (next !== 'time') {
                this.slot = '';
            }
            if (this.picker && next !== 'date') {
                this.picker.hide();
            }
            this.open = next;
            if (next === 'date' && this.picker) {
                this.picker.show();
            }
        },
        toggleSlot: function (name) {
            this.slot = this.slot === name ? '' : name;
        },
        span: function () {
            var length = this.total(this.filter.timeTo) - this.total(this.filter.timeFrom);
            return length > 0 ? length : this.shortest();
        },
        emitFit: function (from, to) {
            var range;
            try {
                range = BX.Booking.fitRange(from, to, this.grid.workTo);
            } catch (error) {
                return;
            }
            if (!range) {
                return;
            }
            this.$emit('range', range.start().text(), range.end().text());
        },
        pickStart: function (hhmm) {
            this.emitFit(hhmm, this.hhmm(this.total(hhmm) + this.span()));
            this.slot = '';
        },
        pickEnd: function (hhmm) {
            var from = this.total(this.filter.timeFrom);
            var end = this.total(hhmm);
            if (!(from < end)) {
                from = Math.max(this.total(this.grid.workFrom), end - this.shortest());
            }
            this.emitFit(this.hhmm(from), hhmm);
            this.slot = '';
        },
        pickDuration: function (minutes) {
            var from = this.total(this.filter.timeFrom);
            if (!(from >= 0)) {
                from = this.total(this.grid.workFrom);
            }
            this.emitFit(this.hhmm(from), this.hhmm(from + minutes));
        },
    },
    template: '#booking-search-bar',
});
</script>
<template id="booking-filter-chips">
<div class="mt-[42px] flex items-center justify-between gap-5">
    <div class="flex items-center gap-5">
        <div class="relative">
            <button type="button" class="flex w-[155px] cursor-pointer items-center justify-between rounded-[20px] border border-border bg-white px-[10px] py-4 text-[18px] font-medium leading-[22px] text-[#211c1c]" @click="open = open === 'floor' ? '' : 'floor'">
                <span>{{ floorLabel }}</span>
                <img :src="assets.chevron" width="24" height="24" alt="">
            </button>
            <ul v-if="open === 'floor'" class="absolute top-[60px] z-10 w-[155px] cursor-pointer rounded-[15px] border border-border bg-white p-2 shadow">
                <li><button type="button" class="w-full cursor-pointer px-3 py-2 text-left text-[18px]" @click="$emit('floor', ''); open = ''"><?= GetMessage('BELVEB_BOOKING_ALL') ?></button></li>
                <li v-for="floor in options.floors" :key="floor">
                    <button type="button" class="w-full cursor-pointer px-3 py-2 text-left text-[18px]" @click="$emit('floor', String(floor)); open = ''">{{ floorName(floor) }}</button>
                </li>
            </ul>
        </div>
        <div class="relative">
            <button type="button" class="flex cursor-pointer items-center gap-[65px] rounded-[20px] border border-border bg-white px-[10px] py-4 text-[18px] font-medium leading-[22px] text-[#211c1c]" @click="open = open === 'type' ? '' : 'type'">
                <span>{{ typeLabel }}</span>
                <img :src="assets.chevron" width="24" height="24" alt="">
            </button>
            <ul v-if="open === 'type'" class="absolute top-[60px] z-10 min-w-full cursor-pointer rounded-[15px] border border-border bg-white p-2 shadow">
                <li><button type="button" class="w-full cursor-pointer px-3 py-2 text-left text-[18px]" @click="$emit('type', ''); open = ''"><?= GetMessage('BELVEB_BOOKING_ALL') ?></button></li>
                <li v-for="type in options.types" :key="type.xmlId">
                    <button type="button" class="w-full cursor-pointer px-3 py-2 text-left text-[18px]" @click="$emit('type', type.xmlId); open = ''">{{ type.name }}</button>
                </li>
            </ul>
        </div>
    </div>
    <button type="button" class="btn btn-empty" @click="$emit('reset')"><?= GetMessage('BELVEB_BOOKING_RESET') ?></button>
</div>
</template>
<script data-skip-moving="true">
BX.Vue3.BitrixVue.mutableComponent('booking-filter-chips', {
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
    mounted: function () {
        var self = this;
        this.onOutside = function (event) {
            if (self.open === '') {
                return;
            }
            if (self.$el.contains(event.target)) {
                return;
            }
            self.open = '';
        };
        document.addEventListener('pointerdown', this.onOutside);
    },
    beforeUnmount: function () {
        if (this.onOutside) {
            document.removeEventListener('pointerdown', this.onOutside);
        }
    },
    methods: {
        floorName: function (floor) {
            return BX.message('BELVEB_BOOKING_FLOOR_LABEL').replace('#FLOOR#', floor);
        },
    },
    template: '#booking-filter-chips',
});
</script>
