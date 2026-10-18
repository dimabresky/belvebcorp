<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-booking-rooms-list">
<div class="flex w-full flex-col">
    <belveb-booking-tabs :page="payload.page" :urls="payload.urls"></belveb-booking-tabs>
    <belveb-booking-search-bar
        :filter="filterView"
        :options="payload.filterOptions"
        :assets="payload.assets"
        @date="onDate"
        @duration="onDuration"
        @participants="onParticipants"
        @search="onSearch"
    ></belveb-booking-search-bar>
    <belveb-booking-filter-chips
        :filter="filterView"
        :options="payload.filterOptions"
        :assets="payload.assets"
        @floor="onFloor"
        @type="onType"
        @reset="onReset"
    ></belveb-booking-filter-chips>
    <h2 class="mt-12 text-[30px] font-bold leading-[43px] text-foreground"><?= GetMessage('BELVEB_BOOKING_AVAILABLE_ROOMS') ?></h2>
    <p v-if="rooms.length === 0" class="mt-8 text-[15px] text-muted"><?= GetMessage('BELVEB_BOOKING_NO_ROOMS') ?></p>
    <ul class="mt-[31px] flex flex-col gap-[25px]">
        <li v-for="room in rooms" :key="room.code">
            <belveb-booking-room-card :room="room" variant="list" :assets="payload.assets"></belveb-booking-room-card>
        </li>
    </ul>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-rooms-list', {
    props: {
        payload: {type: Object, required: true},
    },
    setup: function (props) {
        return BX.Belveb.Booking.useRooms(props);
    },
    template: '#belveb-booking-rooms-list',
});
</script>
