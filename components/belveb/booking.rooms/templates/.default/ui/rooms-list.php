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
        :grid="payload.grid"
        :clock="payload.clock"
        @date="onDate"
        @range="onRange"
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
    data: function () {
        var model = new BX.Belveb.Booking.Domain.ViewMapper().capture(this.payload);
        return {
            model: model,
            filter: model.filter,
            applied: false,
            serverRooms: null,
        };
    },
    computed: {
        filterView: function () {
            return this.filter.view();
        },
        rooms: function () {
            if (this.applied && this.serverRooms) {
                return this.serverRooms;
            }
            if (!this.applied) {
                return this.model.rooms.map(function (room) {
                    return room.view();
                });
            }
            var filter = this.filter;
            var model = this.model;
            return this.model.rooms.filter(function (room) {
                return filter.matches(room, model.timelineFor(room, filter.date()));
            }).map(function (room) {
                return room.view();
            });
        },
    },
    methods: {
        replace: function (next) {
            this.filter = next;
        },
        onDate: function (date) {
            this.replace(this.filter.withDate(new BX.Belveb.Booking.Domain.CalendarDate(date)));
        },
        onRange: function (from, to) {
            var Domain = BX.Belveb.Booking.Domain;
            this.replace(this.filter.withRange(new Domain.TimeRange(new Domain.MinuteOfDay(from), new Domain.MinuteOfDay(to))));
        },
        onParticipants: function (count) {
            this.replace(this.filter.withParticipants(count));
        },
        onFloor: function (floor) {
            this.replace(this.filter.withFloor(floor));
            this.reload();
        },
        onType: function (type) {
            this.replace(this.filter.withType(type));
            this.reload();
        },
        onSearch: function () {
            this.reload();
        },
        onReset: function () {
            this.filter = this.model.filter;
            this.applied = false;
            this.serverRooms = null;
        },
        reload: function () {
            var self = this;
            var filter = this.filter.view();
            this.applied = true;
            BX.Belveb.Booking.action('room.list', {
                date: filter.date,
                timeFrom: filter.timeFrom,
                timeTo: filter.timeTo,
                participants: filter.participants,
                floor: filter.floor,
                type: filter.type,
            }).then(function (response) {
                self.serverRooms = response.data.rooms || [];
            });
        },
    },
    template: '#belveb-booking-rooms-list',
});
</script>
