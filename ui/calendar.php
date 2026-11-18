<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_CALENDAR_UI')) {
    return;
}

define('BELVEB_CALENDAR_UI', true);
?>
<template id="ui-calendar">
<div class="w-[300px] rounded-[10px] bg-surface p-5 shadow-[0_10px_30px_rgba(13,12,84,0.15)]">
    <div class="flex items-center justify-between">
        <button type="button" class="inline-flex size-8 items-center justify-center text-heading" :aria-label="labels.prev" @click="shift(-1)">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m10 3-5 5 5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <span class="text-[18px] font-medium leading-5 text-heading">{{ labels.months[month] }} {{ year }}</span>
        <button type="button" class="inline-flex size-8 items-center justify-center text-heading" :aria-label="labels.next" @click="shift(1)">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m6 3 5 5-5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </div>
    <div class="mt-4 grid grid-cols-7 text-center text-[12px] leading-5 text-muted">
        <span v-for="name in labels.weekdays" :key="name">{{ name }}</span>
    </div>
    <div class="mt-1 grid grid-cols-7 gap-y-1 text-center">
        <template v-for="(cell, index) in cells" :key="index">
            <span v-if="!cell"></span>
            <button
                v-else
                type="button"
                class="h-9 text-[15px] leading-5"
                :class="cellClass(cell)"
                :disabled="cell.disabled"
                @click="pick(cell.iso)"
            >{{ cell.day }}</button>
        </template>
    </div>
    <div class="mt-4 flex gap-2">
        <button type="button" class="btn btn-ghost flex-1 px-2" @click="lastWeek">{{ labels.lastWeek }}</button>
        <button type="button" class="btn btn-ghost flex-1 px-2" @click="lastMonth">{{ labels.lastMonth }}</button>
    </div>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('ui-calendar', {
    template: '#ui-calendar',
    props: {
        from: {type: String, default: ''},
        to: {type: String, default: ''},
        // The last selectable day, Y-m-d.
        max: {type: String, required: true},
        labels: {type: Object, required: true},
    },
    emits: ['change'],
    data: function () {
        var anchor = this.from || this.max;

        return {
            year: parseInt(anchor.slice(0, 4), 10),
            month: parseInt(anchor.slice(5, 7), 10) - 1,
            // The first click of a period; the second click closes it.
            start: '',
        };
    },
    computed: {
        cells: function () {
            var offset = (new Date(this.year, this.month, 1).getDay() + 6) % 7;
            var days = new Date(this.year, this.month + 1, 0).getDate();
            var cells = [];
            for (var blank = 0; blank < offset; blank++) {
                cells.push(null);
            }
            for (var day = 1; day <= days; day++) {
                var iso = this.iso(this.year, this.month, day);
                cells.push({day: day, iso: iso, disabled: iso > this.max});
            }

            return cells;
        },
        rangeStart: function () {
            return this.start || this.from;
        },
        rangeEnd: function () {
            return this.start || this.to;
        },
    },
    methods: {
        iso: function (year, month, day) {
            return year + '-' + String(month + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
        },
        shift: function (step) {
            var date = new Date(this.year, this.month + step, 1);
            this.year = date.getFullYear();
            this.month = date.getMonth();
        },
        cellClass: function (cell) {
            if (cell.disabled) {
                return 'text-muted-soft';
            }
            if (cell.iso === this.rangeStart || cell.iso === this.rangeEnd) {
                return 'rounded-[5px] bg-primary text-white';
            }
            if (this.rangeStart && cell.iso > this.rangeStart && cell.iso < this.rangeEnd) {
                return 'bg-tint text-heading';
            }

            return 'text-heading hover:bg-tint';
        },
        pick: function (iso) {
            if (!this.start) {
                this.start = iso;

                return;
            }
            var first = this.start <= iso ? this.start : iso;
            var last = this.start <= iso ? iso : this.start;
            this.start = '';
            this.$emit('change', {from: first, to: last});
        },
        show: function (from, to) {
            to = to > this.max ? this.max : to;
            this.start = '';
            this.year = parseInt(from.slice(0, 4), 10);
            this.month = parseInt(from.slice(5, 7), 10) - 1;
            this.$emit('change', {from: from, to: to});
        },
        // Monday to Sunday of the previous calendar week.
        lastWeek: function () {
            var today = new Date();
            var monday = new Date(today.getFullYear(), today.getMonth(), today.getDate() - ((today.getDay() + 6) % 7) - 7);
            var sunday = new Date(monday.getFullYear(), monday.getMonth(), monday.getDate() + 6);
            this.show(this.iso(monday.getFullYear(), monday.getMonth(), monday.getDate()), this.iso(sunday.getFullYear(), sunday.getMonth(), sunday.getDate()));
        },
        lastMonth: function () {
            var today = new Date();
            var first = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            var last = new Date(today.getFullYear(), today.getMonth(), 0);
            this.show(this.iso(first.getFullYear(), first.getMonth(), 1), this.iso(last.getFullYear(), last.getMonth(), last.getDate()));
        },
    },
});
</script>
