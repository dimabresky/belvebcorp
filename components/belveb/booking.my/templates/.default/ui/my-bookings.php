<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-booking-my-bookings">
<div class="flex w-full flex-col">
    <belveb-booking-tabs :page="payload.page" :urls="payload.urls"></belveb-booking-tabs>
    <belveb-booking-search-bar :filter="filterView" :options="payload.filterOptions" :assets="payload.assets" @date="(date) => replaceFilter(filter.withDate(new BX.Belveb.Booking.Domain.CalendarDate(date)))" @duration="(minutes) => replaceFilter(filter.withRange(filter.range().withDuration(minutes)))" @participants="(count) => replaceFilter(filter.withParticipants(count))"></belveb-booking-search-bar>
    <belveb-booking-filter-chips :filter="filterView" :options="payload.filterOptions" :assets="payload.assets" @floor="(floor) => replaceFilter(filter.withFloor(floor))" @type="(type) => replaceFilter(filter.withType(type))" @reset="resetFilter"></belveb-booking-filter-chips>
    <ul class="mt-12 flex flex-col gap-[25px]">
        <li v-for="row in active" :key="row.id">
            <belveb-booking-room-card :room="row.room" :booking="row" variant="booked" :assets="payload.assets" @details="details(row.id)" @cancel="cancel(row.id)"></belveb-booking-room-card>
        </li>
    </ul>
    <div class="mt-12 flex items-center justify-between">
        <h2 class="text-[30px] font-bold leading-[43px] text-foreground"><?= GetMessage('BELVEB_BOOKING_PREVIOUS') ?></h2>
        <button type="button" class="btn btn-ghost" @click="download"><?= GetMessage('BELVEB_BOOKING_DOWNLOAD') ?></button>
    </div>
    <ul class="mt-6 flex flex-col gap-3">
        <li v-for="row in pageRows" :key="row.id" class="card border-border px-5 py-4">
            <button type="button" class="flex w-full items-center justify-between text-left" @click="toggle(row.id)">
                <span class="text-[18px] font-bold text-foreground">{{ row.title }}</span>
                <belveb-booking-status-badge :status="row.status"></belveb-booking-status-badge>
            </button>
            <div v-if="openId === row.id" class="mt-4 flex flex-col gap-3 text-[15px] text-foreground">
                <p>{{ row.dateLabel }}, {{ row.timeLabel }}</p>
                <p v-if="row.description">{{ row.description }}</p>
                <p><?= GetMessage('BELVEB_BOOKING_REPEAT_LINE', ['#LABEL#' => '']) ?>{{ row.repeatLabel }}</p>
                <p><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS_LINE', ['#NAMES#' => '']) ?>{{ names(row) }}</p>
                <button type="button" class="btn btn-primary w-fit" @click="rebook(row.id)"><?= GetMessage('BELVEB_BOOKING_BOOK_AGAIN') ?></button>
            </div>
        </li>
    </ul>
    <belveb-booking-pagination :page="page" :pages="pages" @change="setPage"></belveb-booking-pagination>
    <belveb-booking-modal
        v-if="modalView"
        :mode="modalView.mode"
        :draft="modalView.draft"
        :rooms="payload.rooms"
        :people="payload.people"
        :slots="modalView.slots"
        :grid="payload.grid"
        :notice="modalView.notice"
        @close="close"
        @title="onTitle"
        @description="onDescription"
        @span="onSpan"
        @date="onDate"
        @from="onFrom"
        @to="onTo"
        @repeat="onRepeat"
        @add="onAdd"
        @remove="onRemove"
        @room="onRoom"
        @submit="submit"
    ></belveb-booking-modal>
    <belveb-booking-toast v-if="toast" :kind="toast.kind" :text="toast.text"></belveb-booking-toast>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-my-bookings', {
    props: {
        payload: {type: Object, required: true},
    },
    setup: function (props) {
        return BX.Belveb.Booking.useMyBookings(props);
    },
    template: '#belveb-booking-my-bookings',
});
</script>
