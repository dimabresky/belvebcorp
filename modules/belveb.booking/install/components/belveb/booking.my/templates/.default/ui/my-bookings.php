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
function useMyBookings(props) {
    var vue = BX.Vue3;
    var Domain = BX.Belveb.Booking.Domain;
    var model = new Domain.ViewMapper().capture(props.payload);
    model.bookings = vue.reactive(model.bookings);
    var filter = vue.ref(model.filter);
    var page = vue.ref(props.payload.nav && props.payload.nav.page ? props.payload.nav.page : 1);
    var openId = vue.ref(0);
    var hidden = vue.reactive({});
    var modal = vue.ref(null);
    var toast = vue.ref(null);

    function find(id) {
        return model.bookings.find(function (booking) {
            return booking.id() === id;
        });
    }

    function patch(next) {
        modal.value = {mode: modal.value.mode, notice: modal.value.notice, draft: next};
    }

    function draftFrom(booking, timeline, origin) {
        return new Domain.BookingDraft(
            booking.room(),
            booking.organizer(),
            booking.date(),
            booking.range(),
            booking.title(),
            booking.description(),
            booking.participants(),
            booking.series(),
            timeline,
            model.clock,
            origin
        );
    }

    function painted() {
        var draft = modal.value.draft;
        if (!draft.room) {
            return [];
        }

        return model.timelineFor(draft.room(), draft.draftDate, draft.view().originId).painted(draft.range()).map(function (slot) {
            return slot.view();
        });
    }

    function onEdge(text, isStart) {
        var range = modal.value.draft.range();
        var next;
        try {
            var minute = new Domain.MinuteOfDay(text);
            next = isStart
                ? new Domain.TimeRange(minute, range.end())
                : new Domain.TimeRange(range.start(), minute);
        } catch (error) {
            return;
        }
        patch(modal.value.draft.withRange(next));
    }

    function remember(booking, savedId) {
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
        var index = model.bookings.findIndex(function (item) {
            return item.id() === stored.id();
        });
        if (index >= 0) {
            model.bookings.splice(index, 1, stored);
            return;
        }
        model.bookings.push(stored);
    }

    var previous = vue.computed(function () {
        return model.bookings.filter(function (booking) {
            return booking.status() === 'completed' || booking.status() === 'cancelled' || hidden[booking.id()];
        }).map(function (booking) {
            var row = booking.view(model.user, model.clock);
            if (hidden[booking.id()]) {
                row.status = 'cancelled';
                row.canCancel = false;
            }
            return row;
        });
    });

    var active = vue.computed(function () {
        return model.bookings.filter(function (booking) {
            return !hidden[booking.id()]
                && booking.status() === 'booked'
                && !booking.isPast(model.clock)
                && (booking.organizer().same(model.user) || booking.participants().has(model.user));
        }).map(function (booking) {
            return booking.view(model.user, model.clock);
        });
    });

    return {
        filter: filter,
        page: page,
        openId: openId,
        toast: toast,
        filterView: vue.computed(function () {
            return filter.value.view();
        }),
        active: active,
        pageRows: vue.computed(function () {
            var start = (page.value - 1) * 3;
            return previous.value.slice(start, start + 3);
        }),
        pages: vue.computed(function () {
            return Math.max(1, Math.ceil(previous.value.length / 3));
        }),
        modalView: vue.computed(function () {
            if (!modal.value) {
                return null;
            }
            return {
                mode: modal.value.mode,
                draft: modal.value.draft.view(),
                slots: modal.value.draft.range ? painted() : [],
                notice: modal.value.notice,
            };
        }),
        replaceFilter: function (next) {
            filter.value = next;
        },
        resetFilter: function () {
            filter.value = model.filter;
        },
        setPage: function (next) {
            page.value = next;
        },
        toggle: function (id) {
            openId.value = openId.value === id ? 0 : id;
        },
        close: function () {
            modal.value = null;
        },
        details: function (id) {
            var booking = find(id);
            if (!booking || !(model.user.canManage || booking.organizer().same(model.user))) {
                toast.value = {kind: 'error', text: BX.message('BELVEB_BOOKING_EDIT_DENIED')};
                return;
            }
            modal.value = {
                mode: 'edit',
                notice: '',
                draft: draftFrom(booking, model.timelineFor(booking.room(), booking.date(), booking.id()), booking),
            };
        },
        rebook: function (id) {
            var booking = find(id);
            var day = model.clock.date().plusDays(1);
            modal.value = {
                mode: 'rebook',
                notice: BX.message('BELVEB_BOOKING_REBOOK_NOTICE').replace('#DATE#', booking.date().text()),
                draft: new Domain.BookingDraft(
                    booking.room(),
                    model.user,
                    day,
                    booking.range(),
                    booking.title(),
                    booking.description(),
                    booking.participants(),
                    booking.series(),
                    model.timelineFor(booking.room(), day, 0),
                    model.clock,
                    new Domain.NoBooking()
                ),
            };
        },
        cancel: function (id) {
            var booking = find(id);
            if (!booking.canCancel(model.user, model.clock)) {
                toast.value = {kind: 'error', text: BX.message('BELVEB_BOOKING_CANCEL_DENIED')};
                return;
            }
            BX.Belveb.Booking.action('booking.cancel', {id: id}).then(function () {
                hidden[id] = true;
                toast.value = {kind: 'success', text: BX.message('BELVEB_BOOKING_CANCELLED_TOAST')};
                BX.Belveb.Booking.action('booking.my');
            }, function (response) {
                toast.value = {kind: 'error', text: BX.Belveb.Booking.actionError(response)};
            });
        },
        onTitle: function (title) {
            patch(modal.value.draft.withTitle(title));
        },
        onDescription: function (description) {
            patch(modal.value.draft.withDescription(description));
        },
        onSpan: function (from, to) {
            var start = from < to ? from : to;
            var end = from < to ? to : from;
            if (start === end) {
                return;
            }
            patch(modal.value.draft.withRange(new Domain.TimeRange(new Domain.MinuteOfDay(start), new Domain.MinuteOfDay(end))));
        },
        onDate: function (text) {
            var date;
            try {
                date = new Domain.CalendarDate(text);
            } catch (error) {
                return;
            }
            var originId = modal.value.draft.view().originId;
            patch(modal.value.draft.withDate(date, model.timelineFor(modal.value.draft.room(), date, originId)));
        },
        onFrom: function (text) {
            onEdge(text, true);
        },
        onTo: function (text) {
            onEdge(text, false);
        },
        onRepeat: function (rule) {
            patch(modal.value.draft.withSeries(new Domain.SeriesRule(rule, modal.value.draft.draftDate, Domain.rules.horizonDays)));
        },
        onAdd: function (id) {
            var person = model.people.find(function (item) {
                return item.id() === id;
            });
            patch(modal.value.draft.withParticipants(modal.value.draft.draftParticipants.with(person)));
        },
        onRemove: function (id) {
            var person = model.people.find(function (item) {
                return item.id() === id;
            });
            patch(modal.value.draft.withParticipants(modal.value.draft.draftParticipants.without(person)));
        },
        onRoom: function (code) {
            var room = model.roomByCode(code);
            patch(modal.value.draft.withRoom(room, model.timelineFor(room, modal.value.draft.draftDate, 0)));
        },
        submit: function () {
            var result = modal.value.draft.confirm();
            if (!result.accepted()) {
                toast.value = {kind: 'error', text: result.view().message};
                return;
            }
            var booking = result.booking();
            var fields = BX.Belveb.Booking.bookingFields(booking);
            var editing = modal.value.mode === 'edit';
            if (editing) {
                fields.originId = modal.value.draft.view().originId;
            }
            BX.Belveb.Booking.action(editing ? 'booking.update' : 'booking.add', fields).then(function (response) {
                var savedId = BX.Belveb.Booking.savedId(response);
                if (!savedId) {
                    toast.value = {kind: 'error', text: BX.message('BELVEB_BOOKING_ACTION_FAILED')};
                    return;
                }
                remember(booking, savedId);
                toast.value = {kind: 'success', text: (response.data && response.data.message) || result.view().message};
                modal.value = null;
                BX.Belveb.Booking.action('booking.my');
            }, function (response) {
                toast.value = {kind: 'error', text: BX.Belveb.Booking.actionError(response)};
            });
        },
        names: function (row) {
            return row.participants.map(function (person) {
                return person.name;
            }).join(', ');
        },
        download: function () {
            var lines = [BX.message('BELVEB_BOOKING_CSV_HEADER')];
            previous.value.concat(active.value).forEach(function (row) {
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
    };
};
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-my-bookings', {
    props: {
        payload: {type: Object, required: true},
    },
    setup: function (props) {
        return useMyBookings(props);
    },
    template: '#belveb-booking-my-bookings',
});
</script>
