<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-booking-room-detail">
<div v-if="payload.found" class="flex w-full flex-col">
    <belveb-booking-room-card :room="room.view()" variant="detail" :assets="payload.assets" :available="available" @book="scrollToTime"></belveb-booking-room-card>
    <section ref="time" class="mt-12">
        <h2 class="text-[30px] font-bold leading-[43px] text-foreground"><?= GetMessage('BELVEB_BOOKING_PICK_TIME') ?></h2>
        <div class="mt-6">
            <belveb-booking-day-picker :days="days" @change="onDay"></belveb-booking-day-picker>
        </div>
        <belveb-booking-timeline :slots="slots" :now="timeline.view().now" :grid="room.grid().view()" @select="onSelect"></belveb-booking-timeline>
        <p class="mt-3 text-[13px] text-muted"><?= GetMessage('BELVEB_BOOKING_UPDATED_AT') ?> {{ timeline.view().updatedAt }}</p>
        <belveb-booking-time-range
            :range-label="range.label()"
            :durations="payload.filterOptions.durations"
            :active-duration="duration"
            :disabled="!available"
            :nearest-found="nearestFound"
            @duration="onDuration"
            @nearest="onNearest"
            @submit="openConfirm"
        ></belveb-booking-time-range>
    </section>
    <belveb-booking-day-table :rows="rows" :date-label="day.text()" @cancel="cancel"></belveb-booking-day-table>
    <belveb-booking-modal
        v-if="modal"
        mode="confirm"
        :draft="modalView"
        :people="payload.people"
        :grid="room.grid().view()"
        @close="close"
        @title="onTitle"
        @description="onDescription"
        @repeat="onRepeat"
        @add="onAdd"
        @remove="onRemove"
        @span="onSpan"
        @date="onDate"
        @from="onFrom"
        @to="onTo"
        @submit="submit"
    ></belveb-booking-modal>
    <belveb-booking-toast v-if="toast" :kind="toast.kind" :text="toast.text"></belveb-booking-toast>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-room-detail', {
    props: {
        payload: {type: Object, required: true},
    },
    setup: function (props) {
        return BX.Belveb.Booking.useRoom(props);
    },
    template: '#belveb-booking-room-detail',
});
</script>
