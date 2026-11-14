<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$icon = static function (string $file): string {
    return htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/booking/' . $file);
};
?>
<template id="booking-edit-modal">
<ui-modal panel-class="w-full max-w-[768px]" labelled-by="booking-edit-heading" initial-focus="#booking-edit-title" @close="$emit('close')">
    <div class="flex max-h-[90vh] w-full flex-col overflow-hidden rounded-[16px] bg-white shadow-[0_25px_50px_-12px_rgba(0,0,0,0.25)]">
        <div class="flex items-center gap-4 border-b border-[#f1f5f9] p-5">
            <button type="button" class="inline-flex size-9 shrink-0 items-center justify-center rounded-[8px] hover:bg-tint" @click="$emit('back')" aria-label="<?= GetMessage('BELVEB_BOOKING_BACK') ?>">
                <img src="<?= $icon('icon-back.svg') ?>" width="20" height="20" alt="">
            </button>
            <img v-if="draft.room.image" class="h-20 w-[112px] shrink-0 rounded-[12px] object-cover" :src="draft.room.image" alt="">
            <div v-else class="h-20 w-[112px] shrink-0 rounded-[12px] bg-canvas"></div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-[14px] leading-5 text-[#94a3b8]">{{ draft.room.label }} · {{ draft.room.floorLabel }}</p>
                <p id="booking-edit-heading" class="truncate text-[20px] font-medium leading-7 text-[#0f172a]">{{ draft.room.title }}</p>
                <span class="mt-1 inline-flex h-[25px] items-center rounded-full bg-[#fef3c7] px-[7px] text-[12px] leading-4 text-[#b45309]"><?= GetMessage('BELVEB_BOOKING_EDIT_TITLE') ?></span>
            </div>
            <button type="button" class="inline-flex size-[35px] shrink-0 items-center justify-center rounded-full bg-tint hover:bg-canvas" @click="$emit('close')" aria-label="<?= GetMessage('BELVEB_BOOKING_CLOSE') ?>">
                <img src="<?= $icon('icon-close.svg') ?>" width="16" height="16" alt="">
            </button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto p-5">
            <label class="block text-[12px] leading-4 text-muted" for="booking-edit-title"><?= GetMessage('BELVEB_BOOKING_SUBJECT_REQUIRED_LABEL') ?></label>
            <input id="booking-edit-title" class="mt-2 h-[42px] w-full rounded-[12px] border border-border px-3 text-[14px] leading-5 text-foreground outline-none focus:border-primary" type="text" maxlength="255" :value="draft.title" @input="$emit('title', $event.target.value)">
            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)]">
                <label class="block text-[12px] leading-4 text-muted">
                    <?= GetMessage('BELVEB_BOOKING_DATE') ?>
                    <span class="booking-date relative mt-2 flex h-[42px] items-center rounded-[12px] border border-border px-3">
                        <button type="button" class="flex w-full items-center justify-between text-left text-[14px] leading-5 text-foreground" @click="showDate">
                            <span>{{ draft.date }}</span>
                            <img :src="assets.calendar" width="25" height="25" alt="">
                        </button>
                        <input ref="dateInput" class="pointer-events-none absolute inset-0 opacity-0" type="text" readonly tabindex="-1" aria-hidden="true">
                    </span>
                </label>
                <label class="block text-[12px] leading-4 text-muted">
                    <?= GetMessage('BELVEB_BOOKING_START') ?>
                    <span class="relative mt-2 block">
                        <select class="h-[42px] w-full cursor-pointer appearance-none rounded-[12px] border border-border bg-white pr-8 pl-3 text-[14px] leading-5 text-foreground outline-none" :value="draft.timeFrom" @change="$emit('from', $event.target.value)">
                            <option v-for="time in startTimes" :key="'from-' + time" :value="time">{{ time }}</option>
                        </select>
                        <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" :src="assets.chevronSm" width="20" height="20" alt="">
                    </span>
                </label>
                <label class="block text-[12px] leading-4 text-muted">
                    <?= GetMessage('BELVEB_BOOKING_END') ?>
                    <span class="relative mt-2 block">
                        <select class="h-[42px] w-full cursor-pointer appearance-none rounded-[12px] border border-border bg-white pr-8 pl-3 text-[14px] leading-5 text-foreground outline-none" :value="draft.timeTo" @change="$emit('to', $event.target.value)">
                            <option v-for="time in endTimes" :key="'to-' + time" :value="time">{{ time }}</option>
                        </select>
                        <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" :src="assets.chevronSm" width="20" height="20" alt="">
                    </span>
                </label>
            </div>
            <div class="mt-4 flex items-start justify-between gap-4 text-[12px] leading-4 text-muted">
                <p>{{ hint }}</p>
                <p class="shrink-0 text-foreground">{{ length }}</p>
            </div>
            <booking-time-picker
                class="mt-3"
                :plain="true"
                :show-submit="false"
                :clock="clock"
                :selected="draft.date"
                :horizon-days="horizonDays"
                :assets="assets"
                :slots="slots"
                :grid="grid"
                :time-from="draft.timeFrom"
                :time-to="draft.timeTo"
                :durations="durations"
                @select="(from, to) => $emit('span', from, to)"
            ></booking-time-picker>
            <div ref="peopleBox" class="relative mt-6">
                <p class="text-[12px] leading-4 text-muted"><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS') ?></p>
                <div class="mt-2 flex h-[42px] items-center gap-2 rounded-[12px] border border-border px-3" :class="draft.fits ? '' : 'border-[#e25b5b]'">
                    <span class="min-w-0 flex-1 truncate text-[14px] leading-5 text-foreground">{{ names }}</span>
                    <span class="shrink-0 text-[14px] leading-5" :class="draft.fits ? 'text-muted' : 'text-[#e25b5b]'">{{ draft.ratio }}</span>
                    <button type="button" class="relative h-6 w-6 shrink-0" @click.stop="openPeople" aria-label="<?= GetMessage('BELVEB_BOOKING_ADD') ?>">
                        <img class="absolute top-0.5 left-0.5" src="<?= $icon('icon-plus-circle.svg') ?>" width="20" height="20" alt="">
                        <img src="<?= $icon('icon-plus.svg') ?>" width="24" height="24" alt="">
                    </button>
                </div>
                <div v-if="open" class="absolute top-full right-0 left-0 z-10 mt-1 rounded-[12px] border border-border bg-white shadow">
                    <input ref="lookup" class="h-10 w-full border-b border-border px-3 text-[14px] leading-5 text-foreground outline-none" type="text" :value="query" placeholder="<?= GetMessage('BELVEB_BOOKING_PEOPLE_SEARCH') ?>" @input="onQuery($event.target.value)">
                    <ul class="max-h-40 overflow-auto py-1">
                        <li v-for="person in found" :key="person.id">
                            <button type="button" class="w-full px-3 py-1.5 text-left text-[14px] leading-5 hover:bg-canvas" :class="picked(person.id) ? 'text-primary' : 'text-foreground'" @click="$emit('toggle', person)">{{ picked(person.id) ? '✓ ' : '' }}{{ person.name }}</button>
                        </li>
                    </ul>
                </div>
            </div>
            <label class="mt-6 block text-[12px] leading-4 text-muted">
                <?= GetMessage('BELVEB_BOOKING_DESCRIPTION') ?>
                <textarea class="mt-2 h-24 w-full resize-none rounded-[12px] border border-border px-3 py-3 text-[14px] leading-5 text-foreground outline-none focus:border-primary" maxlength="2000" :value="draft.description" @input="$emit('description', $event.target.value)"></textarea>
            </label>
        </div>
        <div class="flex items-center gap-3 border-t border-[#f1f5f9] bg-canvas p-4">
            <p class="flex-1 text-[14px] leading-5 text-muted">{{ draft.unchanged ? '<?= GetMessage('BELVEB_BOOKING_NO_CHANGES') ?>' : '' }}</p>
            <button type="button" class="btn h-auto rounded-[12px] border border-border bg-white px-4 py-[10px] text-[14px] leading-5 text-foreground hover:bg-tint" @click="$emit('back')"><?= GetMessage('BELVEB_BOOKING_DISCARD') ?></button>
            <button type="button" class="btn btn-primary h-auto rounded-[12px] px-4 py-[10px] text-[14px] leading-5 tracking-normal disabled:cursor-default" :disabled="!draft.canSubmit || draft.unchanged" @click="$emit('submit')"><?= GetMessage('BELVEB_BOOKING_SAVE_CHANGES') ?></button>
        </div>
    </div>
