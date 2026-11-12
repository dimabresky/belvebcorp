<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$icon = static function (string $file): string {
    return htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/booking/' . $file);
};
?>
<template id="booking-details-modal">
<ui-modal panel-class="w-full max-w-[768px]" labelled-by="booking-details-heading" @close="$emit('close')">
    <div class="flex max-h-[90vh] w-full flex-col overflow-hidden rounded-[16px] bg-white shadow-[0_25px_50px_-12px_rgba(0,0,0,0.25)]">
        <div class="flex items-center gap-4 border-b border-tint p-5">
            <img v-if="booking.room.image" class="h-20 w-[112px] shrink-0 rounded-[12px] object-cover" :src="booking.room.image" alt="">
            <div v-else class="h-20 w-[112px] shrink-0 rounded-[12px] bg-canvas"></div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-[14px] leading-5 text-muted">{{ booking.room.label }} · {{ booking.room.floorLabel }}</p>
                <p class="truncate text-[20px] font-medium leading-7 text-foreground">{{ booking.room.title }}</p>
                <span class="mt-1 inline-flex h-5 items-center rounded-full bg-primary px-[10px] text-[12px] leading-4 text-white"><?= GetMessage('BELVEB_BOOKING_STATUS_BOOKED') ?></span>
            </div>
            <button type="button" class="inline-flex size-[35px] shrink-0 items-center justify-center rounded-full bg-tint hover:bg-canvas" @click="$emit('close')" aria-label="<?= GetMessage('BELVEB_BOOKING_CLOSE') ?>">
                <img src="<?= $icon('icon-close.svg') ?>" width="16" height="16" alt="">
            </button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto p-5">
            <h2 id="booking-details-heading" class="text-[18px] font-medium leading-7 text-foreground">{{ booking.title }}</h2>
            <p v-if="booking.description" class="pt-1 text-[14px] leading-5 text-muted">{{ booking.description }}</p>
            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="flex items-center gap-3 rounded-[12px] bg-tint p-3">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[8px] bg-white">
                        <img :src="assets.calendar" width="25" height="25" alt="">
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[12px] leading-4 text-muted"><?= GetMessage('BELVEB_BOOKING_DATE') ?></span>
                        <span class="block text-[14px] leading-5 text-foreground">{{ dateLine }}</span>
                    </span>
                </div>
                <div class="flex items-center gap-3 rounded-[12px] bg-tint p-3">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[8px] bg-white">
                        <img :src="assets.time" width="22" height="22" alt="">
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[12px] leading-4 text-muted"><?= GetMessage('BELVEB_BOOKING_TIME') ?></span>
                        <span class="block text-[14px] leading-5 text-foreground">{{ booking.timeFrom }}–{{ booking.timeTo }} · {{ length }}</span>
                    </span>
                </div>
                <div class="flex items-center gap-3 rounded-[12px] bg-tint p-3">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[8px] bg-white">
                        <img :src="assets.person" width="20" height="22" alt="">
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[12px] leading-4 text-muted"><?= GetMessage('BELVEB_BOOKING_ORGANIZER') ?></span>
                        <span class="block truncate text-[14px] leading-5 text-foreground">{{ organizer }}</span>
                    </span>
                </div>
                <div class="flex items-center gap-3 rounded-[12px] bg-tint p-3">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[8px] bg-white">
                        <img src="<?= $icon('icon-repeat.svg') ?>" width="18" height="18" alt="">
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[12px] leading-4 text-muted"><?= GetMessage('BELVEB_BOOKING_REPEAT') ?></span>
                        <span class="block text-[14px] leading-5 text-foreground">{{ repeat }}</span>
                    </span>
                </div>
            </div>
            <div v-if="booking.room.amenities && booking.room.amenities.length" class="mt-6">
                <p class="inline-flex items-center gap-[6px] text-[14px] font-medium leading-5 text-foreground">
                    <img src="<?= $icon('icon-pin.svg') ?>" width="15" height="15" alt="">
                    <?= GetMessage('BELVEB_BOOKING_AMENITIES') ?>
                </p>
                <ul class="mt-2 flex flex-wrap gap-2">
                    <li v-for="amenity in booking.room.amenities" :key="amenity.name" class="inline-flex h-8 items-center gap-[6px] rounded-[8px] bg-tint px-[10px] text-[12px] leading-4 text-muted">
                        <img v-if="amenity.icon" :src="amenity.icon" :width="amenity.width" :height="amenity.height" alt="">
                        {{ amenity.name }}
                    </li>
                </ul>
            </div>
            <div class="mt-6">
                <p class="text-[14px] leading-5 text-foreground">
                    <?= GetMessage('BELVEB_BOOKING_PARTICIPANTS') ?>
                    <span class="text-[#94a3b8]"> · {{ seats }}</span>
                </p>
                <ul class="mt-3 overflow-hidden rounded-[12px] border border-tint">
                    <li v-for="(person, index) in shown" :key="person.id" class="flex items-center gap-3 px-3 py-[10px]" :class="index ? 'border-t border-tint' : ''">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-[12px] font-medium leading-4" :class="tone(index)">{{ letters(person.name) }}</span>
                        <span class="min-w-0">
                            <span class="flex items-center gap-[6px]">
                                <span class="truncate text-[14px] leading-5 text-foreground">{{ person.name }}</span>
                                <span v-if="person.id === booking.organizer.id" class="inline-flex shrink-0 items-center gap-1 rounded-[4px] bg-[#eef2ff] px-[6px] py-[2px] text-[12px] leading-4 text-[#4f46e5]">
                                    <img src="<?= $icon('icon-organizer.svg') ?>" width="11" height="11" alt="">
                                    <?= GetMessage('BELVEB_BOOKING_ORGANIZER_BADGE') ?>
                                </span>
                            </span>
                        </span>
                    </li>
                </ul>
                <button v-if="hiddenCount" type="button" class="mt-2 text-[14px] leading-5 text-[#4f46e5] hover:text-heading" @click="expanded = true">{{ showAll }}</button>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3 border-t border-tint bg-canvas p-4">
            <button v-if="booking.canCancel" type="button" class="inline-flex items-center gap-[6px] px-3 py-2 text-[14px] leading-5 text-[#eb4254] hover:text-[#c43646]" @click="$emit('cancel', booking.id)">
                <img src="<?= $icon('icon-trash.svg') ?>" width="16" height="16" alt="">
                <?= GetMessage('BELVEB_BOOKING_CANCEL_MEETING') ?>
            </button>
            <span class="flex-1"></span>
            <button type="button" class="btn h-auto rounded-[12px] border border-border bg-white px-4 py-[10px] text-[14px] leading-5 text-foreground hover:bg-tint" @click="$emit('close')"><?= GetMessage('BELVEB_BOOKING_CLOSE') ?></button>
            <button v-if="canEdit" type="button" class="btn btn-primary h-auto gap-[6px] rounded-[12px] px-4 py-[10px] text-[14px] leading-5 tracking-normal" @click="$emit('edit', booking.id)">
                <img src="<?= $icon('icon-pencil-white.svg') ?>" width="15" height="15" alt="">
                <?= GetMessage('BELVEB_BOOKING_EDIT_LINK') ?>
            </button>
        </div>
    </div>
