<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-room-detail">
<div v-if="payload.found" class="mt-6 flex w-full flex-col">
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
    <ui-modal v-if="modal" panel-class="w-full max-w-[640px]" labelled-by="booking-confirm-heading" initial-focus="#booking-confirm-title" @close="modal = null">
        <booking-confirm
            :draft="modalView"
            @close="modal = null"
            @title="onTitle"
            @description="onDescription"
            @repeat="onRepeat"
            @add="onAdd"
            @remove="onRemove"
            @submit="submit"
        ></booking-confirm>
    </ui-modal>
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
            hidden: {},
            refreshedAt: this.payload.clock.time,
            loading: false,
            saving: false,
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
            return new Promise(function (resolve) {
                BX.Booking.action('timeline', {
                    code: self.room.code(),
                    date: date,
                }).then(function (response) {
                    if (token !== self.fetchToken) {
                        resolve(false);
                        return;
                    }
                    var bookings = response && response.status === 'success' && response.data
                        ? response.data.bookings
                        : null;
                    if (!Array.isArray(bookings)) {
                        self.loading = false;
                        resolve(false);
                        return;
                    }
                    self.replaceDay(bookings);
                    self.refreshedAt = self.clockLabel();
                    self.loading = false;
                    resolve(true);
                }, function () {
                    if (token === self.fetchToken) {
                        self.loading = false;
                    }
                    resolve(false);
                });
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
                BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_TIME_BUSY'));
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
                BX.BelvebToast.show('error', result.view().message);
                return;
            }
            this.modal = draft;
        },
        submit: function () {
            if (!this.modal || this.saving) {
                return;
            }
            var result = this.modal.confirm();
            if (!result.accepted() && result.code() !== 'TIME_BUSY') {
                BX.BelvebToast.show('error', result.view().message);
                return;
            }
            var self = this;
            this.saving = true;
            this.fetchDay().then(function (fresh) {
                if (!self.modal) {
                    self.saving = false;
                    return;
                }
                if (!fresh) {
                    self.saving = false;
                    BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_ACTION_FAILED'));
                    return;
                }
                self.modal = self.modal.copy({
                    timeline: self.model.timelineFor(self.room, self.day, 0),
                });
                var checked = self.modal.confirm();
                if (!checked.accepted()) {
                    self.saving = false;
                    BX.BelvebToast.show(
                        'error',
                        checked.code() === 'TIME_BUSY'
                            ? BX.message('BELVEB_BOOKING_TIME_BUSY')
                            : checked.view().message
                    );
                    return;
                }
                var booking = checked.booking();
                BX.Booking.action('add', BX.Booking.bookingFields(booking)).then(function (response) {
                    self.saving = false;
                    var rows = (response.data && response.data.bookings) || [];
                    if (!rows.length) {
                        BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_ACTION_FAILED'));
                        return;
                    }
                    rows.forEach(function (row) {
                        self.keep(row);
                    });
                    var message = (response.data && response.data.message)
                        || String(BX.message('BELVEB_BOOKING_BOOKED') || '')
                            .replace('#FROM#', booking.range().start().text())
                            .replace('#TO#', booking.range().end().text());
                    BX.BelvebToast.show('success', message);
                    self.modal = null;
                }, function (response) {
                    self.saving = false;
                    BX.BelvebToast.show('error', BX.Booking.actionError(response));
                });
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
                BX.BelvebToast.show('success', BX.message('BELVEB_BOOKING_CANCELLED_TOAST'));
                self.fetchDay();
            }, function (response) {
                BX.BelvebToast.show('error', BX.Booking.actionError(response));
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
        onAdd: function (row) {
            var person = this.person(row);
            if (!person) {
                return;
            }
            this.modal = this.modal.withParticipants(this.modal.draftParticipants.with(person));
        },
        onRemove: function (row) {
            var person = this.person(row);
            if (!person) {
                return;
            }
            this.modal = this.modal.withParticipants(this.modal.draftParticipants.without(person));
        },
        person: function (row) {
            if (!row || !row.id || !row.name) {
                return null;
            }

            return new BX.Booking.Domain.Person(Number(row.id), row.name);
        },
    },
    template: '#booking-room-detail',
});
</script>
