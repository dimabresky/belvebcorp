<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-participants">
<div>
    <div class="flex items-center justify-between">
        <span class="text-[16px] font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS') ?></span>
        <span class="text-[14px] font-medium" :class="fits ? 'text-muted' : 'text-[#e25b5b]'">{{ ratio }}</span>
    </div>
    <ul class="mt-2 flex flex-col gap-2">
        <li v-for="person in selected" :key="person.id" class="flex items-center justify-between rounded-[12px] bg-canvas px-3 py-2 text-[16px]">
            <span>{{ person.name }}</span>
            <button type="button" class="text-muted" @click="$emit('remove', person.id)">×</button>
        </li>
    </ul>
    <button type="button" class="mt-2 text-[16px] font-medium text-primary" @click="open = !open"><?= GetMessage('BELVEB_BOOKING_ADD') ?></button>
    <ul v-if="open" class="mt-2 rounded-[12px] border border-border p-2">
        <li v-for="person in people" :key="person.id">
            <button type="button" class="w-full px-2 py-1 text-left text-[16px]" :disabled="picked(person.id)" @click="$emit('add', person.id); open = false">{{ person.name }}</button>
        </li>
    </ul>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-participants', {
    props: {
        people: {type: Array, required: true},
        selected: {type: Array, required: true},
        ratio: {type: String, required: true},
        fits: {type: Boolean, default: true},
    },
    data: function () {
        return {open: false};
    },
    methods: {
        picked: function (id) {
            return this.selected.some(function (person) {
                return person.id === id;
            });
        },
    },
    template: '#booking-participants',
});
</script>
<template id="booking-repeat">
<label class="flex flex-col gap-2 text-[16px] font-medium text-muted">
    <?= GetMessage('BELVEB_BOOKING_REPEAT') ?>
    <select class="h-12 rounded-[15px] border border-border bg-white px-3 text-[16px] text-foreground" :value="rule" @change="$emit('change', $event.target.value)">
        <option value="none"><?= GetMessage('BELVEB_BOOKING_REPEAT_NONE') ?></option>
        <option value="daily"><?= GetMessage('BELVEB_BOOKING_REPEAT_DAILY') ?></option>
        <option value="weekly"><?= GetMessage('BELVEB_BOOKING_REPEAT_WEEKLY') ?></option>
        <option value="monthly"><?= GetMessage('BELVEB_BOOKING_REPEAT_MONTHLY') ?></option>
    </select>