</ui-modal>
</template>
<script>
function bookingMinutes(from, to) {
    function total(value) {
        var bits = String(value || '').split(':');
        return Number(bits[0]) * 60 + Number(bits[1] || 0);
    }
    return total(to) - total(from);
}

function bookingHhmm(total) {
    var hour = Math.floor(total / 60);
    var minute = total % 60;
    return String(hour).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
}

function bookingDuration(from, to) {
    var minutes = bookingMinutes(from, to);
    if (minutes <= 0) {
        return '';
    }
    var hours = Math.floor(minutes / 60);
    var rest = minutes % 60;
    var hourWord = BX.message('BELVEB_BOOKING_HOUR_SHORT');
    var minuteWord = BX.message('BELVEB_BOOKING_MINUTE_SHORT');
    if (hours && rest) {
        return hours + ' ' + hourWord + ' ' + rest + ' ' + minuteWord;
    }
    if (hours) {
        return hours + ' ' + hourWord;
    }
    return rest + ' ' + minuteWord;
}

function bookingShortName(name) {
    var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (parts.length < 2) {
        return parts[0] || '';
    }
    return parts[0] + ' ' + parts.slice(1).map(function (part) {
        return part.charAt(0) + '.';
    }).join('');
}

function bookingInitials(name) {
    var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) {
        return '';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
}

