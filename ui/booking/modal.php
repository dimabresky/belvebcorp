<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-participants">
<div class="relative">
    <div class="flex items-center justify-between">
        <span class="text-[16px] font-medium text-bk-muted"><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS') ?></span>
        <span class="text-[14px] font-medium" :class="fits ? 'text-bk-muted' : 'text-bk-danger'">{{ ratio }}</span>
    </div>
    <ul class="mt-2 flex flex-wrap gap-2">
        <li v-for="person in selected" :key="person.id" class="inline-flex h-[38px] items-center gap-2 rounded-[12px] border border-bk-line bg-white pr-[6px] pl-[14px] text-[16px] text-bk-fg">
            <span>{{ person.name }}</span>
            <button type="button" class="grid h-[26px] w-[26px] place-items-center rounded-[8px] text-bk-muted hover:bg-bk-panel hover:text-bk-fg" :aria-label="removeLabel" @click="$emit('remove', person)">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
        </li>
    </ul>
    <button type="button" class="mt-2 inline-flex h-9 cursor-pointer items-center rounded-[10px] border border-bk-line bg-white px-[14px] text-[15px] font-medium text-bk-fg hover:border-bk-accent" :aria-expanded="open" @click="open = !open"><?= GetMessage('BELVEB_BOOKING_ADD') ?></button>
    <booking-people-picker v-if="open" :selected="selected" @toggle="toggle" @close="open = false"></booking-people-picker>
</div>
</template>
<script data-skip-moving="true">
BX.Vue3.BitrixVue.mutableComponent('booking-participants', {
    props: {
        selected: {type: Array, required: true},
        ratio: {type: String, required: true},
        fits: {type: Boolean, default: true},
    },
    data: function () {
        return {open: false};
    },
    computed: {
        removeLabel: function () {
            return BX.message('BELVEB_BOOKING_PEOPLE_REMOVE');
        },
    },
    methods: {
        toggle: function (person) {
            var picked = this.selected.some(function (item) {
                return item.id === person.id;
            });
            this.$emit(picked ? 'remove' : 'add', person);
        },
    },
    template: '#booking-participants',
});
</script>
<template id="booking-repeat">
<label class="flex flex-col gap-2 text-[16px] font-medium text-bk-muted">
    <?= GetMessage('BELVEB_BOOKING_REPEAT') ?>
    <select class="bk-ctl h-12 rounded-[15px] border border-bk-line bg-white px-3 text-[16px] font-normal text-bk-fg" :value="rule" @change="$emit('change', $event.target.value)">
        <option value="none"><?= GetMessage('BELVEB_BOOKING_REPEAT_NONE') ?></option>
        <option value="daily"><?= GetMessage('BELVEB_BOOKING_REPEAT_DAILY') ?></option>
        <option value="weekly"><?= GetMessage('BELVEB_BOOKING_REPEAT_WEEKLY') ?></option>
        <option value="monthly"><?= GetMessage('BELVEB_BOOKING_REPEAT_MONTHLY') ?></option>
    </select>
</label>
</template>
<script data-skip-moving="true">
BX.Vue3.BitrixVue.mutableComponent('booking-repeat', {
    props: {
        rule: {type: String, required: true},
    },
    template: '#booking-repeat',
});
</script>
<template id="booking-conflict-card">
<div class="flex gap-3 rounded-[15px] border px-4 py-[14px] text-bk-fg" :class="[mine ? 'border-bk-warn-line bg-bk-warn-soft' : 'border-bk-danger-line bg-bk-danger-soft', flash ? (mine ? 'ring-2 ring-bk-warn-edge/40' : 'ring-2 ring-bk-danger/30') : '']" role="alert">
    <svg class="mt-[2px] shrink-0" :class="mine ? 'text-bk-warn-edge' : 'text-bk-danger'" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2.5 20h19L12 3z"></path><path d="M12 10v4M12 17.5v.01"></path></svg>
    <div class="min-w-0 flex-1">
        <p class="text-[16px] font-semibold" :class="mine ? 'text-bk-warn-ink' : 'text-bk-danger-ink'">{{ title }}</p>
        <p v-if="lineText" class="mt-[3px] text-[14px]">{{ lineText }}</p>
        <p v-else-if="hits.length === 1" class="mt-[3px] text-[14px]">{{ line(hits[0], false) }}</p>
        <ul v-else-if="hits.length > 1" class="mt-[6px] grid gap-[3px] text-[14px]">
            <li v-for="hit in hits" :key="hit.from + '-' + hit.title"><span :class="mine ? 'text-bk-warn-edge' : 'text-bk-danger'">•</span> {{ line(hit, true) }}</li>
        </ul>
        <div class="mt-3 flex flex-wrap gap-2">
            <button v-if="nearest" type="button" class="inline-flex h-9 cursor-pointer items-center rounded-[10px] border border-bk-accent bg-bk-accent px-[14px] text-left text-[14px] font-medium text-white hover:brightness-110" @click="$emit('nearest', nearest.from, nearest.to)">{{ nearestLabel }}</button>
            <button v-if="nextDay" type="button" class="inline-flex h-9 cursor-pointer items-center rounded-[10px] border border-bk-accent bg-bk-accent px-[14px] text-left text-[14px] font-medium text-white hover:brightness-110" @click="$emit('next-day')">{{ nextDayLabel }}</button>
            <button v-if="rooms" type="button" class="inline-flex h-9 cursor-pointer items-center rounded-[10px] border border-bk-line bg-white px-[14px] text-left text-[14px] font-medium text-bk-fg hover:border-bk-accent" @click="$emit('rooms')"><?= GetMessage('BELVEB_BOOKING_OTHER_ROOM') ?></button>
        </div>
    </div>