</ui-modal>
</template>
<?php include __DIR__ . '/format.php'; ?>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-edit-modal', {
    props: {
        draft: {type: Object, required: true},
        slots: {type: Array, default: function () { return []; }},
        grid: {type: Object, required: true},
        clock: {type: Object, required: true},
        assets: {type: Object, required: true},
        durations: {type: Array, default: function () { return []; }},
        horizonDays: {type: Number, default: 90},
    },
    data: function () {
        return {open: false, query: '', found: [], timer: 0};
    },
    computed: {
        names: function () {
            return (this.draft.participants || []).map(function (person) {
                return bookingShortName(person.name);
            }).join(', ');
        },
        length: function () {
            return bookingDuration(this.draft.timeFrom, this.draft.timeTo);
        },
        hint: function () {
            var parts = String(this.draft.date || '').split('.');
            var months = String(BX.message('BELVEB_BOOKING_MONTHS_GENITIVE') || '').split(',');
            return BX.message('BELVEB_BOOKING_MOVE_HINT')
                .replace('#WEEKDAY#', BX.message('BELVEB_BOOKING_WEEKDAY_FULL_' + bookingWeekIndex(this.draft.date)))
                .replace('#DAY#', String(Number(parts[0] || 0)))
                .replace('#MONTH#', months[Number(parts[1]) - 1] || '');
        },
        startTimes: function () {
            return this.clocks(this.grid.workFrom, this.grid.workTo, this.draft.timeFrom);
        },
        endTimes: function () {
            var step = Number(this.grid.stepMinutes) || 30;
            var from = bookingHhmm(bookingMinutes('00:00', this.draft.timeFrom) + step);
            return this.clocks(from, this.grid.workTo, this.draft.timeTo);
        },
    },
    watch: {
        'draft.date': function (value) {
            if (this.picker && value) {
                this.picker.setDate(value, {autohide: false});
            }
        },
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
    mounted: function () {
        var input = this.$refs.dateInput;
        var Domain = BX.Booking.Domain;
        var today = new Domain.CalendarDate(this.clock.date);
        var last = today.plusDays(this.horizonDays);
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
        this.picker.setDate(this.draft.date, {autohide: false});
        this.onPicked = function (event) {
            var date = event.detail.date;
            if (!date) {
                return;
            }
            var text = self.pad(date.getDate()) + '.' + self.pad(date.getMonth() + 1) + '.' + date.getFullYear();
            if (text !== self.draft.date) {
                self.$emit('date', text);
            }
        };
        input.addEventListener('changeDate', this.onPicked);
        this.onDoc = function (event) {
            if (!self.open || !self.$refs.peopleBox || self.$refs.peopleBox.contains(event.target)) {
                return;
            }
            self.open = false;
        };
        document.addEventListener('click', this.onDoc);
    },
    beforeUnmount: function () {
        var input = this.$refs.dateInput;
        if (input && this.onPicked) {
            input.removeEventListener('changeDate', this.onPicked);
        }
        if (this.picker) {
            this.picker.destroy();
        }
        document.removeEventListener('click', this.onDoc);
        clearTimeout(this.timer);
    },
    methods: {
        pad: function (value) {
            return String(value).padStart(2, '0');
        },
        showDate: function () {
            if (this.picker) {
                this.picker.show();
            }
        },
        clocks: function (from, to, extra) {
            var step = Number(this.grid.stepMinutes) || 30;
            var cursor = bookingMinutes('00:00', from);
            var end = bookingMinutes('00:00', to);
            var list = [];
            while (cursor <= end) {
                list.push(bookingHhmm(cursor));
                cursor += step;
            }
            if (extra && list.indexOf(extra) < 0) {
                list.push(extra);
                list.sort();
            }
            return list;
        },
        picked: function (id) {
            return (this.draft.participants || []).some(function (person) {
                return person.id === id;
            });
        },
        openPeople: function () {
            this.open = !this.open;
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
                self.found = (response.data && response.data.people) || [];
            }, function () {
                self.found = [];
            });
        },
    },
    template: '#booking-edit-modal',
});
</script>
