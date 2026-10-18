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
function useRooms(props) {
    var vue = BX.Vue3;
    var Domain = BX.Belveb.Booking.Domain;
    var model = new Domain.ViewMapper().capture(props.payload);
    var filter = vue.ref(model.filter);
    var applied = vue.ref(false);
    var serverRooms = vue.ref(null);

    function replace(next) {
        filter.value = next;
    }

    function reload() {
        var query = filter.value.view();
        applied.value = true;
        BX.Belveb.Booking.action('room.list', {
            date: query.date,
            timeFrom: query.timeFrom,
            timeTo: query.timeTo,
            participants: query.participants,
            floor: query.floor,
            type: query.type,
        }).then(function (response) {
            serverRooms.value = response.data.rooms || [];
        });
    }

    return {
        filter: filter,
        filterView: vue.computed(function () {
            return filter.value.view();
        }),
        rooms: vue.computed(function () {
            if (applied.value && serverRooms.value) {
                return serverRooms.value;
            }
            if (!applied.value) {
                return model.rooms.map(function (room) {
                    return room.view();
                });
            }

            return model.rooms.filter(function (room) {
                return filter.value.matches(room, model.timelineFor(room, filter.value.date()));
            }).map(function (room) {
                return room.view();
            });
        }),
        onDate: function (date) {
            replace(filter.value.withDate(new Domain.CalendarDate(date)));
        },
        onDuration: function (minutes) {
            replace(filter.value.withRange(filter.value.range().withDuration(minutes)));
        },
        onParticipants: function (count) {
            replace(filter.value.withParticipants(count));
        },
        onFloor: function (floor) {
            replace(filter.value.withFloor(floor));
            reload();
        },
        onType: function (type) {
            replace(filter.value.withType(type));
            reload();
        },
        onSearch: reload,
        onReset: function () {
            filter.value = model.filter;
            applied.value = false;
            serverRooms.value = null;
        },
    };
};
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-rooms-list', {
    props: {
        payload: {type: Object, required: true},
    },
    setup: function (props) {
        return useRooms(props);
    },
    template: '#belveb-booking-rooms-list',
});
</script>
