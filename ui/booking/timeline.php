<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-time-picker">
<div class="w-full min-w-0 rounded-[16px] bg-white p-5 shadow">
    <div class="flex items-center justify-between">
        <h2 class="text-[25pt] font-bold text-foreground"><?= GetMessage('BELVEB_BOOKING_PICK_TIME') ?></h2>
        <span class="inline-flex items-center gap-[6px] text-[15pt] text-[#059669]">
            <span class="h-2 w-2 rounded-full bg-[#10b981]"></span>
            <?= GetMessage('BELVEB_BOOKING_UPDATED_AT') ?> {{ updatedAt || clock.time }}
        </span>
    </div>
    <div class="mt-4 flex items-center gap-2">
        <button type="button" class="shrink-0 rounded-lg border border-border p-2" :class="canPrev ? '' : 'opacity-40'" :disabled="!canPrev" @click="shift(-1)">
            <img :src="assets.chevronSm" width="16" height="16" alt="" style="transform:rotate(180deg)">
        </button>
        <div class="flex min-w-0 flex-1 gap-2 overflow-x-auto">
            <button
                v-for="day in days"
                :key="day.date"
                type="button"
                class="h-[65px] w-[100px] shrink-0 rounded-xl border text-center"
                :class="day.selected ? 'border-primary bg-primary text-white' : 'border-border bg-white'"
                @click="$emit('day', day.date)"
            >
                <span class="block text-[15pt]" :class="day.selected ? 'text-white' : (day.weekend ? 'text-[#fb7185]' : 'text-muted')">{{ day.weekday }}</span>
                <span class="block text-[18pt] font-medium">{{ day.caption }}</span>
            </button>
        </div>
        <button type="button" class="shrink-0 rounded-lg border border-border p-2" :class="canNext ? '' : 'opacity-40'" :disabled="!canNext" @click="shift(1)">
            <img :src="assets.chevronSm" width="16" height="16" alt="">
        </button>
    </div>
    <div class="mt-5 max-w-full overflow-x-auto rounded-xl border border-border" @mouseup="stopDrag" @mouseleave="stopDrag">
        <div :style="{width: trackWidth}">
            <div class="flex h-[36px] items-end border-b border-border bg-[#f8fafc]">
                <span v-for="column in columns" :key="'h-' + column.from" class="shrink-0 overflow-visible whitespace-nowrap border-l border-border pl-1 text-[15pt] text-muted" style="flex:0 0 56px">{{ hourLabel(column) }}</span>
            </div>
            <div class="relative flex h-[96px]">
                <button
                    v-for="column in columns"
                    :key="column.from"
                    type="button"
                    class="shrink-0 border-l"
                    style="flex:0 0 56px"
                    :class="columnClass(column)"
                    @mousedown.prevent="startDrag(column)"
                    @mouseenter="moveDrag(column)"
                ></button>
                <div
                    v-for="card in cards"
                    :key="card.from + card.state"
                    class="pointer-events-none absolute top-2 flex h-[80px] flex-col overflow-hidden rounded-lg border-l-4 px-2 py-1"
                    :class="cardClass(card)"
                    :style="cardStyle(card)"
                >
                    <span class="truncate text-[12px] font-medium leading-4">{{ cardTitle(card) }}</span>
                    <span v-if="card.state !== 'selected'" class="truncate text-[12px] leading-4 opacity-75">{{ card.from }}–{{ card.to }}</span>
                    <span class="truncate text-[12px] leading-4 opacity-75">{{ cardNote(card) }}</span>
                </div>
                <span v-if="nowLeft" class="pointer-events-none absolute top-0 h-full w-0.5 bg-[#f43f5e]" :style="{left: nowLeft}">
                    <span class="absolute -top-1 left-[-4px] h-[10px] w-[10px] rounded-full bg-[#f43f5e]"></span>
                </span>
            </div>
        </div>
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-4 text-[15pt] text-muted">
        <span class="inline-flex items-center gap-[6px]"><span class="h-3 w-3 rounded border border-border"></span><?= GetMessage('BELVEB_BOOKING_FREE') ?></span>
        <span class="inline-flex items-center gap-[6px]"><span class="h-3 w-3 rounded bg-[#cbd5e1]"></span><?= GetMessage('BELVEB_BOOKING_BUSY') ?></span>
        <span class="inline-flex items-center gap-[6px]"><span class="h-3 w-3 rounded bg-[#6ee7b7]"></span><?= GetMessage('BELVEB_BOOKING_MINE') ?></span>
        <span class="inline-flex items-center gap-[6px]"><span class="h-3 w-3 rounded bg-primary"></span><?= GetMessage('BELVEB_BOOKING_SELECTED') ?></span>
        <span class="inline-flex items-center gap-[6px]"><span class="h-3 w-0.5 bg-[#f43f5e]"></span><?= GetMessage('BELVEB_BOOKING_NOW') ?></span>
        <span class="ml-auto"><?= GetMessage('BELVEB_BOOKING_DRAG_HINT') ?></span>
    </div>
    <div class="mt-5 flex w-full flex-wrap items-end gap-4 rounded-xl bg-canvas p-4">
        <label class="flex w-[140px] flex-col gap-1 text-[15pt] text-muted">
            <?= GetMessage('BELVEB_BOOKING_START') ?>
            <span class="flex h-12 items-center rounded-lg border border-border bg-white px-3 text-[18pt] text-foreground">{{ timeFrom }}</span>
        </label>
        <label class="flex w-[140px] flex-col gap-1 text-[15pt] text-muted">
            <?= GetMessage('BELVEB_BOOKING_END') ?>
            <span class="flex h-12 items-center rounded-lg border border-border bg-white px-3 text-[18pt] text-foreground">{{ timeTo }}</span>
        </label>
        <div class="flex flex-col gap-1">
            <span class="text-[15pt] text-muted"><?= GetMessage('BELVEB_BOOKING_DURATION') ?></span>
            <div class="flex flex-wrap gap-1">
                <button
                    v-for="duration in durations"
                    :key="duration"
                    type="button"
                    class="rounded-lg border px-3 py-2 text-[18pt]"
                    :class="duration === activeDuration ? 'border-primary bg-primary text-white' : 'border-border bg-white text-foreground'"
                    @click="$emit('duration', duration)"
                >{{ durationLabel(duration) }}</button>
            </div>
        </div>
        <button v-if="showSubmit" type="button" class="ml-auto shrink-0 rounded-lg bg-primary px-6 py-2.5 text-[15pt] font-medium text-white disabled:opacity-40" :disabled="disabled" @click="$emit('submit')">{{ bookLabel() }}</button>
    </div>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-time-picker', {
    props: {
        clock: {type: Object, required: true},
        selected: {type: String, required: true},
        horizonDays: {type: Number, default: 90},
        assets: {type: Object, required: true},
        slots: {type: Array, required: true},
        now: {type: String, default: ''},
        grid: {type: Object, required: true},
        updatedAt: {type: String, default: ''},
        timeFrom: {type: String, required: true},
        timeTo: {type: String, required: true},
        durations: {type: Array, required: true},
        disabled: {type: Boolean, default: false},
        showSubmit: {type: Boolean, default: true},
    },
    data: function () {
        return {dragFrom: '', windowOffset: 0};
    },
    computed: {
        activeDuration: function () {
            return this.minutes(this.timeTo) - this.minutes(this.timeFrom);
        },
        mark: function () {
            if (this.now) {
                return this.now;
            }
            return this.selected === this.clock.date ? this.clock.time : '';
        },
        days: function () {
            var Domain = BX.Booking.Domain;
            var today = new Domain.CalendarDate(this.clock.date);
            var last = today.plusDays(this.horizonDays);
            var start = today.plusDays(this.windowOffset);
            var months = String(BX.message('BELVEB_BOOKING_MONTHS') || '').split(',');
            var days = [];
            var index;
            for (index = 0; index < 7; index++) {
                var date = start.plusDays(index);
                if (date.compare(last) > 0) {
                    break;
                }
                var parts = date.text().split('.');
                days.push({
                    date: date.text(),
                    weekday: date.text() === today.text()
                        ? BX.message('BELVEB_BOOKING_TODAY')
                        : BX.message('BELVEB_BOOKING_WEEKDAY_' + date.weekday()),
                    caption: String(Number(parts[0])) + ' ' + (months[Number(parts[1]) - 1] || ''),
                    weekend: date.weekday() >= 6,
                    selected: date.text() === this.selected,
                });
            }
            return days;
        },
        canPrev: function () {
            return this.windowOffset > 0;
        },
        canNext: function () {
            return this.windowOffset + 7 <= this.horizonDays;
        },
        columns: function () {
            var step = 30;
            var cursor = this.minutes(this.grid.workFrom);
            var end = this.minutes(this.grid.workTo);
            var columns = [];
            while (cursor + step <= end) {
                columns.push({from: this.hhmm(cursor), to: this.hhmm(cursor + step)});
                cursor += step;
            }
            return columns;
        },
        trackWidth: function () {
            return (this.columns.length * 56) + 'px';
        },
        cards: function () {
            var groups = [];
            var current = null;
            this.slots.forEach(function (slot) {
                var marked = slot.state === 'busy' || slot.state === 'mine' || slot.state === 'selected';
                var join = current
                    && marked
                    && slot.state === current.state
                    && slot.title === current.title
                    && slot.organizer === current.organizer
                    && slot.from === current.to;
                if (join) {
                    current.to = slot.to;
                    return;
                }
                current = null;
                if (!marked) {
                    return;
                }
                current = {
                    from: slot.from,
                    to: slot.to,
                    state: slot.state,
                    title: slot.title,
                    organizer: slot.organizer,
                };
                groups.push(current);
            });
            return groups;
        },
        nowLeft: function () {
            if (!this.mark) {
                return '';
            }
            var start = this.minutes(this.grid.workFrom);
            var end = this.minutes(this.grid.workTo);
            var ratio = (this.minutes(this.mark) - start) / (end - start);
            if (ratio < 0 || ratio > 1) {
                return '';
            }
            return ratio * 100 + '%';
        },
    },
    watch: {
        selected: function () {
            this.reveal();
        },
    },
    mounted: function () {
        this.reveal();
    },
    methods: {
        minutes: function (hhmm) {
            var parts = String(hhmm || '').split(':');
            return Number(parts[0]) * 60 + Number(parts[1]);
        },
        hhmm: function (total) {
            var hour = Math.floor(total / 60);
            var minute = total % 60;
            return String(hour).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
        },
        reveal: function () {
            var Domain = BX.Booking.Domain;
            var today = new Domain.CalendarDate(this.clock.date);
            var picked = new Domain.CalendarDate(this.selected);
            var diff = Math.round((picked.stamp - today.stamp) / 86400000);
            if (diff < this.windowOffset || diff >= this.windowOffset + 7) {
                this.windowOffset = Math.max(0, Math.floor(diff / 7) * 7);
            }
        },
        shift: function (step) {
            var next = this.windowOffset + step * 7;
            if (next < 0 || next > this.horizonDays) {
                return;
            }
            this.windowOffset = next;
        },
        hourLabel: function (slot) {
            return slot.from.slice(3) === '00' ? slot.from : '';
        },
        columnClass: function (slot) {
            var past = this.mark && slot.from < this.mark;
            return past ? 'border-[#f1f5f9] bg-[#f1f5f9]' : 'border-border bg-white';
        },
        cardClass: function (card) {
            if (card.state === 'selected') {
                return 'border-tint bg-primary text-white';
            }
            if (card.state === 'mine') {
                return 'border-[#10b981] bg-[#d1fae5] text-[#065f46]';
            }
            return 'border-[#94a3b8] bg-[#e2e8f0] text-[#334155]';
        },
        cardStyle: function (card) {
            var start = this.minutes(this.grid.workFrom);
            var span = this.minutes(this.grid.workTo) - start;
            return {
                left: ((this.minutes(card.from) - start) / span * 100) + '%',
                width: ((this.minutes(card.to) - this.minutes(card.from)) / span * 100) + '%',
            };
        },
        cardTitle: function (card) {
            if (card.state === 'selected') {
                return card.from + '–' + card.to;
            }
            return card.title;
        },
        cardNote: function (card) {
            if (card.state === 'selected') {
                var count = this.minutes(card.to) - this.minutes(card.from);
                return BX.message('BELVEB_BOOKING_MINUTES').replace('#COUNT#', count);
            }
            if (card.state === 'mine') {
                return BX.message('BELVEB_BOOKING_YOU');
            }
            return card.organizer;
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
        bookLabel: function () {
            return BX.message('BELVEB_BOOKING_BOOK_AT').replace('#TIME#', this.timeFrom + ' – ' + this.timeTo);
        },
        startDrag: function (slot) {
            this.dragFrom = slot.from;
            this.$emit('select', slot.from, slot.to);
        },
        moveDrag: function (slot) {
            if (!this.dragFrom) {
                return;
            }
            var from = this.dragFrom < slot.from ? this.dragFrom : slot.from;
            var to = this.dragFrom < slot.from ? slot.to : this.slotEnd(this.dragFrom);
            this.$emit('select', from, to);
        },
        slotEnd: function (from) {
            var match = this.columns.find(function (column) {
                return column.from === from;
            });
            return match ? match.to : from;
        },
        stopDrag: function () {
            this.dragFrom = '';
        },
    },
    template: '#booking-time-picker',
});
</script>
<template id="booking-day-table">
<section class="mt-12">
    <h2 class="text-[25pt] font-bold leading-[43px] text-foreground">{{ dayTitle }}</h2>
    <table class="mt-6 w-full text-left text-[15px]">
        <thead class="text-[15pt] text-muted">
            <tr>
                <th class="py-3 font-medium"><?= GetMessage('BELVEB_BOOKING_TIME') ?></th>
                <th class="py-3 font-medium"><?= GetMessage('BELVEB_BOOKING_SUBJECT_COLUMN') ?></th>
                <th class="py-3 font-medium"><?= GetMessage('BELVEB_BOOKING_ORGANIZER') ?></th>
                <th class="py-3 font-medium"></th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="row in rows" :key="row.id" class="border-t border-border">
                <td class="py-4">{{ row.timeLabel }}</td>
                <td class="py-4">{{ row.title }}</td>
                <td class="py-4">{{ row.organizer.name }}</td>
                <td class="py-4 text-right">
                    <button v-if="row.canCancel" type="button" class="text-primary" @click="$emit('cancel', row.id)"><?= GetMessage('BELVEB_BOOKING_CANCEL') ?></button>
                </td>
            </tr>
            <tr v-if="rows.length === 0">
                <td colspan="4" class="py-4 text-[15pt] text-muted"><?= GetMessage('BELVEB_BOOKING_DAY_EMPTY') ?></td>
            </tr>
        </tbody>
    </table>
</section>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-day-table', {
    props: {
        rows: {type: Array, required: true},
        dateLabel: {type: String, required: true},
    },
    computed: {
        dayTitle: function () {
            return BX.message('BELVEB_BOOKING_DAY_TITLE').replace('#DATE#', this.dateLabel);
        },
    },
    template: '#booking-day-table',
});
</script>