</label>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-repeat', {
    props: {
        rule: {type: String, required: true},
    },
    template: '#booking-repeat',
});
</script>
<template id="booking-conflict-card">
<div class="rounded-[15px] border p-4" :class="[tone === 'mine' ? 'border-[#e0a030] bg-[#fff8ea]' : 'border-[#e25b5b] bg-[#fff1f1]', flash ? (tone === 'mine' ? 'ring-2 ring-[#e0a030]' : 'ring-2 ring-[#e25b5b]') : '']" role="alert">
    <p class="text-[16px] font-bold text-foreground">{{ title }}</p>
    <p v-if="lineText" class="mt-1 text-[14px] text-muted">{{ lineText }}</p>
    <p v-else-if="hits.length === 1" class="mt-1 text-[14px] text-muted">{{ line(hits[0], false) }}</p>
    <ul v-else-if="hits.length > 1" class="mt-1 flex flex-col gap-1 text-[14px] text-muted">
        <li v-for="hit in hits" :key="hit.from + '-' + hit.title">{{ line(hit, true) }}</li>
    </ul>
    <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-2">
        <button v-if="nearest" type="button" class="text-[15px] font-medium text-primary" @click="$emit('nearest', nearest.from, nearest.to)">{{ nearestLabel }}</button>
        <button v-if="nextDay" type="button" class="text-[15px] font-medium text-primary" @click="$emit('next-day')">{{ nextDayLabel }}</button>
        <button v-if="rooms" type="button" class="text-[15px] font-medium text-primary" @click="$emit('rooms')"><?= GetMessage('BELVEB_BOOKING_OTHER_ROOM') ?></button>
    </div>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-conflict-card', {
    props: {
        hits: {type: Array, required: true},
        nearest: {type: Object, default: null},
        tone: {type: String, default: 'busy'}, // busy | mine
        flash: {type: Boolean, default: false},
        titleText: {type: String, default: ''},
        lineText: {type: String, default: ''},
        rooms: {type: Boolean, default: true}, // offer the "other room" action
        nextDay: {type: Object, default: null}, // {label, from, to, minutes, shorter}
    },
    computed: {
        title: function () {
            if (this.titleText) {
                return this.titleText;
            }
            if (this.hits.length === 0) {
                return BX.message('BELVEB_BOOKING_TIME_BUSY'); // range outside the room's working hours
            }
            if (this.hits.length > 1) {
                return BX.message('BELVEB_BOOKING_CONFLICT_TITLE_MANY').replace('#COUNT#', this.hits.length);
            }
            return BX.message(this.tone === 'mine' ? 'BELVEB_BOOKING_MINE_TITLE' : 'BELVEB_BOOKING_CONFLICT_TITLE').replace('#TITLE#', this.hits[0].title);
        },
        nearestLabel: function () {
            var near = this.nearest;
            var text = BX.message(near.shorter ? 'BELVEB_BOOKING_NEAREST_WINDOW' : 'BELVEB_BOOKING_NEAREST_SLOT')
                .replace('#FROM#', near.from)
                .replace('#TO#', near.to);
            if (!near.shorter) {
                return text;
            }
            return text.replace('#DURATION#', this.durationText(near.minutes));
        },
        nextDayLabel: function () {
            var next = this.nextDay;
            return BX.message(next.shorter ? 'BELVEB_BOOKING_NEXT_DAY_WINDOW' : 'BELVEB_BOOKING_NEXT_DAY')
                .replace('#DAY#', next.label)
                .replace('#FROM#', next.from)
                .replace('#TO#', next.to)
                .replace('#DURATION#', this.durationText(next.minutes));
        },
    },
    methods: {
        durationText: function (minutes) {
            return minutes % 60 === 0
                ? BX.message('BELVEB_BOOKING_HOURS_SHORT').replace('#COUNT#', minutes / 60)
                : BX.message('BELVEB_BOOKING_MINUTES').replace('#COUNT#', minutes);
        },
        line: function (hit, many) {
            if (this.tone === 'mine' && !many) {
                return BX.message('BELVEB_BOOKING_MINE_LINE').replace('#FROM#', hit.from).replace('#TO#', hit.to);
            }
            return BX.message(many ? 'BELVEB_BOOKING_CONFLICT_LINE_MANY' : 'BELVEB_BOOKING_CONFLICT_LINE')
                .replace('#TITLE#', hit.title)
                .replace('#FROM#', hit.from)
                .replace('#TO#', hit.to)
                .replace('#ORGANIZER#', hit.own ? BX.message('BELVEB_BOOKING_YOU') : hit.organizer)
                .replace('#MINUTES#', hit.overlapMinutes)
                .replace('#OVERLAP_FROM#', hit.overlapFrom)
                .replace('#OVERLAP_TO#', hit.overlapTo);
        },
    },
    template: '#booking-conflict-card',
});
</script>
<template id="booking-free-rooms">
<div class="rounded-[15px] border border-border p-3">
    <p v-if="failed" class="text-[14px] text-[#e25b5b]" role="alert">{{ failMessage }}</p>
    <p v-else-if="rooms === null" class="text-[14px] text-muted">…</p>
    <p v-else-if="rooms.length === 0" class="text-[14px] text-muted"><?= GetMessage('BELVEB_BOOKING_FREE_ROOMS_EMPTY') ?></p>
    <ul v-else class="flex flex-col gap-1">
        <li v-for="room in rooms" :key="room.code">
            <button type="button" class="flex w-full items-center justify-between gap-3 rounded-[10px] px-3 py-2 text-left text-[15px] hover:bg-canvas" @click="$emit('pick', room.code)">
                <span><span class="font-medium text-foreground">{{ room.title }}</span> <span class="text-muted">· {{ room.capacityLabel }} · {{ room.floorLabel }}</span></span>
                <span class="shrink-0 text-[14px] font-medium text-success">{{ freeLabel }}</span>
            </button>
        </li>
    </ul>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-free-rooms', {
    props: {
        date: {type: String, required: true},
        timeFrom: {type: String, required: true},
        timeTo: {type: String, required: true},
        participants: {type: Number, default: 1},
    },
    data: function () {
        return {rooms: null, failed: false};
    },
    computed: {
        failMessage: function () {
            return BX.message('BELVEB_BOOKING_ACTION_FAILED');
        },
        freeLabel: function () {
            return BX.message('BELVEB_BOOKING_FREE_RANGE').replace('#FROM#', this.timeFrom).replace('#TO#', this.timeTo);
        },
    },
    watch: {
        date: 'load',
        timeFrom: 'load',
        timeTo: 'load',
        participants: 'load',
    },
    mounted: function () {
        this.load();
    },
    methods: {
        load: function () {
            var self = this;
            var key = [this.date, this.timeFrom, this.timeTo, this.participants].join('|');
            this.key = key;
            this.rooms = null;
            this.failed = false;
            BX.Booking.action('freeRooms', {
                date: this.date,
                timeFrom: this.timeFrom,
                timeTo: this.timeTo,
                participants: Math.max(1, this.participants),
            }).then(function (response) {
                if (self.key !== key) {
                    return;
                }
                if (response && response.status === 'success' && response.data) {
                    self.rooms = response.data.rooms;
                    return;
                }
                self.failed = true;
            }, function () {
                if (self.key === key) {
                    self.failed = true;
                }
            });
        },
    },
    template: '#booking-free-rooms',
});
</script>
<template id="booking-modal">
<div class="fixed inset-0 z-40 flex items-start justify-center overflow-y-auto bg-black/40 px-4 py-10" @click.self="$emit('close')">
    <div class="card w-full max-w-[900px] border-border p-6" role="dialog" aria-modal="true">
        <div class="flex items-start gap-4">
            <img class="h-[92px] w-[128px] rounded-[12px] object-cover" :src="draft.room.image" alt="">
            <div class="flex flex-1 flex-col gap-1">
                <p class="text-[16px] text-muted">{{ draft.room.label }}</p>
                <h3 class="text-[24px] font-bold text-foreground">{{ draft.room.title }}</h3>
                <booking-status-badge class="self-start" :status="badge"></booking-status-badge>
            </div>
            <button type="button" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-tint text-[20px] leading-none text-muted" @click="$emit('close')" aria-label="<?= GetMessage('BELVEB_BOOKING_CLOSE') ?>">×</button>
        </div>
        <h2 class="mt-6 text-[30px] font-bold text-foreground">{{ title }}</h2>
        <div class="mt-4 flex flex-col gap-4">
            <booking-info-banner v-if="notice" :text="notice" :strong="cardShown ? busyWarn : ''" :tone="cardShown ? 'warn' : 'info'"></booking-info-banner>
            <label v-if="mode === 'rebook'" class="flex flex-col gap-2 text-[16px] font-medium text-muted">
                <?= GetMessage('BELVEB_BOOKING_ROOM') ?>
                <select class="h-12 rounded-[15px] border border-border px-3 text-[16px] text-foreground" :value="draft.room.code" @change="$emit('room', $event.target.value)">
                    <option v-for="room in rooms" :key="room.code" :value="room.code">{{ room.title }}</option>
                </select>
            </label>
            <label class="flex flex-col gap-2 text-[16px] font-medium text-muted">
                <?= GetMessage('BELVEB_BOOKING_SUBJECT') ?>
                <input class="h-12 rounded-[15px] border border-border px-3 text-[16px] text-foreground" maxlength="255" :value="draft.title" @input="$emit('title', $event.target.value)">
            </label>
            <booking-time-picker
                :clock="clock"
                :selected="draft.date"
                :horizon-days="horizonDays"
                :assets="assets"
                :slots="slots"
                :grid="grid"
                :updated-at="clock.time"
                :time-from="draft.timeFrom"
                :time-to="draft.timeTo"
                :durations="durations"
                :show-submit="false"
                :variant="mode === 'rebook' ? 'modal' : 'default'"
                :selection="selection"
                :full-days="fullDays"
                @window="(from, count) => $emit('window', from, count)"
                @day="(date) => $emit('date', date)"
                @select="(from, to) => $emit('span', from, to)"
                @duration="(minutes) => $emit('duration', minutes)"
                @from="(time) => $emit('from', time)"
                @to="(time) => $emit('to', time)"
            ></booking-time-picker>
            <div v-if="cardShown" ref="conflict">
                <booking-conflict-card :hits="draft.analysis.hits" :nearest="draft.analysis.nearest" :tone="draft.analysis.kind === 'mine' ? 'mine' : 'busy'" :title-text="past ? pastTitle : (full ? fullTitle : '')" :line-text="past ? pastLine : (full ? fullLine : '')" :rooms="!past" :next-day="full ? nextDay : null" :flash="flash" @nearest="(from, to) => $emit('span', from, to)" @rooms="roomsOpen = !roomsOpen" @next-day="$emit('next-day')"></booking-conflict-card>
                <booking-free-rooms v-if="roomsOpen" class="mt-2" :date="draft.date" :time-from="draft.timeFrom" :time-to="draft.timeTo" :participants="draft.participantsCount" @pick="pickRoom"></booking-free-rooms>
            </div>
            <p v-else-if="mode === 'rebook' && draft.conflict" class="text-[14px] text-[#e25b5b]" role="alert">{{ draft.conflict.message }}</p>
            <p v-else-if="mode === 'rebook' && draft.analysis && draft.analysis.kind === 'free'" class="text-[14px] font-medium text-success">{{ freeLabel }}</p>
            <booking-participants :people="people" :selected="draft.participants" :ratio="draft.ratio" :fits="draft.fits" @add="(id) => $emit('add', id)" @remove="(id) => $emit('remove', id)"></booking-participants>
            <booking-repeat v-if="mode !== 'edit'" :rule="draft.repeat.rule" @change="(rule) => $emit('repeat', rule)"></booking-repeat>
            <label class="flex flex-col gap-2 text-[16px] font-medium text-muted">
                <?= GetMessage('BELVEB_BOOKING_DESCRIPTION') ?>
                <textarea class="min-h-[96px] rounded-[15px] border border-border px-3 py-2 text-[16px] text-foreground" maxlength="2000" :value="draft.description" @input="$emit('description', $event.target.value)"></textarea>
            </label>
        </div>
        <div class="mt-6 flex items-center justify-between gap-4">
            <p class="text-[16px] text-foreground">{{ draft.room.title }}, {{ draft.date }}, {{ draft.timeLabel }}</p>
            <button type="button" class="btn btn-primary px-6" :class="draft.canSubmit ? '' : 'opacity-40'" :disabled="(!draft.canSubmit && !cardShown) || (mode === 'edit' && draft.unchanged)" :aria-disabled="!draft.canSubmit" :title="cardShown ? hint : ''" @click="onSubmit">{{ submitLabel }}</button>
        </div>
    </div>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-modal', {
    props: {
        mode: {type: String, required: true},
        draft: {type: Object, required: true},
        rooms: {type: Array, default: function () { return []; }},
        people: {type: Array, default: function () { return []; }},
        slots: {type: Array, default: function () { return []; }},
        grid: {type: Object, required: true},
        notice: {type: String, default: ''},
        clock: {type: Object, default: function () { return {date: '', time: ''}; }},
        assets: {type: Object, default: function () { return {}; }},
        durations: {type: Array, default: function () { return []; }},
        horizonDays: {type: Number, default: 90},
        nextDay: {type: Object, default: null},
        fullDays: {type: Object, default: function () { return {}; }},
    },
    data: function () {
        return {flash: false, roomsOpen: false};
    },
    computed: {
        cardShown: function () {
            var analysis = this.draft.analysis;
            return this.mode === 'rebook' && !!analysis && (analysis.kind === 'busy' || analysis.kind === 'mine' || analysis.kind === 'past' || analysis.kind === 'full');
        },
        full: function () {
            return !!this.draft.analysis && this.draft.analysis.kind === 'full';
        },
        fullTitle: function () {
            return BX.message('BELVEB_BOOKING_FULL_TITLE');
        },
        fullLine: function () {
            var grid = this.draft.room.grid;
            return BX.message('BELVEB_BOOKING_FULL_LINE')
                .replace('#ROOM#', this.draft.room.title)
                .replace('#FROM#', grid.workFrom)
                .replace('#TO#', grid.workTo);
        },
        past: function () {
            return !!this.draft.analysis && this.draft.analysis.kind === 'past';
        },
        pastTitle: function () {
            return BX.message('BELVEB_BOOKING_PAST_TITLE');
        },
        pastLine: function () {
            return BX.message('BELVEB_BOOKING_PAST_LINE')
                .replace('#NOW#', this.draft.analysis.now || '')
                .replace('#EARLIEST#', this.draft.analysis.earliest || '');
        },
        busyWarn: function () {
            if (this.past) {
                return BX.message('BELVEB_BOOKING_PAST_WARN');
            }
            return BX.message(this.draft.analysis.kind === 'mine' ? 'BELVEB_BOOKING_MINE_WARN' : 'BELVEB_BOOKING_BUSY_WARN');
        },
        hint: function () {
            return BX.message('BELVEB_BOOKING_SUBMIT_HINT');
        },
        freeLabel: function () {
            return BX.message('BELVEB_BOOKING_TIME_FREE').replace('#TIME#', this.draft.timeFrom + '–' + this.draft.timeTo);
        },
        selection: function () {
            var analysis = this.draft.analysis;
            if (this.mode !== 'rebook' || !analysis) {
                return null;
            }
            return {
                from: this.draft.timeFrom,
                to: this.draft.timeTo,
                kind: analysis.kind,
                overlaps: analysis.hits.map(function (hit) {
                    return {from: hit.overlapFrom, to: hit.overlapTo};
                }),
            };
        },
        badge: function () {
            if (this.mode === 'edit') {
                return 'editing';
            }
            if (this.mode === 'rebook') {
                return 'rebook';
            }
            return 'booked';
        },
        title: function () {
            if (this.mode === 'edit') {
                return BX.message('BELVEB_BOOKING_EDIT_TITLE');
            }
            return BX.message('BELVEB_BOOKING_REBOOK_TITLE');
        },
        submitLabel: function () {
            if (this.mode === 'edit') {
                return this.draft.unchanged ? BX.message('BELVEB_BOOKING_NO_CHANGES') : BX.message('BELVEB_BOOKING_SAVE');
            }
            return BX.message('BELVEB_BOOKING_BOOK_AT').replace('#TIME#', this.draft.timeLabel);
        },
    },
    methods: {
        pickRoom: function (code) {
            this.roomsOpen = false;
            this.$emit('room', code);
        },
        // The button is aria-disabled (not disabled) on a time clash: a click shows where the problem is.
        onSubmit: function () {
            if (this.draft.canSubmit) {
                this.$emit('submit');
                return;
            }
            if (!this.cardShown || !this.$refs.conflict) {
                return;
            }
            var self = this;
            this.$refs.conflict.scrollIntoView({behavior: 'smooth', block: 'center'});
            this.flash = true;
            setTimeout(function () {
                self.flash = false;
            }, 1200);
        },
    },
    template: '#booking-modal',
});
</script>