function bookingWeekIndex(text) {
    var parts = String(text || '').split('.');
    var date = new Date(Number(parts[2]), Number(parts[1]) - 1, Number(parts[0]));
    var day = date.getDay();
    return day === 0 ? 7 : day;
}

if (bookingMinutes('14:00', '15:30') !== 90 || bookingDuration('14:00', '15:30') !== '1 ч 30 мин') {
    throw new Error('booking duration');
}
if (bookingShortName('Меркулов Евгений Павлович') !== 'Меркулов Е.П.' || bookingInitials('Меркулов Евгений') !== 'МЕ') {
    throw new Error('booking name');
}
if (bookingWeekIndex('21.09.2026') !== 1) {
    throw new Error('booking weekday');
}

BX.Vue3.BitrixVue.mutableComponent('booking-details-modal', {
    props: {
        booking: {type: Object, required: true},
        assets: {type: Object, required: true},
        canEdit: {type: Boolean, default: false},
    },
    data: function () {
        return {expanded: false};
    },
    computed: {
        dateLine: function () {
            var weekday = BX.message('BELVEB_BOOKING_WEEKDAY_FULL_' + bookingWeekIndex(this.booking.date));
            return this.booking.date + ', ' + weekday;
        },
        length: function () {
            return bookingDuration(this.booking.timeFrom, this.booking.timeTo);
        },
        organizer: function () {
            return bookingShortName(this.booking.organizer && this.booking.organizer.name);
        },
        repeat: function () {
            var rule = this.booking.repeat || {};
            if (!rule.rule || rule.rule === 'none') {
                return BX.message('BELVEB_BOOKING_REPEAT_NEVER');
            }
            return rule.label || '';
        },
        people: function () {
            var rows = (this.booking.participants || []).slice();
            var organizerId = this.booking.organizer ? this.booking.organizer.id : 0;
            rows.sort(function (left, right) {
                if (left.id === organizerId) {
                    return -1;
                }
                if (right.id === organizerId) {
                    return 1;
                }
                return 0;
            });
            return rows;
        },
        shown: function () {
            return this.expanded ? this.people : this.people.slice(0, 5);
        },
        hiddenCount: function () {
            return !this.expanded && this.people.length > 5;
        },
        showAll: function () {
            return BX.message('BELVEB_BOOKING_SHOW_ALL').replace('#COUNT#', String(this.people.length));
        },
        seats: function () {
            return BX.message('BELVEB_BOOKING_SEATS')
                .replace('#COUNT#', String(this.booking.participantsCount || this.people.length))
                .replace('#CAPACITY#', String(this.booking.room.capacity || 0));
        },
    },
    methods: {
        letters: bookingInitials,
        tone: function (index) {
            var tones = [
                'bg-[#d1fae5] text-[#047857]',
                'bg-[#fef3c7] text-[#b45309]',
                'bg-[#ffe4e6] text-[#be123c]',
                'bg-[#e0f2fe] text-[#0369a1]',
            ];
            return tones[index % tones.length];
        },
    },
    template: '#booking-details-modal',
});
</script>
