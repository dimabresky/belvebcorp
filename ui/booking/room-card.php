<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-room-card">
<article v-if="variant === 'booked'" class="card flex items-center gap-[40px] border-2 border-border pt-[26px] pr-[21px] pb-[29px] pl-[31px]">
    <div class="relative h-[290px] w-[403px] shrink-0">
        <ui-photoswipe v-if="room.image">
            <a class="block size-full cursor-pointer" :href="room.image" :data-pswp-width="slideWidth" :data-pswp-height="slideHeight" :aria-label="room.title">
                <img class="h-[290px] w-[403px] rounded-[16px] object-cover" :src="room.image" width="403" height="290" :alt="room.title">
            </a>
        </ui-photoswipe>
        <img v-else class="h-[290px] w-[403px] rounded-[16px] object-cover" :src="room.image" width="403" height="290" :alt="room.title">
        <booking-status-badge class="absolute left-[18px] top-[22px] !h-[35px] !px-[22px] !text-[15px] !leading-[22px]" status="booked"></booking-status-badge>
    </div>
    <div class="flex min-w-0 flex-1 items-start gap-[40px]">
        <div class="flex min-w-0 flex-1 flex-col gap-[25px]">
            <div class="flex w-full flex-col gap-px">
                <p class="min-w-0 text-[20px] font-medium leading-[28px] text-muted">{{ room.label }}</p>
                <h3 class="text-[25px] font-bold leading-[32px] text-foreground">{{ room.title }}</h3>
            </div>
            <div v-if="booking" class="flex flex-col gap-[15px]">
                <booking-meta-item :icon="assets.people" :text="booking.participantsLabel" width="25" height="25"></booking-meta-item>
                <div class="flex flex-wrap items-center gap-[15px]">
                    <booking-meta-item :icon="assets.time" :text="booking.timeLabel" width="25" height="25"></booking-meta-item>
                    <booking-meta-item :icon="assets.calendar" :text="booking.dateLabel" width="25" height="25"></booking-meta-item>
                </div>
                <booking-meta-item :icon="assets.person" :text="booking.organizer.name" width="25" height="25"></booking-meta-item>
            </div>
        </div>
        <div class="flex w-[212px] shrink-0 flex-col gap-[10px]">
            <button type="button" class="btn btn-soft w-full" @click="$emit('details')"><?= GetMessage('BELVEB_BOOKING_DETAILS') ?></button>
            <button v-if="booking && booking.canCancel" type="button" class="btn btn-ghost h-[50px] w-full border-[#c3c2d3] bg-white text-[20px] leading-[20px] tracking-[-0.8px]" @click="$emit('cancel')"><?= GetMessage('BELVEB_BOOKING_CANCEL_MEETING') ?></button>
            <button v-if="booking && booking.canCancel && booking.repeat && booking.repeat.rule !== 'none'" type="button" class="btn btn-ghost h-[50px] w-full border-[#c3c2d3] bg-white text-[20px] leading-[20px] tracking-[-0.8px]" @click="$emit('cancel-series')"><?= GetMessage('BELVEB_BOOKING_CANCEL_SERIES') ?></button>
        </div>
    </div>
</article>
<article v-else class="card flex items-center gap-[45px] border-2 border-border pt-[26px] pr-[21px] pb-[29px] pl-[31px]">
    <div class="h-[290px] w-[403px] shrink-0">
        <ui-photoswipe v-if="room.image">
            <a class="block size-full cursor-pointer" :href="room.image" :data-pswp-width="slideWidth" :data-pswp-height="slideHeight" :aria-label="room.title">
                <img class="h-[290px] w-[403px] rounded-[16px] object-cover" :src="room.image" width="403" height="290" :alt="room.title">
            </a>
        </ui-photoswipe>
        <img v-else class="h-[290px] w-[403px] rounded-[16px] object-cover" :src="room.image" width="403" height="290" :alt="room.title">
    </div>
    <div class="flex min-w-0 flex-1 flex-col gap-6">
        <div class="flex w-full flex-col gap-px">
            <div class="flex items-center justify-between gap-4">
                <p class="min-w-0 text-[20px] font-medium leading-[28px] text-muted">{{ room.label }}</p>
                <booking-status-badge v-if="badge" data-testid="booking-room-availability" class="shrink-0 !h-[35px] !px-[22px] !text-[15px] !leading-[22px]" :status="badge"></booking-status-badge>
            </div>
            <h3 class="text-[25px] font-bold leading-[32px] text-foreground">{{ room.title }}</h3>
        </div>
        <ul class="flex max-w-[555px] flex-wrap gap-x-[10px] gap-y-[15px]">
            <booking-amenity-tag v-for="amenity in room.amenities" :key="amenity.name" :amenity="amenity"></booking-amenity-tag>
        </ul>
        <div class="flex flex-col gap-6">
            <span class="h-px w-full bg-border"></span>
            <div class="flex w-full items-center justify-between gap-4">
                <booking-meta-item :icon="assets.person" :text="room.capacityLabel" width="25" height="25"></booking-meta-item>
                <booking-meta-item :icon="assets.building" :text="room.floorLabel" width="25" height="25"></booking-meta-item>
                <a v-if="variant === 'list'" class="btn btn-primary w-[212px] shrink-0" :href="room.detailUrl"><?= GetMessage('BELVEB_BOOKING_BOOK') ?></a>
                <button v-if="variant === 'detail'" type="button" class="btn btn-primary w-[212px] shrink-0" @click="$emit('book')"><?= GetMessage('BELVEB_BOOKING_BOOK') ?></button>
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
        availability: {type: String, default: 'available'},
    },
    computed: {
        badge: function () {
            if (this.variant === 'detail') {
                return this.availability;
            }
            return '';
        },
        // shortcut: card size when the file record has no dimensions, upgrade when those files store a real size
        slideWidth: function () {
            return this.room.imageWidth > 0 ? this.room.imageWidth : 403;
        },
        slideHeight: function () {
            return this.room.imageHeight > 0 ? this.room.imageHeight : 290;
        },
    },
    template: '#booking-room-card',
});
</script>