</div>
</template>
<script data-skip-moving="true">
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
        mine: function () {
            return this.tone === 'mine';
        },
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
<div class="grid gap-[6px]">
    <p v-if="failed" class="text-[14px] text-bk-danger" role="alert">{{ failMessage }}</p>
    <p v-else-if="rooms === null" class="text-[14px] text-bk-muted">…</p>
    <p v-else-if="rooms.length === 0" class="text-[14px] text-bk-muted"><?= GetMessage('BELVEB_BOOKING_FREE_ROOMS_EMPTY') ?></p>
    <template v-else>
    <button v-for="room in rooms" :key="room.code" type="button" class="flex min-h-[38px] w-full cursor-pointer flex-wrap items-center justify-between gap-2 rounded-[10px] border border-bk-line bg-white px-3 py-2 text-left text-[15px] text-bk-fg hover:border-bk-accent" @click="$emit('pick', room.code)">
        <span><span class="font-medium">{{ room.title }}</span> <span class="text-bk-muted">· {{ room.capacityLabel }} · {{ room.floorLabel }}</span></span>
        <small class="text-[13px] font-medium text-bk-ok">{{ freeLabel }}</small>
    </button>
    </template>
</div>
</template>
<script data-skip-moving="true">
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
<div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 px-4 py-4" @click.self="$emit('close')">
    <div class="card flex max-h-[calc(100vh-32px)] w-full max-w-[900px] flex-col overflow-hidden border-border p-0" role="dialog" aria-modal="true">
        <div class="min-h-0 flex-1 overflow-y-auto p-6">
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
            <label v-if="mode === 'rebook'" class="flex flex-col gap-2 text-[16px] font-medium text-bk-muted">
                <?= GetMessage('BELVEB_BOOKING_ROOM') ?>
                <select class="bk-ctl h-12 rounded-[15px] border border-bk-line bg-white px-3 text-[16px] font-normal text-bk-fg" :value="draft.room.code" @change="$emit('room', $event.target.value)">
                    <option v-for="room in rooms" :key="room.code" :value="room.code">{{ room.title }}</option>
                </select>
            </label>
            <label class="flex flex-col gap-2 text-[16px] font-medium text-bk-muted">
                <?= GetMessage('BELVEB_BOOKING_SUBJECT') ?>
                <input class="bk-ctl h-12 rounded-[15px] border border-bk-line px-3 text-[16px] font-normal text-bk-fg" maxlength="255" :value="draft.title" @input="$emit('title', $event.target.value)">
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
                <booking-free-rooms v-if="roomsOpen" class="mt-[10px]" :date="draft.date" :time-from="draft.timeFrom" :time-to="draft.timeTo" :participants="draft.participantsCount" @pick="pickRoom"></booking-free-rooms>
            </div>
            <p v-else-if="mode === 'rebook' && draft.conflict" class="text-[14px] text-bk-danger" role="alert">{{ draft.conflict.message }}</p>
            <p v-else-if="mode === 'rebook' && draft.analysis && draft.analysis.kind === 'free'" class="mx-0.5 flex items-center gap-1.5 text-[14px] font-medium text-bk-ok">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
                {{ freeLabel }}
            </p>
            <booking-participants :selected="draft.participants" :ratio="draft.ratio" :fits="draft.fits" @add="(person) => $emit('add', person)" @remove="(person) => $emit('remove', person)"></booking-participants>
            <booking-repeat v-if="mode !== 'edit'" :rule="draft.repeat.rule" @change="(rule) => $emit('repeat', rule)"></booking-repeat>
            <label class="flex flex-col gap-2 text-[16px] font-medium text-bk-muted">
                <?= GetMessage('BELVEB_BOOKING_DESCRIPTION') ?>
                <textarea class="bk-ctl min-h-[96px] rounded-[15px] border border-bk-line px-3 py-2 text-[16px] font-normal text-bk-fg" maxlength="2000" :value="draft.description" @input="$emit('description', $event.target.value)"></textarea>
            </label>
        </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-bk-line bg-white px-6 py-[14px]">
            <p class="min-w-0 text-[15px] text-bk-muted"><b class="font-semibold text-bk-fg">{{ draft.room.title }}</b> · {{ draft.date }} · {{ draft.timeLabel }}</p>
            <div class="bk-sub relative">
                <button type="button" class="btn btn-primary px-6" :class="draft.canSubmit ? '' : 'cursor-not-allowed border-bk-line! bg-bk-panel! text-bk-muted!'" :disabled="(!draft.canSubmit && !cardShown) || (mode === 'edit' && draft.unchanged)" :aria-disabled="!draft.canSubmit" @click="onSubmit">{{ submitLabel }}</button>
                <span v-if="!draft.canSubmit && cardShown" class="bk-tip absolute right-0 bottom-[calc(100%+8px)] rounded-[8px] bg-bk-fg px-[10px] py-[6px] text-[13px] whitespace-nowrap text-white" role="tooltip">{{ hint }}</span>
            </div>
        </div>
    </div>
</div>
</template>
<script data-skip-moving="true">
BX.Vue3.BitrixVue.mutableComponent('booking-modal', {
    props: {
        mode: {type: String, required: true},
        draft: {type: Object, required: true},
        rooms: {type: Array, default: function () { return []; }},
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
