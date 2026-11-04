<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-booking-my-bookings">
<div class="flex w-full flex-col">
    <flutter-tabs :active="payload.page" :tabs="[{id: 'rooms', href: payload.urls.rooms, label: <?= \Bitrix\Main\Web\Json::encode((string) GetMessage('BELVEB_BOOKING_TAB_ROOMS')) ?>}, {id: 'my', href: payload.urls.my, label: <?= \Bitrix\Main\Web\Json::encode((string) GetMessage('BELVEB_BOOKING_TAB_MINE')) ?>}]"></flutter-tabs>
    <belveb-booking-search-bar :filter="filterView" :options="payload.filterOptions" :assets="payload.assets" :grid="payload.grid" :clock="payload.clock" @date="(date) => replaceFilter(filter.withDate(new BX.Belveb.Booking.Domain.CalendarDate(date)))" @range="onRange" @participants="(count) => replaceFilter(filter.withParticipants(count))"></belveb-booking-search-bar>
    <belveb-booking-filter-chips :filter="filterView" :options="payload.filterOptions" :assets="payload.assets" @floor="(floor) => replaceFilter(filter.withFloor(floor))" @type="(type) => replaceFilter(filter.withType(type))" @reset="filter = model.filter"></belveb-booking-filter-chips>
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
            <button type="button" class="flex w-full items-center gap-3 text-left" @click="openId = openId === row.id ? 0 : row.id">
                <img class="shrink-0" :src="payload.assets.chevronSm" width="20" height="20" alt="" :style="openId === row.id ? null : {transform: 'rotate(-90deg)'}">
                <span class="flex min-w-0 flex-1 flex-col gap-1">
                    <span class="text-[18pt] font-bold leading-[24pt] text-foreground">{{ row.room.label }}</span>
                    <span class="text-[15pt] leading-[20pt] text-foreground">{{ row.room.title }}</span>
                    <span class="text-[15pt] leading-[20pt] text-muted">{{ row.dateLabel }} · {{ row.timeLabel }} · {{ row.room.floorLabel }} · {{ row.participantsLabel }}</span>
                </span>
                <belveb-booking-status-badge class="shrink-0" :status="row.status" :large="true"></belveb-booking-status-badge>
            </button>
            <div v-if="openId === row.id" class="mt-4 flex flex-col gap-3 pl-8 text-[15pt] leading-[20pt] text-foreground">
                <p class="font-bold">{{ row.title }}</p>
                <p>{{ row.dateLabel }}, {{ row.timeLabel }}</p>
                <p v-if="row.description" :class="descOpen === row.id ? '' : 'line-clamp-3'">{{ row.description }}</p>
                <!-- shortcut: 140 chars, not measured lines; switch if the clamp and the button disagree -->
                <button v-if="row.description && row.description.length > 140 && descOpen !== row.id" type="button" class="w-fit text-left text-primary" @click="descOpen = row.id"><?= GetMessage('BELVEB_BOOKING_MORE') ?></button>
                <button v-if="descOpen === row.id" type="button" class="w-fit text-left text-primary" @click="descOpen = 0"><?= GetMessage('BELVEB_BOOKING_LESS') ?></button>
                <p><?= GetMessage('BELVEB_BOOKING_REPEAT_LINE', ['#LABEL#' => '']) ?>{{ row.repeatLabel }}</p>
                <p><?= GetMessage('BELVEB_BOOKING_ORGANIZER') ?>: {{ row.organizer.name }}</p>
                <p><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS_LINE', ['#NAMES#' => '']) ?>{{ names(row) }}</p>
                <button type="button" class="btn btn-primary w-fit gap-2" @click="rebook(row.id)">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="2"></rect>
                        <path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                    </svg>
                    <?= GetMessage('BELVEB_BOOKING_BOOK_AGAIN') ?>
                </button>
            </div>
        </li>
    </ul>
    <belveb-booking-pagination :page="page" :pages="pages" @change="(next) => page = next"></belveb-booking-pagination>
    <belveb-booking-modal
        v-if="modalView"
        :mode="modalView.mode"
        :draft="modalView.draft"
        :rooms="payload.rooms"
        :people="payload.people"
        :slots="modalView.slots"
        :grid="payload.grid"
        :notice="modalView.notice"
        :clock="payload.clock"
        :assets="payload.assets"
        :durations="payload.filterOptions.durations"
        :horizon-days="payload.rules.horizonDays"
        @close="modal = null"
        @title="onTitle"
        @description="onDescription"
        @span="onSpan"
        @duration="onDuration"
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
    data: function () {
        var model = new BX.Belveb.Booking.Domain.ViewMapper().capture(this.payload);
        return {
            model: model,
            filter: model.filter,
            page: payloadPage(this.payload),
            openId: 0,
            descOpen: 0,
            hidden: {},
            modal: null,
            toast: null,
        };
    },
    computed: {
        filterView: function () {
            return this.filter.view();
        },
        active: function () {
            var self = this;
            return this.model.bookings.filter(function (booking) {
                return !self.hidden[booking.id()]
                    && booking.status() === 'booked'
                    && !booking.isPast(self.model.clock)
                    && (booking.organizer().same(self.model.user) || booking.participants().has(self.model.user));
            }).map(function (booking) {
                return booking.view(self.model.user, self.model.clock);
            });
        },
        previous: function () {
            var self = this;
            return this.model.bookings.filter(function (booking) {
                return booking.status() === 'completed' || booking.status() === 'cancelled' || self.hidden[booking.id()];
            }).map(function (booking) {
                var row = booking.view(self.model.user, self.model.clock);
                if (self.hidden[booking.id()]) {
                    row.status = 'cancelled';
                    row.canCancel = false;
                }
                return row;
            });
        },
        pageRows: function () {
            var size = 3;
            var start = (this.page - 1) * size;
            return this.previous.slice(start, start + size);
        },
        pages: function () {
            return Math.max(1, Math.ceil(this.previous.length / 3));
        },
        modalView: function () {
            if (!this.modal) {
                return null;
            }
            return {
                mode: this.modal.mode,
                draft: this.modal.draft.view(),
                slots: this.modal.draft.range ? this.painted() : [],
                notice: this.modal.notice,
            };
        },
    },
    methods: {
        painted: function () {
            var draft = this.modal.draft;
            return draft.room ? this.model.timelineFor(draft.room(), draft.draftDate, draft.view().originId).painted(draft.range()).map(function (slot) {
                return slot.view();
            }) : [];
        },
        find: function (id) {
            return this.model.bookings.find(function (booking) {
                return booking.id() === id;
            });
        },
        replaceFilter: function (next) {
            this.filter = next;
        },
        onRange: function (from, to) {
            var Domain = BX.Belveb.Booking.Domain;
            this.replaceFilter(this.filter.withRange(new Domain.TimeRange(new Domain.MinuteOfDay(from), new Domain.MinuteOfDay(to))));
        },
        details: function (id) {
            var booking = this.find(id);
            var user = this.model.user;
            if (!booking || !(user.canManage || booking.organizer().same(user))) {
                this.toast = {kind: 'error', text: BX.message('BELVEB_BOOKING_EDIT_DENIED')};
                return;
            }
            var timeline = this.model.timelineFor(booking.room(), booking.date(), booking.id());
            this.modal = {
                mode: 'edit',
                notice: '',
                draft: this.draftFrom(booking, timeline, booking),
            };
        },
        rebook: function (id) {
            var booking = this.find(id);
            var day = this.model.clock.date().plusDays(1);
            var timeline = this.model.timelineFor(booking.room(), day, 0);
            this.modal = {
                mode: 'rebook',
                notice: BX.message('BELVEB_BOOKING_REBOOK_NOTICE').replace('#DATE#', booking.date().text()),
                draft: new BX.Belveb.Booking.Domain.BookingDraft(
                    booking.room(),
                    this.model.user,
                    day,
                    booking.range(),
                    booking.title(),
                    booking.description(),
                    booking.participants(),
                    booking.series(),
                    timeline,
                    this.model.clock,
                    new BX.Belveb.Booking.Domain.NoBooking()
                ),
            };
        },
        draftFrom: function (booking, timeline, origin) {
            return new BX.Belveb.Booking.Domain.BookingDraft(
                booking.room(),
                booking.organizer(),
                booking.date(),
                booking.range(),
                booking.title(),
                booking.description(),
                booking.participants(),
                booking.series(),
                timeline,
                this.model.clock,
                origin
            );
        },
        cancel: function (id) {
            var booking = this.find(id);
            if (!booking.canCancel(this.model.user, this.model.clock)) {
                this.toast = {kind: 'error', text: BX.message('BELVEB_BOOKING_CANCEL_DENIED')};
                return;
            }
            var self = this;
            BX.Belveb.Booking.action('booking.cancel', {id: id}).then(function () {
                self.hidden[id] = true;
                self.toast = {kind: 'success', text: BX.message('BELVEB_BOOKING_CANCELLED_TOAST')};
                BX.Belveb.Booking.action('booking.my');
            }, function (response) {
                self.toast = {kind: 'error', text: BX.Belveb.Booking.actionError(response)};
            });
        },
        patch: function (next) {
            this.modal = {mode: this.modal.mode, notice: this.modal.notice, draft: next};
        },
        onTitle: function (title) {
            this.patch(this.modal.draft.withTitle(title));
        },
        onDescription: function (description) {
            this.patch(this.modal.draft.withDescription(description));
        },
        onSpan: function (from, to) {
            var Domain = BX.Belveb.Booking.Domain;
            var start = from < to ? from : to;
            var end = from < to ? to : from;
            if (start === end) {
                return;
            }
            this.patch(this.modal.draft.withRange(new Domain.TimeRange(new Domain.MinuteOfDay(start), new Domain.MinuteOfDay(end))));
        },
        onDuration: function (minutes) {
            try {
                this.patch(this.modal.draft.withRange(this.modal.draft.range().withDuration(minutes)));
            } catch (error) {
                this.toast = {kind: 'error', text: BX.message('BELVEB_BOOKING_TIME_BUSY')};
            }
        },
        onDate: function (text) {
            var Domain = BX.Belveb.Booking.Domain;
            var date;
            try {
                date = new Domain.CalendarDate(text);
            } catch (error) {
                return;
            }
            var originId = this.modal.draft.view().originId;
            var timeline = this.model.timelineFor(this.modal.draft.room(), date, originId);
            this.patch(this.modal.draft.withDate(date, timeline));
        },
        onFrom: function (text) {
            this.onEdge(text, true);
        },
        onTo: function (text) {
            this.onEdge(text, false);
        },
        onEdge: function (text, isStart) {
            var Domain = BX.Belveb.Booking.Domain;
            var range = this.modal.draft.range();
            var next;
            try {
                var minute = new Domain.MinuteOfDay(text);
                next = isStart
                    ? new Domain.TimeRange(minute, range.end())
                    : new Domain.TimeRange(range.start(), minute);
            } catch (error) {
                return;
            }
            this.patch(this.modal.draft.withRange(next));
        },
        onRepeat: function (rule) {
            var Domain = BX.Belveb.Booking.Domain;
            this.patch(this.modal.draft.withSeries(new Domain.SeriesRule(rule, this.modal.draft.draftDate, Domain.rules.horizonDays)));
        },
        onAdd: function (id) {
            var person = this.model.people.find(function (item) {
                return item.id() === id;
            });
            this.patch(this.modal.draft.withParticipants(this.modal.draft.draftParticipants.with(person)));
        },
        onRemove: function (id) {
            var person = this.model.people.find(function (item) {
                return item.id() === id;
            });
            this.patch(this.modal.draft.withParticipants(this.modal.draft.draftParticipants.without(person)));
        },
        onRoom: function (code) {
            var room = this.model.roomByCode(code);
            var timeline = this.model.timelineFor(room, this.modal.draft.draftDate, 0);
            this.patch(this.modal.draft.withRoom(room, timeline));
        },
        submit: function () {
            var result = this.modal.draft.confirm();
            if (!result.accepted()) {
                this.toast = {kind: 'error', text: result.view().message};
                return;
            }
            var booking = result.booking();
            var fields = BX.Belveb.Booking.bookingFields(booking);
            var editing = this.modal.mode === 'edit';
            var originId = editing ? this.modal.draft.view().originId : 0;
            if (editing) {
                fields.originId = originId;
            }
            var action = editing ? 'booking.update' : 'booking.add';
            var self = this;
            BX.Belveb.Booking.action(action, fields).then(function (response) {
                var savedId = BX.Belveb.Booking.savedId(response);
                if (!savedId) {
                    self.toast = {kind: 'error', text: BX.message('BELVEB_BOOKING_ACTION_FAILED')};
                    return;
                }
                self.remember(booking, savedId);
                self.toast = {kind: 'success', text: (response.data && response.data.message) || result.view().message};
                self.modal = null;
                BX.Belveb.Booking.action('booking.my');
            }, function (response) {
                self.toast = {kind: 'error', text: BX.Belveb.Booking.actionError(response)};
            });
        },
        remember: function (booking, savedId) {
            var Domain = BX.Belveb.Booking.Domain;
            var stored = new Domain.Booking(
                savedId,
                booking.room(),
                booking.organizer(),
                booking.date(),
                booking.range(),
                booking.title(),
                booking.description(),
                booking.participants(),
                booking.status(),
                booking.series(),
                booking.sourceId()
            );
            var index = this.model.bookings.findIndex(function (item) {
                return item.id() === stored.id();
            });
            if (index >= 0) {
                this.model.bookings.splice(index, 1, stored);
                return;
            }
            this.model.bookings.push(stored);
        },
        names: function (row) {
            return row.participants.map(function (person) {
                return person.name;
            }).join(', ');
        },
        download: function () {
            var lines = [BX.message('BELVEB_BOOKING_CSV_HEADER')];
            this.previous.concat(this.active).forEach(function (row) {
                lines.push([
                    row.room.title,
                    row.date,
                    row.timeLabel,
                    row.title,
                    row.organizer.name,
                    row.participants.map(function (person) { return person.name; }).join('; '),
                    row.status,
                ].join(','));
            });
            var blob = new Blob([lines.join('\n')], {type: 'text/csv;charset=utf-8'});
            var link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'bookings.csv';
            link.click();
        },
    },
    template: '#belveb-booking-my-bookings',
});

function payloadPage(payload) {
    return payload.nav && payload.nav.page ? payload.nav.page : 1;
}
</script>
