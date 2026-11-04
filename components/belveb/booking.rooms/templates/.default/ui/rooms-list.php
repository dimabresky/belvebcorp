<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-booking-rooms-list">
<div class="flex w-full flex-col">
    <flutter-tabs :active="payload.page" :tabs="[{id: 'rooms', href: payload.urls.rooms, label: <?= \Bitrix\Main\Web\Json::encode((string) GetMessage('BELVEB_BOOKING_TAB_ROOMS')) ?>}, {id: 'my', href: payload.urls.my, label: <?= \Bitrix\Main\Web\Json::encode((string) GetMessage('BELVEB_BOOKING_TAB_MINE')) ?>}]"></flutter-tabs>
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
        return {
            rooms: this.payload.rooms.slice(),
            filter: Object.assign({}, this.payload.filter),
            initialRooms: this.payload.rooms.slice(),
            initialFilter: Object.assign({}, this.payload.filter),
        };
    },
    computed: {
        filterView: function () {
            return this.filter;
        },
    },
    methods: {
        patch: function (fields) {
            this.filter = Object.assign({}, this.filter, fields);
        },
        onDate: function (date) {
            this.patch({date: date});
        },
        onRange: function (from, to) {
            this.patch({timeFrom: from, timeTo: to, timeLabel: from + ' – ' + to});
        },
        onParticipants: function (count) {
            this.patch({participants: count});
        },
        onFloor: function (floor) {
            this.patch({floor: floor});
            this.reload();
        },
        onType: function (type) {
            this.patch({type: type});
            this.reload();
        },
        onSearch: function () {
            this.reload();
        },
        onReset: function () {
            this.rooms = this.initialRooms.slice();
            this.filter = Object.assign({}, this.initialFilter);
        },
        reload: function () {
            var self = this;
            var filter = this.filter;
            BX.ajax.runComponentAction('belveb:booking.rooms', 'list', {
                mode: 'class',
                signedParameters: this.payload.signedParameters,
                data: {
                    date: filter.date,
                    timeFrom: filter.timeFrom,
                    timeTo: filter.timeTo,
                    participants: filter.participants,
                    floor: filter.floor,
                    type: filter.type,
                },
            }).then(function (response) {
                var data = response && response.data;
                if (data && data.rooms) {
                    self.rooms = data.rooms;
                }
            });
        },
    },
    template: '#belveb-booking-rooms-list',
});
</script>
