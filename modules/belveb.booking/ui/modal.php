<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-booking-participants">
<div>
    <div class="flex items-center justify-between">
        <span class="text-[15pt] font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS') ?></span>
        <span class="text-[13px] font-medium" :class="fits ? 'text-muted' : 'text-[#e25b5b]'">{{ ratio }}</span>
    </div>
    <ul class="mt-2 flex flex-col gap-2">
        <li v-for="person in selected" :key="person.id" class="flex items-center justify-between rounded-[12px] bg-canvas px-3 py-2 text-[15px]">
            <span>{{ person.name }}</span>
            <button type="button" class="text-muted" @click="$emit('remove', person.id)">×</button>
        </li>
    </ul>
    <button type="button" class="mt-2 text-[15px] font-medium text-primary" @click="open = !open"><?= GetMessage('BELVEB_BOOKING_ADD') ?></button>
    <ul v-if="open" class="mt-2 rounded-[12px] border border-border p-2">
        <li v-for="person in people" :key="person.id">
            <button type="button" class="w-full px-2 py-1 text-left text-[15px]" :disabled="picked(person.id)" @click="$emit('add', person.id); open = false">{{ person.name }}</button>
        </li>
    </ul>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-participants', {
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
    template: '#belveb-booking-participants',
});
</script>
<template id="belveb-booking-repeat">
<label class="flex flex-col gap-2 text-[15pt] font-medium text-muted">
    <?= GetMessage('BELVEB_BOOKING_REPEAT') ?>
    <select class="h-12 rounded-[15px] border border-border bg-white px-3 text-[15px] text-foreground" :value="rule" @change="$emit('change', $event.target.value)">
        <option value="none"><?= GetMessage('BELVEB_BOOKING_REPEAT_NONE') ?></option>
        <option value="daily"><?= GetMessage('BELVEB_BOOKING_REPEAT_DAILY') ?></option>
        <option value="weekly"><?= GetMessage('BELVEB_BOOKING_REPEAT_WEEKLY') ?></option>
        <option value="monthly"><?= GetMessage('BELVEB_BOOKING_REPEAT_MONTHLY') ?></option>
    </select>
