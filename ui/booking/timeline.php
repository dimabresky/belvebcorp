<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<?php include __DIR__ . '/format.php'; ?>
<template id="booking-time-picker">
<div class="w-full min-w-0" :class="plain ? '' : 'rounded-[16px] border border-bk-line bg-white p-5'">
    <div v-if="!plain" class="flex items-center justify-between">
        <h2 class="font-bold text-foreground" style="font-size:25px;line-height:28px"><?= GetMessage('BELVEB_BOOKING_PICK_TIME') ?></h2>
        <span class="inline-flex items-center gap-[6px] text-bk-ok" style="font-size:15px;line-height:16px">
            <span class="h-2 w-2 rounded-full bg-bk-ok"></span>
            <?= GetMessage('BELVEB_BOOKING_UPDATED_AT') ?> {{ updatedAt || clock.time }}
        </span>
    </div>
    <div v-if="!plain" class="mt-4 flex items-center gap-2">
        <button type="button" class="shrink-0 rounded-lg border border-bk-line p-2" :class="canPrev ? '' : 'opacity-40'" :style="{cursor: canPrev ? 'pointer' : 'not-allowed'}" :disabled="!canPrev" @click="shift(-1)">
            <img :src="assets.chevronSm" width="16" height="16" alt="" style="transform:rotate(90deg)">
        </button>
        <div ref="dayStrip" class="flex min-w-0 flex-1 overflow-x-auto" style="gap:10px">
            <button
                v-for="day in days"
                :key="day.date"
                type="button"
                class="w-[100px] shrink-0 rounded-xl border text-center"
                style="cursor:pointer"
                :class="[modal ? 'h-[80px]' : 'h-[65px]', day.selected ? 'bk-glow border-bk-accent bg-bk-accent text-white' : 'border-bk-line bg-white hover:border-bk-accent']"
                @click="$emit('day', day.date)"
            >
                <span class="block" style="font-size:15px;line-height:16px" :class="day.selected ? 'text-white' : 'text-bk-muted'">{{ day.weekday }}</span>
                <span class="block font-medium" style="font-size:18px;line-height:20px">{{ day.caption }}</span>
                <span v-if="day.full" class="block text-[11px] leading-[14px] font-semibold" :class="day.selected ? 'text-white' : 'text-bk-danger'"><?= GetMessage('BELVEB_BOOKING_NO_SPOTS') ?></span>
            </button>
        </div>
        <button type="button" class="shrink-0 rounded-lg border border-bk-line p-2" :class="canNext ? '' : 'opacity-40'" :style="{cursor: canNext ? 'pointer' : 'not-allowed'}" :disabled="!canNext" @click="shift(1)">
            <img :src="assets.chevronSm" width="16" height="16" alt="" style="transform:rotate(-90deg)">
        </button>
    </div>
    <div class="max-w-full overflow-x-auto rounded-xl border border-bk-line" :class="plain ? 'mt-2' : 'mt-5'" style="cursor:pointer" @mouseup="stopDrag" @mouseleave="stopDrag">
        <div :style="{width: trackWidth}">
            <div class="flex items-start border-b border-bk-line bg-bk-panel" style="height:30px">
                <span v-for="column in columns" :key="'h-' + column.from" class="shrink-0 overflow-hidden whitespace-nowrap font-medium text-bk-muted" style="flex:0 0 56px;height:30px;border-left:1px solid #e2e5f0;padding:6px 0 0 4px;font-size:15px;line-height:16px">{{ hourLabel(column) }}</span>
            </div>
            <div class="relative flex h-[98px]">
                <button
                    v-for="column in columns"
                    :key="column.from"
                    type="button"
                    class="shrink-0"
                    :style="columnStyle(column)"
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
                    <span class="truncate text-[12px] leading-4 font-semibold">{{ cardTitle(card) }}</span>
                    <span v-if="card.state !== 'selected'" class="truncate text-[12px] leading-4 opacity-75">{{ card.from }}–{{ card.to }}</span>
                    <span class="truncate text-[12px] leading-4 opacity-75">{{ cardNote(card) }}</span>
                </div>
                <div v-if="selectionBlock" class="pointer-events-none absolute top-2 z-[2] flex h-[80px] items-center overflow-hidden rounded-lg px-[10px]" :class="selectionBlock.class" :style="selectionBlock.style">
                    <div class="flex min-w-0 flex-col gap-0.5 tabular-nums">
                        <b class="flex items-center gap-1 text-[13px] font-semibold" :class="selectionBlock.chip ? 'max-w-full self-start rounded-[6px] bg-white px-[6px] py-px' : ''">
                            <svg v-if="selectionBlock.chip" class="shrink-0" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2.5 20h19L12 3z"></path><path d="M12 10v4M12 17.5v.01"></path></svg>
                            <span class="truncate">{{ selectionBlock.label }}</span>
                        </b>
                        <span class="truncate text-[12px] opacity-90">{{ selectionBlock.sub }}</span>
                    </div>
                </div>
                <span v-for="strip in overlapStrips" :key="'o-' + strip.from + '-' + strip.to" class="bk-overlap pointer-events-none absolute top-0 z-[3] h-full" :style="cardStyle(strip)"></span>
                <span v-if="nowLeft" class="pointer-events-none absolute top-0 z-[5] h-full w-0.5 bg-bk-danger" :style="{left: nowLeft}">
                    <span class="absolute -top-1 left-[-4px] h-[10px] w-[10px] rounded-full bg-bk-danger"></span>
                </span>
            </div>
        </div>
    </div>
    <div v-if="!plain" class="mt-3 flex flex-wrap items-center gap-x-[18px] gap-y-2 text-bk-muted">
        <span class="inline-flex items-center gap-[7px]" style="font-size:16px;line-height:16px"><i class="h-4 w-4 flex-none rounded-[5px] border border-bk-line bg-white"></i><?= GetMessage('BELVEB_BOOKING_FREE') ?></span>
        <span class="inline-flex items-center gap-[7px]" style="font-size:16px;line-height:16px"><i class="h-4 w-4 flex-none rounded-[5px] border-l-[3px] border-bk-busy-edge bg-bk-busy"></i><?= GetMessage('BELVEB_BOOKING_BUSY') ?></span>
        <span class="inline-flex items-center gap-[7px]" style="font-size:16px;line-height:16px"><i class="h-4 w-4 flex-none rounded-[5px] border border-bk-line bg-bk-panel" style="background:repeating-linear-gradient(135deg,transparent 0 4px,#e2e5f0 4px 5px)"></i><?= GetMessage('BELVEB_BOOKING_STATUS_UNAVAILABLE') ?></span>
        <span class="inline-flex items-center gap-[7px]" style="font-size:16px;line-height:16px"><i class="h-4 w-4 flex-none rounded-[5px] border-l-[3px] border-bk-mine-edge bg-bk-mine"></i><?= GetMessage('BELVEB_BOOKING_MINE') ?></span>
        <span class="inline-flex items-center gap-[7px]" style="font-size:16px;line-height:16px"><i class="h-4 w-4 flex-none rounded-[5px] bg-bk-accent"></i><?= GetMessage('BELVEB_BOOKING_SELECTED') ?></span>
        <span v-if="modal" class="inline-flex items-center gap-[7px]" style="font-size:16px;line-height:16px"><i class="bk-overlap-sw h-4 w-4 flex-none rounded-[5px]"></i><?= GetMessage('BELVEB_BOOKING_INTERSECTION') ?></span>
        <span class="inline-flex items-center gap-[7px]" style="font-size:16px;line-height:16px"><i class="h-4 w-[3px] flex-none rounded-[2px] bg-bk-danger"></i><?= GetMessage('BELVEB_BOOKING_NOW') ?></span>
        <span class="ml-auto" style="font-size:15px;line-height:16px"><?= GetMessage('BELVEB_BOOKING_DRAG_HINT') ?></span>
    </div>
    <div v-if="durationBar" class="mt-4 flex w-full flex-wrap items-end gap-4 rounded-xl bg-bk-panel p-[14px]">
        <label class="flex flex-col gap-1 text-bk-muted" :style="{width: modal ? '110px' : '85px', fontSize: '15px', lineHeight: '16px'}">
            <?= GetMessage('BELVEB_BOOKING_START') ?>
            <select v-if="modal" class="bk-ctl h-10 w-full cursor-pointer rounded-[8px] border px-2 text-[18px] tabular-nums" :class="fieldClass" :aria-invalid="fieldInvalid" :value="timeFrom" @change="$emit('from', $event.target.value)">
                <option v-for="time in startTimes" :key="'from-' + time" :value="time">{{ time }}</option>
            </select>
            <span v-else class="flex h-10 items-center rounded-[8px] border border-bk-line bg-white px-2 text-[18px] leading-5 text-bk-fg tabular-nums">{{ timeFrom }}</span>
        </label>
        <label class="flex flex-col gap-1 text-bk-muted" :style="{width: modal ? '110px' : '85px', fontSize: '15px', lineHeight: '16px'}">
            <?= GetMessage('BELVEB_BOOKING_END') ?>
            <select v-if="modal" class="bk-ctl h-10 w-full cursor-pointer rounded-[8px] border px-2 text-[18px] tabular-nums" :class="fieldClass" :aria-invalid="fieldInvalid" :value="timeTo" @change="$emit('to', $event.target.value)">
                <option v-for="time in endTimes" :key="'to-' + time" :value="time">{{ time }}</option>
            </select>
            <span v-else class="flex h-10 items-center rounded-[8px] border border-bk-line bg-white px-2 text-[18px] leading-5 text-bk-fg tabular-nums">{{ timeTo }}</span>
        </label>
        <div class="flex flex-col gap-1">
            <span class="text-bk-muted" style="font-size:15px;line-height:16px"><?= GetMessage('BELVEB_BOOKING_DURATION') ?></span>
            <div class="flex flex-wrap gap-1">
                <button
                    v-for="duration in durations"
                    :key="duration"
                    type="button"
                    class="h-10 border px-3 font-medium"
                    style="font-size:18px;line-height:20px;border-radius:8px"
                    :class="duration === activeDuration ? 'border-bk-accent bg-bk-accent text-white' : 'border-bk-line bg-white text-bk-fg hover:border-bk-accent'"
                    @click="$emit('duration', duration)"
                >{{ durationLabel(duration) }}</button>
                <span v-if="endOfDayVisible" class="relative inline-flex">
                    <button
                        type="button"
                        data-testid="booking-until-day-end"
                        class="h-10 border px-3 font-medium"
                        style="font-size:18px;line-height:20px;border-radius:8px"
                        :class="endOfDayState.enabled ? 'border-bk-line bg-white text-bk-fg hover:border-bk-accent' : 'border-bk-line bg-bk-panel text-bk-muted opacity-60'"
                        :disabled="!endOfDayState.enabled"
                        :title="endOfDayState.enabled ? '' : endOfDayTooltip"
                        :aria-label="endOfDayLabel"
                        @click="pickEndOfDay"
                    >{{ endOfDayLabel }}</button>
                    <span v-if="!endOfDayState.enabled && endOfDayTooltip" class="bk-tip pointer-events-none absolute bottom-[calc(100%+8px)] left-0 z-[5] max-w-[280px] rounded-[8px] bg-bk-fg px-[10px] py-[6px] text-[13px] leading-4 whitespace-normal text-white" role="tooltip">{{ endOfDayTooltip }}</span>
                </span>
            </div>
        </div>
        <button v-if="showSubmit" type="button" class="btn btn-primary ml-auto shrink-0 px-6 py-2.5 font-medium disabled:opacity-40" style="height:40px;font-size:15px;line-height:20px;border-radius:8px" :disabled="disabled" @click="$emit('submit')">{{ bookLabel() }}</button>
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
        endOfDayTimeline: {type: Object, default: null},
        disabled: {type: Boolean, default: false},
        showSubmit: {type: Boolean, default: true},
        plain: {type: Boolean, default: false},
        showDurationBar: {type: Boolean, default: false},
        variant: {type: String, default: 'default'}, // default | modal
        // modal only: {from, to, kind: free|busy|mine|past|full, overlaps: [{from, to}]}
        selection: {type: Object, default: null},
        // modal only: dates (d.m.Y) as keys with no free slot left, shown as "нет мест" on the chips
        fullDays: {type: Object, default: function () { return {}; }},
    },
    data: function () {
        return {dragFrom: '', windowOffset: 0, stripWidth: 0};
    },
    computed: {
        modal: function () {
            return this.variant === 'modal';
        },
        selectionBlock: function () {
            if (!this.modal || !this.selection) {
                return null;
            }
            var start = Math.max(this.minutes(this.selection.from), this.minutes(this.grid.workFrom));
            var end = Math.min(this.minutes(this.selection.to), this.minutes(this.grid.workTo));
            if (end <= start) {
                return null;
            }
            var box = {from: this.hhmm(start), to: this.hhmm(end)};
            var style = this.cardStyle(box);
            var kind = this.selection.kind;
            var range = box.from + '–' + box.to;
            if (kind === 'free') {
                return {
                    class: 'bk-glow bg-bk-accent text-white',
                    style: style,
                    chip: false,
                    label: range,
                    sub: BX.message('BELVEB_BOOKING_MINUTES').replace('#COUNT#', end - start),
                };
            }
            if (kind === 'mine') {
                return {class: 'bk-hatch-mine border-2 border-dashed border-bk-warn-edge text-bk-warn-ink', style: style, chip: true, label: BX.message('BELVEB_BOOKING_MINE'), sub: range};
            }
            return {
                class: 'bk-hatch-bad border-2 border-dashed border-bk-danger text-bk-danger-ink',
                style: style,
                chip: true,
                label: BX.message(kind === 'past' ? 'BELVEB_BOOKING_STATUS_UNAVAILABLE' : 'BELVEB_BOOKING_BUSY'),
                sub: range,
            };
        },
        startTimes: function () {
            return bookingClocks(this.columnStep, this.grid.workFrom, this.grid.workTo, this.timeFrom);
        },
        endTimes: function () {
            var step = this.columnStep;
            return bookingClocks(step, bookingHhmm(this.minutes(this.grid.workFrom) + step), this.grid.workTo, this.timeTo);
        },
        fieldInvalid: function () {
            return !!this.selection && this.selection.kind !== 'free';
        },
        fieldClass: function () {
            if (!this.fieldInvalid) {
                return 'border-bk-line bg-white text-bk-fg';
            }
            return this.selection.kind === 'mine'
                ? 'border-bk-warn-edge bg-bk-warn-soft text-bk-warn-ink'
                : 'bk-ring-bad border-bk-danger bg-bk-danger-soft text-bk-danger-ink';
        },
        overlapStrips: function () {
            return this.modal && this.selection ? (this.selection.overlaps || []) : [];
        },
        activeDuration: function () {
            return this.minutes(this.timeTo) - this.minutes(this.timeFrom);
        },
        durationBar: function () {
            return !this.plain || this.showDurationBar;
        },
        endOfDayVisible: function () {
            return !!this.endOfDayTimeline;
        },
        endOfDayState: function () {
            return BX.Booking.endOfDayState(this.endOfDayTimeline, this.timeFrom);
        },
        endOfDayLabel: function () {
            return BX.message('BELVEB_BOOKING_UNTIL_DAY_END');
        },
        endOfDayTooltip: function () {
            return BX.Booking.endOfDayTooltip(this.endOfDayState);
        },
        endOfDayActive: function () {
            var state = this.endOfDayState;
            if (!state.enabled) {
                return false;
            }
            return this.timeFrom === state.from && this.timeTo === state.to;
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
            for (index = 0; index < this.visibleCount; index++) {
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
                    selected: date.text() === this.selected,
                    full: this.modal && !!this.fullDays[date.text()],
                });
            }
            return days;
        },
        // First visible date and how many chips fit; the parent loads that window to mark full days.
        windowKey: function () {
            return this.days.length ? this.days[0].date + '|' + this.days.length : '';
        },
        canPrev: function () {
            return this.windowOffset > 0;
        },
        visibleCount: function () {
            var count = Math.floor((this.stripWidth + 10) / 110);
            return count > 0 ? count : 1;
        },
        canNext: function () {
            return this.windowOffset + this.visibleCount <= this.horizonDays;
        },
        columnStep: function () {
            // shortcut: room timeline stays on 30-minute columns, use the grid step there when that page should match its selects
            return this.plain ? (Number(this.grid.stepMinutes) || 30) : 30;
        },
        columns: function () {
            var step = this.columnStep;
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
            var drawn = !!this.selectionBlock;
            this.slots.forEach(function (slot) {
                var marked = slot.state === 'busy' || slot.state === 'mine' || slot.state === 'past' || (slot.state === 'selected' && !drawn);
                var join = current
                    && marked
                    && slot.state === current.state
                    && slot.title === current.title
                    && slot.organizer === current.organizer
                    && slot.own === current.own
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
                    own: !!slot.own,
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
        windowKey: {
            immediate: true,
            handler: function (key) {
                if (this.modal && key) {
                    this.$emit('window', key.split('|')[0], Number(key.split('|')[1]));
                }
            },
        },
    },
    mounted: function () {
        var self = this;
        this.onResize = function () {
            self.measure();
        };
        this.measure();
        window.addEventListener('resize', this.onResize);
    },
    beforeUnmount: function () {
        window.removeEventListener('resize', this.onResize);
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
        measure: function () {
            var strip = this.$refs.dayStrip;
            this.stripWidth = strip ? strip.clientWidth : 0;
            this.reveal();
        },
        reveal: function () {
            var Domain = BX.Booking.Domain;
            var today = new Domain.CalendarDate(this.clock.date);
            var picked = new Domain.CalendarDate(this.selected);
            var count = this.visibleCount;
            var diff = Math.round((picked.stamp - today.stamp) / 86400000);
            if (diff < this.windowOffset || diff >= this.windowOffset + count) {
                this.windowOffset = Math.max(0, Math.floor(diff / count) * count);
            }
        },
        shift: function (step) {
            var next = this.windowOffset + step * this.visibleCount;
            if (next < 0 || next > this.horizonDays) {
                return;
            }
            this.windowOffset = next;
        },
        hourLabel: function (slot) {
            return slot.from.slice(3) === '00' ? slot.from : '';
        },
        columnStyle: function (slot) {
            var hour = slot.from.slice(3) === '00';
            var past = this.mark && slot.from < this.mark;
            return {
                flex: '0 0 56px',
                borderLeft: hour ? '1px solid #e2e5f0' : '1px solid #eef0f7',
                background: past ? 'repeating-linear-gradient(135deg,transparent 0 8px,#e2e5f0 8px 9px)' : '#fff',
                cursor: 'pointer',
            };
        },
        cardClass: function (card) {
            if (card.state === 'selected') {
                return 'bk-glow border-bk-accent bg-bk-accent text-white';
            }
            if (card.state === 'mine') {
                return 'border-bk-mine-edge bg-bk-mine text-bk-mine-ink';
            }
            if (card.state === 'past') {
                return 'border-bk-line bg-bk-panel text-bk-muted';
            }
            return 'border-bk-busy-edge bg-bk-busy text-bk-busy-ink';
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
            if (card.state === 'past') {
                return BX.message('BELVEB_BOOKING_STATUS_UNAVAILABLE');
            }
            return card.title;
        },
        cardNote: function (card) {
            if (card.state === 'selected') {
                var count = this.minutes(card.to) - this.minutes(card.from);
                return BX.message('BELVEB_BOOKING_MINUTES').replace('#COUNT#', count);
            }
            if (card.state === 'past') {
                return '';
            }
            if (card.own || card.state === 'mine') {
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
        pickEndOfDay: function () {
            var state = this.endOfDayState;
            if (!state.enabled) {
                return;
            }
            this.$emit('end-of-day', state.from, state.to);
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
<section class="mt-5 rounded-[16px] bg-white p-5 shadow">
    <h2 class="font-bold text-foreground" style="font-size:25px;line-height:28px">{{ dayTitle }}</h2>
    <table class="mt-3 w-full text-left">
        <thead>
            <tr style="border-bottom:1px solid #f1f5f9">
                <th class="py-2 text-left" style="font-size:15px;line-height:16px;font-weight:700;color:#94a3b8;text-transform:none"><?= GetMessage('BELVEB_BOOKING_TIME') ?></th>
                <th class="py-2 text-left" style="font-size:15px;line-height:16px;font-weight:700;color:#94a3b8;text-transform:none"><?= GetMessage('BELVEB_BOOKING_SUBJECT_COLUMN') ?></th>
                <th class="py-2 text-left" style="font-size:15px;line-height:16px;font-weight:700;color:#94a3b8;text-transform:none"><?= GetMessage('BELVEB_BOOKING_ORGANIZER') ?></th>
                <th class="py-2"></th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="row in rows" :key="row.id" style="border-bottom:1px solid #f8fafc">
                <td style="padding-top:10px;padding-bottom:10px;font-size:14px;line-height:20px;color:#1e293b">{{ row.timeLabel }}</td>
                <td style="padding-top:10px;padding-bottom:10px;font-size:14px;line-height:20px;color:#1e293b">{{ row.title }}</td>
                <td :style="{paddingTop:'10px',paddingBottom:'10px',fontSize:'14px',lineHeight:'20px',color: row.own ? '#059669' : '#1e293b'}">{{ row.own ? '<?= GetMessage('BELVEB_BOOKING_YOU') ?>' : row.organizer.name }}</td>
                <td class="text-right" style="padding-top:10px;padding-bottom:10px">
                    <button v-if="row.canCancel" type="button" class="inline-flex items-center gap-1" style="font-size:12px;line-height:16px;color:#f43f5e;background:none;border:0;padding:0;cursor:pointer" @click="$emit('cancel', row.id)">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6"/><path d="M14 11v6"/>
                        </svg>
                        <?= GetMessage('BELVEB_BOOKING_CANCEL') ?>
                    </button>
                </td>
            </tr>
            <tr v-if="rows.length === 0">
                <td colspan="4" class="text-muted" style="padding-top:10px;padding-bottom:10px;font-size:14px;line-height:20px"><?= GetMessage('BELVEB_BOOKING_DAY_EMPTY') ?></td>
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
            var parts = String(this.dateLabel || '').split('.');
            var months = String(BX.message('BELVEB_BOOKING_MONTHS_GENITIVE') || '').split(',');
            var month = months[Number(parts[1]) - 1] || '';
            var caption = month ? String(Number(parts[0])) + ' ' + month : this.dateLabel;
            return BX.message('BELVEB_BOOKING_DAY_TITLE').replace('#DATE#', caption);
        },
    },
    template: '#booking-day-table',
});
</script>
