<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-rooms-list">
<div class="flex w-full flex-col">
    <flutter-tabs :active="payload.page" :tabs="[{id: 'rooms', href: payload.urls.rooms, label: '<?= CUtil::JSEscape((string) GetMessage('BELVEB_BOOKING_TAB_ROOMS')) ?>'}, {id: 'my', href: payload.urls.my, label: '<?= CUtil::JSEscape((string) GetMessage('BELVEB_BOOKING_TAB_MINE')) ?>'}]"></flutter-tabs>
    <booking-search-bar
        :filter="filterView"
        :options="payload.filterOptions"
        :assets="payload.assets"
        :grid="payload.grid"
        :clock="payload.clock"
        @date="onDate"
        @range="onRange"
        @participants="onParticipants"
        @search="onSearch"
    ></booking-search-bar>
    <booking-filter-chips
        :filter="filterView"
        :options="payload.filterOptions"
        :assets="payload.assets"
        @floor="onFloor"
        @type="onType"
        @reset="onReset"
    ></booking-filter-chips>
    <h2 class="mt-12 text-[30px] font-bold leading-[43px] text-foreground"><?= GetMessage('BELVEB_BOOKING_AVAILABLE_ROOMS') ?></h2>
    <div v-if="loading" class="mt-[31px] flex min-h-[120px] items-center justify-center" role="status" aria-live="polite" aria-label="<?= GetMessage('BELVEB_BOOKING_LOADING') ?>">
        <ui-loader></ui-loader>
    </div>
    <p v-if="!loading && error" class="mt-8 text-[15px] text-[#e25b5b]">{{ error }}</p>
    <p v-if="!loading && visible.length === 0" class="mt-8 text-[15px] text-muted"><?= GetMessage('BELVEB_BOOKING_NO_ROOMS') ?></p>
    <ul v-if="!loading" class="mt-[31px] flex flex-col gap-[25px]">
        <li v-for="room in visible" :key="room.code">
            <booking-room-card :room="room" variant="list" :assets="payload.assets"></booking-room-card>
        </li>
    </ul>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-rooms-list', {
    props: {
        payload: {type: Object, required: true},
    },
    data: function () {
        return {
            loaded: this.payload.rooms.slice(),
            filter: Object.assign({}, this.payload.filter),
            initialRooms: this.payload.rooms.slice(),
            initialFilter: Object.assign({}, this.payload.filter),
            error: '',
            loading: false,
            ticket: 0,
            timer: 0,
        };
    },
    beforeUnmount: function () {
        clearTimeout(this.timer);
    },
    computed: {
        filterView: function () {
            return this.filter;
        },
        visible: function () {
            var floor = String(this.filter.floor || '');
            var type = String(this.filter.type || '');
            return this.loaded.filter(function (room) {
                if (floor !== '' && String(room.floor) !== floor) {
                    return false;
                }
                if (type !== '' && String(room.type) !== type) {
                    return false;
                }
                return true;
            });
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
            if (String(floor) === String(this.filter.floor || '')) {
                return;
            }
            this.patch({floor: floor});
            var reveal = this.hold();
            reveal();
        },
        onType: function (type) {
            if (String(type) === String(this.filter.type || '')) {
                return;
            }
            this.patch({type: type});
            var reveal = this.hold();
            reveal();
        },
        onSearch: function () {
            var filter = this.filter;
            if (!filter.date || !filter.timeFrom || !filter.timeTo || !filter.participants) {
                return;
            }
            this.reload();
        },
        onReset: function () {
            this.loaded = this.initialRooms.slice();
            this.filter = Object.assign({}, this.initialFilter);
            this.error = '';
            var reveal = this.hold();
            reveal();
        },
        hold: function () {
            var self = this;
            var ticket = ++this.ticket;
            var started = Date.now();
            this.loading = true;
            clearTimeout(this.timer);
            return function (apply) {
                if (ticket !== self.ticket) {
                    return;
                }
                var wait = Math.max(0, 600 - (Date.now() - started));
                self.timer = setTimeout(function () {
                    if (ticket !== self.ticket) {
                        return;
                    }
                    if (apply) {
                        apply();
                    }
                    self.loading = false;
                }, wait);
            };
        },
        reload: function () {
            var self = this;
            var filter = this.filter;
            var finish = this.hold();
            BX.ajax.runComponentAction('belveb:booking.rooms', 'list', {
                mode: 'class',
                signedParameters: this.payload.signedParameters,
                data: {
                    date: filter.date,
                    timeFrom: filter.timeFrom,
                    timeTo: filter.timeTo,
                    participants: filter.participants,
                },
            }).then(function (response) {
                finish(function () {
                    if (!response || response.status === 'error') {
                        self.fail(response);
                        return;
                    }
                    var data = response.data;
                    if (data && data.rooms) {
                        self.error = '';
                        self.loaded = data.rooms;
                    }
                });
            }, function (response) {
                finish(function () {
                    self.fail(response);
                });
            });
        },
        fail: function (response) {
            var errors = response && response.errors;
            var first = errors && errors[0];
            this.error = first && first.message ? first.message : '';
        },
    },
    template: '#booking-rooms-list',
});
</script>
