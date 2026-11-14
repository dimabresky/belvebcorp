<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$confirmClose = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/booking/icon-close.svg');
$confirmPlus = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/booking/icon-plus.svg');
$confirmPlusCircle = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/booking/icon-plus-circle.svg');
?>
<template id="booking-confirm">
<div class="w-full rounded-[16px] bg-white px-6 py-8 shadow-[0_20px_12.5px_rgba(0,0,0,0.1),0_8px_5px_rgba(0,0,0,0.1)]">
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 id="booking-confirm-heading" class="text-[20px] font-medium leading-[28px] text-foreground"><?= GetMessage('BELVEB_BOOKING_CONFIRM_TITLE') ?></h2>
            <p class="text-[16px] leading-[22px] text-muted">{{ summary }}</p>
        </div>
        <button type="button" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-tint" @click="$emit('close')" aria-label="<?= GetMessage('BELVEB_BOOKING_CLOSE') ?>">
            <img src="<?= $confirmClose ?>" width="16" height="16" alt="">
        </button>
    </div>
    <input id="booking-confirm-title" class="mt-6 h-12 w-full cursor-pointer rounded-[8px] border border-border px-3 text-[16px] leading-[22px] text-foreground outline-none focus:border-primary focus:shadow-[0_0_0_1px_var(--color-primary)]" type="text" maxlength="255" :value="draft.title" placeholder="<?= GetMessage('BELVEB_BOOKING_SUBJECT_PLACEHOLDER') ?>" @input="$emit('title', $event.target.value)">
    <div class="mt-6 flex items-start gap-3">
        <div ref="people" class="min-w-0 flex-1">
            <div class="flex h-[18px] items-center justify-between gap-2">
                <span class="text-[14px] leading-[18px] text-muted"><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS') ?></span>
                <span class="text-[14px] leading-[18px]" :class="draft.fits ? 'text-muted' : 'text-[#e25b5b]'">{{ draft.ratio }}</span>
            </div>
            <div class="relative mt-1">
                <div class="flex h-12 cursor-pointer items-center rounded-[8px] border bg-white pr-[42px] pl-3" :class="draft.fits ? 'border-border' : 'border-[#e25b5b]'" @click="open = !open">
                    <span class="truncate text-[16px] leading-[22px] text-foreground">{{ names }}</span>
                </div>
                <button type="button" class="absolute top-1/2 right-[6px] -translate-y-1/2 cursor-pointer" @click.stop="open = !open" aria-label="<?= GetMessage('BELVEB_BOOKING_ADD') ?>">
                    <span class="relative block h-6 w-6">
                        <img class="absolute top-0.5 left-0.5" src="<?= $confirmPlusCircle ?>" width="20" height="20" alt="">
                        <img src="<?= $confirmPlus ?>" width="24" height="24" alt="">
                    </span>
                </button>
                <div v-if="open" class="absolute top-full right-0 left-0 z-10 mt-1 cursor-pointer rounded-[8px] border border-border bg-white shadow">
                    <input ref="lookup" class="h-10 w-full cursor-text border-b border-border px-3 text-[16px] leading-[22px] text-foreground outline-none" type="text" :value="query" placeholder="<?= GetMessage('BELVEB_BOOKING_PEOPLE_SEARCH') ?>" @input="onQuery($event.target.value)">
                    <ul class="max-h-40 overflow-auto py-1">
                        <li v-for="person in found" :key="person.id">
                            <button type="button" class="w-full cursor-pointer px-3 py-1.5 text-left text-[16px] leading-[22px] hover:bg-canvas" :class="picked(person.id) ? 'text-primary' : 'text-foreground'" @click="toggle(person)">{{ picked(person.id) ? '✓ ' : '' }}{{ person.name }}</button>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <label class="flex min-w-0 flex-1 flex-col">
            <span class="block h-[18px] text-[14px] leading-[18px] text-muted"><?= GetMessage('BELVEB_BOOKING_REPEAT') ?></span>
            <span class="relative mt-1 block">
                <select class="block h-12 w-full cursor-pointer appearance-none rounded-[8px] border border-border bg-white py-0 pr-8 pl-3 text-[16px] leading-[22px] text-foreground outline-none" :value="draft.repeat.rule" @change="$emit('repeat', $event.target.value)">
                    <option value="none"><?= GetMessage('BELVEB_BOOKING_REPEAT_NONE') ?></option>
                    <option value="daily"><?= GetMessage('BELVEB_BOOKING_REPEAT_DAILY') ?></option>
                    <option value="weekly"><?= GetMessage('BELVEB_BOOKING_REPEAT_WEEKLY') ?></option>
                    <option value="monthly"><?= GetMessage('BELVEB_BOOKING_REPEAT_MONTHLY') ?></option>
                </select>
                <span class="pointer-events-none absolute top-1/2 right-3 h-2 w-2 -translate-y-1/2 rotate-45 border-r border-b border-muted" aria-hidden="true"></span>
            </span>
        </label>
    </div>
    <textarea class="mt-6 h-32 w-full cursor-pointer resize-none rounded-[8px] border border-border px-3 py-3 text-[16px] leading-[22px] text-foreground outline-none placeholder:text-muted" maxlength="2000" :value="draft.description" placeholder="<?= GetMessage('BELVEB_BOOKING_COMMENT_PLACEHOLDER') ?>" @input="$emit('description', $event.target.value)"></textarea>
    <div class="mt-6 flex gap-3">
        <button type="button" class="h-12 flex-1 cursor-pointer rounded-[8px] border border-border bg-white text-[16px] font-medium leading-[22px] text-foreground hover:bg-tint" @click="$emit('close')"><?= GetMessage('BELVEB_BOOKING_DISMISS') ?></button>
        <button type="button" class="h-12 flex-1 cursor-pointer rounded-[8px] bg-primary text-[16px] font-medium leading-[22px] text-white hover:bg-heading disabled:cursor-default disabled:opacity-40 disabled:hover:bg-primary" :disabled="!draft.canSubmit" @click="$emit('submit')"><?= GetMessage('BELVEB_BOOKING_CONFIRM_SUBMIT') ?></button>
    </div>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-confirm', {
    props: {
        draft: {type: Object, required: true},
    },
    data: function () {
        return {open: false, query: '', found: [], timer: 0};
    },
    computed: {
        summary: function () {
            var parts = String(this.draft.date || '').split('.');
            var months = String(BX.message('BELVEB_BOOKING_MONTHS_GENITIVE') || '').split(',');
            var month = months[Number(parts[1]) - 1] || '';
            var when = month ? (Number(parts[0]) + ' ' + month) : this.draft.date;
            return this.draft.room.title + ' · ' + when + ' · ' + this.draft.timeFrom + '–' + this.draft.timeTo;
        },
        names: function () {
            return this.draft.participants.map(function (person) {
                return person.name;
            }).join(', ');
        },
    },
    mounted: function () {
        var self = this;
        this.onDoc = function (event) {
            if (!self.open || !self.$refs.people || self.$refs.people.contains(event.target)) {
                return;
            }
            self.open = false;
        };
        document.addEventListener('click', this.onDoc);
    },
    beforeUnmount: function () {
        document.removeEventListener('click', this.onDoc);
        clearTimeout(this.timer);
    },
    watch: {
        open: function (open) {
            clearTimeout(this.timer);
            if (!open) {
                return;
            }
            this.query = '';
            this.found = [];
            this.load('');
            var self = this;
            this.$nextTick(function () {
                if (self.$refs.lookup) {
                    self.$refs.lookup.focus();
                }
            });
        },
    },
    methods: {
        picked: function (id) {
            return this.draft.participants.some(function (person) {
                return person.id === id;
            });
        },
        onQuery: function (value) {
            var self = this;
            this.query = value;
            clearTimeout(this.timer);
            this.timer = setTimeout(function () {
                self.load(value);
            }, 300);
        },
        load: function (query) {
            var self = this;
            BX.Booking.action('people', {query: query}).then(function (response) {
                if (self.query !== query) {
                    return;
                }
                var data = response.data || {};
                self.found = data.people || [];
            }, function () {
                if (self.query === query) {
                    self.found = [];
                }
            });
        },
        toggle: function (person) {
            this.$emit(this.picked(person.id) ? 'remove' : 'add', person);
            this.open = false;
        },
    },
    template: '#booking-confirm',
});
</script>
