<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-room-card">
<article class="card flex items-center gap-[45px] border-2 border-border pt-[26px] pr-[21px] pb-[29px] pl-[31px]">
    <div class="h-[290px] w-[403px] shrink-0">
        <img class="h-[290px] w-[403px] rounded-[16px] object-cover" :src="room.image" width="403" height="290" :alt="room.title">
    </div>
    <div class="flex min-w-0 flex-1 flex-col gap-6">
        <div class="flex w-full flex-col gap-px">
            <div class="flex items-center justify-between gap-4">
                <p class="min-w-0 text-[25px] font-medium leading-[43px] text-muted">{{ room.label }}</p>
                <booking-status-badge v-if="badge" class="shrink-0 !h-[35px] !px-[22px] !text-[15px] !leading-[22px]" :status="badge"></booking-status-badge>
            </div>
            <h3 class="text-[30px] font-bold leading-[43px] text-foreground">{{ room.title }}</h3>
        </div>
        <ul v-if="variant !== 'booked'" class="flex max-w-[555px] flex-wrap gap-x-[10px] gap-y-[15px]">
            <booking-amenity-tag v-for="amenity in room.amenities" :key="amenity.name" :amenity="amenity"></booking-amenity-tag>
        </ul>
        <div v-if="variant === 'booked' && booking" class="flex flex-wrap gap-6">
            <booking-meta-item :icon="assets.people" :text="booking.participantsLabel" width="24" height="22"></booking-meta-item>
            <booking-meta-item :icon="assets.time" :text="booking.timeLabel" width="22" height="22"></booking-meta-item>
            <booking-meta-item :icon="assets.calendar" :text="booking.dateLabel" width="22" height="22"></booking-meta-item>
            <booking-meta-item :icon="assets.person" :text="booking.organizer.name" width="20" height="22"></booking-meta-item>
        </div>
        <div class="flex flex-col gap-6">
            <span class="h-px w-full bg-border"></span>
            <div class="flex w-full items-center justify-between gap-4">
                <template v-if="variant !== 'booked'">
                    <booking-meta-item :icon="assets.person" :text="room.capacityLabel" width="25" height="25"></booking-meta-item>
                    <booking-meta-item :icon="assets.building" :text="room.floorLabel" width="25" height="25"></booking-meta-item>
                </template>
                <a v-if="variant === 'list'" class="btn btn-primary w-[212px] shrink-0" :href="room.detailUrl"><?= GetMessage('BELVEB_BOOKING_BOOK') ?></a>
                <button v-if="variant === 'detail'" type="button" class="btn btn-primary w-[212px] shrink-0" @click="$emit('book')"><?= GetMessage('BELVEB_BOOKING_BOOK') ?></button>
                <div v-if="variant === 'booked'" class="ml-auto flex gap-3">
                    <button type="button" class="btn btn-soft" @click="$emit('details')"><?= GetMessage('BELVEB_BOOKING_DETAILS') ?></button>
                    <button v-if="booking && booking.canCancel" type="button" class="btn btn-ghost" @click="$emit('cancel')"><?= GetMessage('BELVEB_BOOKING_CANCEL_MEETING') ?></button>
                </div>
            </div>
        </div>
    </div>
</article>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-room-card', {
    props: {
        room: {type: Object, required: true},
        variant: {type: String, default: 'list'},
        booking: {type: Object, default: null},
        assets: {type: Object, required: true},
        available: {type: Boolean, default: true},
    },
    computed: {
        badge: function () {
            if (this.variant === 'booked') {
                return 'booked';
            }
            if (this.variant === 'detail') {
                return this.available ? 'available' : 'busy';
            }
            return '';
        },
    },
    template: '#booking-room-card',
});
</script>
