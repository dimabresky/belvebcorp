<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-room-detail">
<div v-if="payload.found" class="mt-12 flex w-full flex-col">
    <booking-room-card :room="room.view()" variant="detail" :assets="payload.assets" :available="available" @book="scrollToTime"></booking-room-card>
    <section ref="time" class="mt-12">
        <booking-time-picker
            :clock="payload.clock"
            :selected="day.text()"
            :horizon-days="payload.rules.horizonDays"
            :assets="payload.assets"
            :slots="slots"
            :now="timeline.view().now"
            :grid="room.grid().view()"
            :updated-at="refreshedAt"
            :time-from="range.start().text()"
            :time-to="range.end().text()"
            :durations="payload.filterOptions.durations"
            :disabled="!available"
            @day="onDay"
            @select="onSelect"
            @duration="onDuration"
            @submit="openConfirm"
        ></booking-time-picker>
    </section>
    <booking-day-table :rows="rows" :date-label="day.text()" @cancel="cancel"></booking-day-table>
    <booking-modal
        v-if="modal"
        mode="confirm"
        :draft="modalView"
        :people="payload.people"
        :grid="room.grid().view()"
        @close="modal = null"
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
    ></booking-modal>
    <booking-toast v-if="toast" :kind="toast.kind" :text="toast.text"></booking-toast>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-room-detail', {
    props: {
        payload: {type: Object, required: true},
    },
    data: function () {
        var Domain = BX.Booking.Domain;
        var model = new Domain.ViewMapper().capture(this.payload);
        var room = model.roomByCode(this.payload.room.code);
        var day = new Domain.CalendarDate(this.payload.day);
        var range = new Domain.TimeRange(new Domain.MinuteOfDay('13:00'), new Domain.MinuteOfDay('14:00'));
        return {
            model: model,
            room: room,
            day: day,
            range: range,
            modal: null,
            toast: null,
            hidden: {},
            refreshedAt: this.payload.clock.time,
            loading: false,
            fetchToken: 0,
        };
    },
    computed: {
        timeline: function () {
            return this.model.timelineFor(this.room, this.day, 0);
        },
        slots: function () {
            return this.timeline.painted(this.range).map(function (slot) {
                return slot.view();
            });
        },
        available: function () {
            return this.timeline.accepts(this.range);
        },
        rows: function () {
            var self = this;
            return this.model.bookings.filter(function (booking) {
                return booking.occupies()
                    && booking.room().code() === self.room.code()
                    && booking.date().text() === self.day.text()
                    && !self.hidden[booking.id()];
            }).map(function (booking) {
                var row = booking.view(self.model.user, self.model.clock);
                row.own = booking.organizer().same(self.model.user);
                row.canCancel = row.own && row.canCancel;
                return row;
            });
        },
        modalView: function () {
            if (!this.modal) {
                return null;
            }
            return this.modal.view();
        },
    },
    mounted: function () {
        var seconds = Number(this.payload.refreshSeconds) || 10;
        var self = this;
        this.timer = setInterval(function () {
            self.reload();
        }, seconds * 1000);
    },
    beforeUnmount: function () {
        clearInterval(this.timer);
    },
    methods: {
        onDay: function (date) {
            this.day = new BX.Booking.Domain.CalendarDate(date);
            this.fetchDay();
        },
        reload: function () {
            if (this.loading) {
                return;
            }
            this.fetchDay();
        },
        fetchDay: function () {
            var token = this.fetchToken + 1;
            this.fetchToken = token;
            this.loading = true;
            var self = this;
            var date = this.day.text();
            BX.Booking.action('timeline', {
                code: this.room.code(),
                date: date,
            }).then(function (response) {
                if (token !== self.fetchToken) {
                    return;
                }
                var bookings = response && response.status === 'success' && response.data
                    ? response.data.bookings
                    : null;
                if (!Array.isArray(bookings)) {
                    self.loading = false;
                    return;
                }
                self.replaceDay(bookings);
                self.refreshedAt = self.clockLabel();
                self.loading = false;
            }, function () {
                if (token === self.fetchToken) {
                    self.loading = false;
                }
            });
        },
        clockLabel: function () {
            var now = new Date();
            return String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
        },
        keep: function (row) {
            var stored = new BX.Booking.Domain.ViewMapper().booking(row, this.model.rooms, this.model.people);
            var index = this.model.bookings.findIndex(function (item) {
                return item.id() === stored.id();
            });
            if (index >= 0) {
                this.model.bookings.splice(index, 1, stored);
                return;
            }
            this.model.bookings.push(stored);
        },
        replaceDay: function (rows) {
            var self = this;
            this.model.bookings = this.model.bookings.filter(function (booking) {
                return booking.room().code() !== self.room.code() || booking.date().text() !== self.day.text();
            });
            rows.forEach(function (row) {
                self.keep(row);
            });
        },
        onSelect: function (from, to) {
            var Domain = BX.Booking.Domain;
            if (from === to) {
                return;
            }
            var start = from < to ? from : to;
            var end = from < to ? to : from;
            try {
                this.range = new Domain.TimeRange(new Domain.MinuteOfDay(start), new Domain.MinuteOfDay(end));
            } catch (error) {
                return;
            }
        },
        onDuration: function (minutes) {
            try {
                this.range = this.range.withDuration(minutes);
            } catch (error) {
                this.toast = {kind: 'error', text: BX.message('BELVEB_BOOKING_TIME_BUSY')};
            }
        },
        scrollToTime: function () {
            this.$refs.time.scrollIntoView({behavior: 'smooth', block: 'start'});
        },
        openConfirm: function () {
            var Domain = BX.Booking.Domain;
            var draft = new Domain.BookingDraft(
                this.room,
                this.model.user,
                this.day,
                this.range,
                '',
                '',
                new Domain.ParticipantList([this.model.user]),
                new Domain.SeriesRule('none', this.day, Domain.rules.horizonDays),
                this.timeline,
                this.model.clock,
                new Domain.NoBooking()
            );
            var result = draft.confirm();
            if (!result.accepted() && result.code() !== 'TITLE_REQUIRED') {
                this.toast = {kind: 'error', text: result.view().message};
                return;
            }
            this.modal = draft;
        },
        submit: function () {
            var result = this.modal.confirm();
            if (!result.accepted()) {
                this.toast = {kind: 'error', text: result.view().message};
                return;
            }
            var booking = result.booking();
            var self = this;
            BX.Booking.action('add', BX.Booking.bookingFields(booking)).then(function (response) {
                var rows = (response.data && response.data.bookings) || [];
                if (!rows.length) {
                    self.toast = {kind: 'error', text: BX.message('BELVEB_BOOKING_ACTION_FAILED')};
                    return;
                }
                rows.forEach(function (row) {
                    self.keep(row);
                });
                self.toast = {kind: 'success', text: (response.data && response.data.message) || BX.message('BELVEB_BOOKING_BOOKED')};
                self.modal = null;
            }, function (response) {
                self.toast = {kind: 'error', text: BX.Booking.actionError(response)};
            });
        },
        cancel: function (id) {
            var booking = this.model.bookings.find(function (item) {
                return item.id() === id;
            });
            if (!booking || !booking.organizer().same(this.model.user) || !booking.canCancel(this.model.user, this.model.clock)) {
                return;
            }
            var self = this;
            BX.Booking.action('cancel', {id: id}).then(function () {
                self.hidden[id] = true;
                self.toast = {kind: 'success', text: BX.message('BELVEB_BOOKING_CANCELLED_TOAST')};
                self.fetchDay();
            }, function (response) {
                self.toast = {kind: 'error', text: BX.Booking.actionError(response)};
            });
        },
        onTitle: function (title) {
            this.modal = this.modal.withTitle(title);
        },
        onDescription: function (description) {
            this.modal = this.modal.withDescription(description);
        },
        onRepeat: function (rule) {
            this.modal = this.modal.withSeries(new BX.Booking.Domain.SeriesRule(rule, this.day, BX.Booking.Domain.rules.horizonDays));
        },
        onAdd: function (id) {
            var person = this.model.people.find(function (item) {
                return item.id() === id;
            });
            this.modal = this.modal.withParticipants(this.modal.draftParticipants.with(person));
        },
        onRemove: function (id) {
            var person = this.model.people.find(function (item) {
                return item.id() === id;
            });
            this.modal = this.modal.withParticipants(this.modal.draftParticipants.without(person));
        },
        onSpan: function (from, to) {
            this.onSelect(from, to);
            this.modal = this.modal.withRange(this.range);
        },
        onDate: function (text) {
            var Domain = BX.Booking.Domain;
            var date;
            try {
                date = new Domain.CalendarDate(text);
            } catch (error) {
                return;
            }
            this.day = date;
            this.modal = this.modal.withDate(date, this.model.timelineFor(this.room, date, 0));
        },
        onFrom: function (text) {
            this.onEdge(text, true);
        },
        onTo: function (text) {
            this.onEdge(text, false);
        },
        onEdge: function (text, isStart) {
            var Domain = BX.Booking.Domain;
            var next;
            try {
                var minute = new Domain.MinuteOfDay(text);
                next = isStart
                    ? new Domain.TimeRange(minute, this.range.end())
                    : new Domain.TimeRange(this.range.start(), minute);
            } catch (error) {
                return;
            }
            this.range = next;
            this.modal = this.modal.withRange(next);
        },
    },
    template: '#booking-room-detail',
});
</script>