</label>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-repeat', {
    props: {
        rule: {type: String, required: true},
    },
    template: '#belveb-booking-repeat',
});
</script>
<template id="belveb-booking-modal">
<div class="fixed inset-0 z-40 flex items-start justify-center overflow-y-auto bg-black/40 px-4 py-10" @click.self="$emit('close')">
    <div class="card w-full max-w-[760px] border-border p-6" role="dialog" aria-modal="true">
        <div class="flex items-start gap-4">
            <img class="h-[92px] w-[128px] rounded-[12px] object-cover" :src="draft.room.image" alt="">
            <div class="flex flex-1 flex-col gap-1">
                <p class="text-[15px] text-muted">{{ draft.room.label }}</p>
                <h3 class="text-[24px] font-bold text-foreground">{{ draft.room.title }}</h3>
                <belveb-booking-status-badge class="self-start" :status="badge"></belveb-booking-status-badge>
            </div>
            <button type="button" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-tint text-[20px] leading-none text-muted" @click="$emit('close')" aria-label="<?= GetMessage('BELVEB_BOOKING_CLOSE') ?>">×</button>
        </div>
        <h2 class="mt-6 text-[30px] font-bold text-foreground">{{ title }}</h2>
        <div class="mt-4 flex flex-col gap-4">
            <belveb-booking-info-banner v-if="notice" :text="notice"></belveb-booking-info-banner>
            <label v-if="mode === 'rebook'" class="flex flex-col gap-2 text-[15pt] font-medium text-muted">
                <?= GetMessage('BELVEB_BOOKING_ROOM') ?>
                <select class="h-12 rounded-[15px] border border-border px-3 text-[15px] text-foreground" :value="draft.room.code" @change="$emit('room', $event.target.value)">
                    <option v-for="room in rooms" :key="room.code" :value="room.code">{{ room.title }}</option>
                </select>
            </label>
            <label class="flex flex-col gap-2 text-[15pt] font-medium text-muted">
                <?= GetMessage('BELVEB_BOOKING_SUBJECT') ?>
                <input class="h-12 rounded-[15px] border border-border px-3 text-[15px] text-foreground" :value="draft.title" @input="$emit('title', $event.target.value)">
            </label>
            <div v-if="mode === 'confirm'" class="grid grid-cols-3 gap-3">
                <label class="flex flex-col gap-2 text-[15pt] font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_DATE') ?>
                    <input class="h-12 rounded-[15px] border border-border px-3 text-[15px]" :value="draft.date" @change="$emit('date', $event.target.value)">
                </label>
                <label class="flex flex-col gap-2 text-[15pt] font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_START') ?>
                    <input class="h-12 rounded-[15px] border border-border px-3 text-[15px]" :value="draft.timeFrom" @change="$emit('from', $event.target.value)">
                </label>
                <label class="flex flex-col gap-2 text-[15pt] font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_END') ?>
                    <input class="h-12 rounded-[15px] border border-border px-3 text-[15px]" :value="draft.timeTo" @change="$emit('to', $event.target.value)">
                </label>
            </div>
            <belveb-booking-time-picker
                v-else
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
                @day="(date) => $emit('date', date)"
                @select="(from, to) => $emit('span', from, to)"
                @duration="(minutes) => $emit('duration', minutes)"
            ></belveb-booking-time-picker>
            <p v-if="mode === 'rebook'" class="text-[13px] text-[#e25b5b]"><?= GetMessage('BELVEB_BOOKING_OVERLAP') ?></p>
            <belveb-booking-participants :people="people" :selected="draft.participants" :ratio="draft.ratio" :fits="draft.fits" @add="(id) => $emit('add', id)" @remove="(id) => $emit('remove', id)"></belveb-booking-participants>
            <belveb-booking-repeat :rule="draft.repeat.rule" @change="(rule) => $emit('repeat', rule)"></belveb-booking-repeat>
            <label class="flex flex-col gap-2 text-[15pt] font-medium text-muted">
                <?= GetMessage('BELVEB_BOOKING_DESCRIPTION') ?>
                <textarea class="min-h-[96px] rounded-[15px] border border-border px-3 py-2 text-[15px] text-foreground" :value="draft.description" @input="$emit('description', $event.target.value)"></textarea>
            </label>
        </div>
        <div class="mt-6 flex items-center justify-between gap-4">
            <p class="text-[15px] text-foreground">{{ draft.room.title }}, {{ draft.date }}, {{ draft.timeLabel }}</p>
            <button type="button" class="btn btn-primary px-6 disabled:opacity-40" :disabled="!draft.canSubmit || (mode === 'edit' && draft.unchanged)" @click="$emit('submit')">{{ submitLabel }}</button>
        </div>
    </div>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-modal', {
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
    },
    computed: {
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
            if (this.mode === 'rebook') {
                return BX.message('BELVEB_BOOKING_REBOOK_TITLE');
            }
            return BX.message('BELVEB_BOOKING_CONFIRM_TITLE');
        },
        submitLabel: function () {
            if (this.mode === 'edit') {
                return this.draft.unchanged ? BX.message('BELVEB_BOOKING_NO_CHANGES') : BX.message('BELVEB_BOOKING_SAVE');
            }
            return BX.message('BELVEB_BOOKING_BOOK_AT').replace('#TIME#', this.draft.timeLabel);
        },
    },
    template: '#belveb-booking-modal',
});
</script>
<template id="belveb-booking-toast">
<div class="fixed top-6 right-6 z-50 max-w-sm rounded-[15px] px-4 py-3 text-[15px] font-medium text-white shadow" :class="kind === 'error' ? 'bg-[#e25b5b]' : 'bg-success'">{{ text }}</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-toast', {
    props: {
        kind: {type: String, required: true},
        text: {type: String, required: true},
    },
    template: '#belveb-booking-toast',
});
</script>
