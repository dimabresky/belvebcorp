<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-my-bookings">
<div class="flex w-full flex-col">
    <flutter-tabs :active="payload.page" :tabs="[{id: 'rooms', href: payload.urls.rooms, label: '<?= CUtil::JSEscape((string) GetMessage('BELVEB_BOOKING_TAB_ROOMS')) ?>'}, {id: 'my', href: payload.urls.my, label: '<?= CUtil::JSEscape((string) GetMessage('BELVEB_BOOKING_TAB_MINE')) ?>'}]"></flutter-tabs>
    <booking-search-bar
        :filter="filter"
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
        :filter="filter"
        :options="payload.filterOptions"
        :assets="payload.assets"
        @floor="onFloor"
        @type="onType"
        @reset="onReset"
    ></booking-filter-chips>
    <h2 class="mt-12 text-[30px] font-bold leading-[43px] text-foreground"><?= GetMessage('BELVEB_BOOKING_BOOKED_ROOMS') ?></h2>
    <div v-if="loading" class="mt-[31px] flex min-h-[120px] items-center justify-center" role="status" aria-live="polite" aria-label="<?= GetMessage('BELVEB_BOOKING_LOADING') ?>">
        <ui-loader></ui-loader>
    </div>
    <p v-if="!loading && error" class="mt-8 text-[15px] text-[#e25b5b]">{{ error }}</p>
    <p v-if="!loading && visible.length === 0" class="mt-8 text-[15px] text-muted"><?= GetMessage('BELVEB_BOOKING_NO_BOOKINGS') ?></p>
    <ul v-if="!loading" data-booking-section="current" class="mt-[31px] flex flex-col gap-[25px]">
        <li v-for="row in visible" :key="row.id" :data-booking-id="row.id">
            <booking-room-card :room="row.room" :booking="row" variant="booked" :assets="payload.assets" @details="details(row.id)" @cancel="cancel(row.id)" @cancel-series="cancel(row.id, 1)"></booking-room-card>
        </li>
    </ul>
    <div class="mt-12 flex items-center justify-between">
        <h2 class="text-[30px] font-bold leading-[43px] text-foreground"><?= GetMessage('BELVEB_BOOKING_PREVIOUS') ?></h2>
        <button type="button" class="btn btn-download gap-5" @click="download">
            <span class="btn-download-icon" aria-hidden="true">
                <img src="<?= htmlspecialcharsbx(\Belveb\Booking\BookingService::IMAGE_BASE . '/icon-download.svg') ?>" width="34" height="31" alt="">
                <img src="<?= htmlspecialcharsbx(\Belveb\Booking\BookingService::IMAGE_BASE . '/icon-download-hover.svg') ?>" width="34" height="31" alt="">
            </span>
            <?= GetMessage('BELVEB_BOOKING_DOWNLOAD') ?>
        </button>
    </div>
    <ul data-booking-section="previous" class="mt-6 flex flex-col gap-[5px]">
        <li v-for="row in pageRows" :key="row.id" :data-booking-id="row.id" class="card border-border px-[19px] py-[10px]">
            <button type="button" class="flex min-h-[45px] w-full items-center gap-[25px] text-left" :data-booking-id="row.id" :aria-expanded="openId === row.id" @click="openId = openId === row.id ? 0 : row.id">
                <span class="flex h-[35px] w-[35px] shrink-0 items-center justify-center rounded-[17.5px] border border-[#c3c2d3]">
                    <img :src="payload.assets.chevronSm" width="20" height="20" alt="" :style="openId === row.id ? {transform: 'rotate(180deg)'} : null">
                </span>
                <span class="flex min-w-0 flex-1 items-center gap-[25px] overflow-hidden">
                    <span class="flex shrink-0 items-center gap-5 text-[20px] font-medium leading-[23px] whitespace-nowrap">
                        <span class="text-muted">{{ row.room.label }}</span>
                        <span class="text-foreground">{{ row.room.title }}</span>
                    </span>
                    <span class="flex min-w-0 items-center gap-[30px] text-[18px] font-medium leading-[15px] whitespace-nowrap text-muted">
                        <span>{{ row.dateLabel }}</span>
                        <span>{{ row.timeFrom }}-{{ row.timeTo }}</span>
                        <span class="inline-flex items-center gap-[10px]">
                            <span>{{ row.room.floorLabel }}</span>
                            <span class="h-[5px] w-[5px] shrink-0 rounded-full bg-muted"></span>
                            <span>{{ row.participantsLabel }}</span>
                        </span>
                    </span>
                </span>
                <booking-status-badge class="shrink-0" :status="row.status" :large="true"></booking-status-badge>
            </button>
            <div v-if="openId === row.id" class="mt-[15px] flex flex-col gap-5 pl-[60px] text-[15px] leading-[23px]">
                <div class="flex flex-wrap gap-10">
                    <div class="flex min-w-[280px] flex-col gap-[15px]">
                        <p>
                            <span class="font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_MEETING_TITLE') ?> </span>
                            <span class="text-foreground">{{ row.title }}</span>
                        </p>
                        <div class="flex flex-wrap items-center gap-[15px] font-medium text-heading">
                            <span class="inline-flex items-center gap-[7px]">
                                <img :src="payload.assets.calendar" width="20" height="20" alt="">
                                {{ row.dateLabel }}
                            </span>
                            <span class="inline-flex items-center gap-[7px]">
                                <img :src="payload.assets.time" width="20" height="20" alt="">
                                {{ row.timeFrom }} - {{ row.timeTo }}
                            </span>
                        </div>
                        <p v-if="row.description">
                            <span class="font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_MEETING_DESCRIPTION') ?> </span>
                            <span class="text-foreground" :class="descOpen === row.id ? '' : 'line-clamp-3'">{{ row.description }}</span>
                        </p>
                        <!-- shortcut: 140 chars, not measured lines; switch if the clamp and the button disagree -->
                        <button v-if="row.description && row.description.length > 140 && descOpen !== row.id" type="button" class="w-fit text-left text-primary" @click="descOpen = row.id"><?= GetMessage('BELVEB_BOOKING_MORE') ?></button>
                        <button v-if="descOpen === row.id" type="button" class="w-fit text-left text-primary" @click="descOpen = 0"><?= GetMessage('BELVEB_BOOKING_LESS') ?></button>
                        <p>
                            <span class="font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_REPEAT_CAPTION') ?> </span>
                            <span class="text-foreground">{{ row.repeatLabel }}</span>
                        </p>
                    </div>
                    <div class="flex min-w-[180px] flex-col gap-[15px]">
                        <div class="flex flex-col gap-[5px]">
                            <p class="font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_ORGANIZER_MEETING') ?></p>
                            <p class="inline-flex items-center gap-[7px] font-medium text-heading">
                                <img :src="payload.assets.person" width="20" height="20" alt="">
                                {{ row.organizer.name }}
                            </p>
                        </div>
                        <div class="flex flex-col gap-[5px]">
                            <p class="font-medium text-muted"><?= GetMessage('BELVEB_BOOKING_PARTICIPANTS_MEETING') ?></p>
                            <ul class="flex flex-col gap-[5px]">
                                <li v-for="person in row.participants" :key="person.id" class="inline-flex items-center gap-[5px] font-medium text-heading">
                                    <img :src="payload.assets.person" width="20" height="20" alt="">
                                    {{ person.name }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-primary h-[50px] w-[245px] gap-1" @click="rebook(row.id)">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M17 2.5 20.5 6 17 9.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                        <path d="M3.5 11V9.5A3.5 3.5 0 0 1 7 6h13.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
                        <path d="M7 21.5 3.5 18 7 14.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                        <path d="M20.5 13v1.5A3.5 3.5 0 0 1 17 18H3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
                    </svg>
                    <?= GetMessage('BELVEB_BOOKING_BOOK_AGAIN') ?>
                </button>
            </div>
        </li>
    </ul>
    <ui-pagination :page="page" :pages="pages" label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_BOOKING_PAGES')) ?>" @change="(next) => page = next"></ui-pagination>
    <booking-details-modal
        v-if="modal && modal.mode === 'view' && viewRow"
        :booking="viewRow"
        :assets="payload.assets"
        :can-edit="allowed(viewRow.id)"
        @close="modal = null"
        @edit="openEdit"
        @cancel="cancel"
        @cancel-series="(id) => cancel(id, 1)"
    ></booking-details-modal>
    <booking-modal
        v-if="modalView"
        :mode="modalView.mode"
        :draft="modalView.draft"
        :rooms="payload.rooms"
        :slots="modalView.slots"
        :grid="modalView.draft.room.grid"
        :notice="modalView.notice"
        :clock="clockView"
        :assets="payload.assets"
        :durations="payload.filterOptions.durations"
        :end-of-day-timeline="modalView.endOfDayTimeline"
        :horizon-days="payload.rules.horizonDays"
        :next-day="nextDay"
        :full-days="fullDays"
        @window="onWindow"
        @next-day="jumpDay"
        @close="modal = null"
        @title="onTitle"
        @description="onDescription"
        @span="onSpan"
        @duration="onDuration"
        @end-of-day="onEndOfDay"
        @date="onDraftDate"
        @from="onFrom"
        @to="onTo"
        @repeat="onRepeat"
        @add="onAdd"
        @remove="onRemove"
        @room="onRoom"
        @submit="submit"
    ></booking-modal>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-my-bookings', {
    props: {
        payload: {type: Object, required: true},
    },
    data: function () {
        var model = new BX.Booking.Domain.ViewMapper().capture(this.payload);
        var baseline = mineRows(model, {});
        return {
            model: model,
            filter: Object.assign({}, blankFilter()),
            initialFilter: Object.assign({}, blankFilter()),
            baseline: baseline,
            loaded: baseline.slice(),
            applied: null,
            queried: false,
            error: '',
            loading: false,
            ticket: 0,
            timer: 0,
            nextDay: null,
            nextTicket: 0,
            loadedFor: '',
            fullDays: {},
            fullRoom: '',
            dayWindow: null,
            page: payloadPage(this.payload),
            openId: 0,
            descOpen: 0,
            hidden: {},
            modal: null,
        };
    },
    beforeUnmount: function () {
        clearTimeout(this.timer);
        clearInterval(this.poll);
    },
    computed: {
        active: function () {
            return mineRows(this.model, this.hidden);
        },
        visible: function () {
            var floor = String(this.filter.floor || '');
            var type = String(this.filter.type || '');
            return this.loaded.filter(function (row) {
                var room = row.room || {};
                if (floor !== '' && String(room.floor) !== floor) {
                    return false;
                }
                if (type !== '' && String(room.type) !== type) {
                    return false;
                }
                return true;
            });
        },
        previous: function () {
            var self = this;
            var rows = this.model.bookings.filter(function (booking) {
                var mine = booking.organizer().same(self.model.user) || booking.participants().has(self.model.user);
                if (!mine) {
                    return false;
                }
                var pastBooked = booking.status() === 'booked' && booking.isPast(self.model.clock);
                return booking.status() === 'completed' || booking.status() === 'cancelled' || self.hidden[booking.id()] || pastBooked;
            }).map(function (booking) {
                var row = booking.view(self.model.user, self.model.clock);
                if (self.hidden[booking.id()]) {
                    row.status = 'cancelled';
                    row.canCancel = false;
                }
                return row;
            });
            return BX.Booking.sortPreviousRows(rows);
        },
        pageRows: function () {
            var size = 3;
            var start = (this.page - 1) * size;
            return this.previous.slice(start, start + size);
        },
        pages: function () {
            return Math.max(1, Math.ceil(this.previous.length / 3));
        },
        clockView: function () {
            return {date: this.model.clock.date().text(), time: this.model.clock.time().text()};
        },
        rebookOpen: function () {
            return !!this.modal && this.modal.mode === 'rebook';
        },
        draftRoomCode: function () {
            return this.rebookOpen ? this.modal.draft.room().code() : '';
        },
        // Non-empty while the chosen day of the rebook dialog has no free time at all.
        fullKey: function () {
            if (!this.rebookOpen) {
                return '';
            }
            var draft = this.modal.draft;
            // Room, date and range: the suggestion has to follow the chosen length too.
            return draft.view().analysis.kind === 'full'
                ? [draft.room().code(), draft.draftDate.text(), draft.range().label()].join('|')
                : '';
        },
        viewRow: function () {
            if (!this.modal || this.modal.mode !== 'view') {
                return null;
            }
            var booking = this.find(this.modal.id);
            return booking ? booking.view(this.model.user, this.model.clock) : null;
        },
        modalView: function () {
            if (!this.modal || !this.modal.draft) {
                return null;
            }
            return {
                mode: this.modal.mode,
                draft: this.modal.draft.view(),
                slots: this.modal.draft.range ? this.painted() : [],
                notice: this.modal.notice,
                endOfDayTimeline: this.modal.draft.timeline(),
            };
        },
    },
    watch: {
        // The strip's window does not change with the room, so reload the same window for the new room.
        draftRoomCode: function (code) {
            if (code && this.dayWindow) {
                this.onWindow(this.dayWindow.from, this.dayWindow.count);
            }
        },
        fullKey: function (key) {
            var self = this;
            var ticket = ++this.nextTicket;
            this.nextDay = null;
            if (!key) {
                return;
            }
            var draft = this.modal.draft;
            var room = draft.room();
            var date = draft.draftDate;
            var range = draft.range();
            var offset = Math.round((date.stamp - this.model.clock.date().stamp) / 86400000);
            var span = Math.min(14, BX.Booking.Domain.rules.horizonDays - offset);
            if (span < 1) {
                return;
            }
            var dayKey = room.code() + '|' + date.text();
            var show = function (found) {
                if (!found || ticket !== self.nextTicket || !self.rebookOpen) {
                    return;
                }
                self.nextDay = {
                    date: found.date.text(),
                    label: self.dayLabel(found.date),
                    from: found.range.start().text(),
                    to: found.range.end().text(),
                    minutes: found.range.durationMinutes(),
                    shorter: found.range.durationMinutes() < range.durationMinutes(),
                };
            };
            // The next days are loaded once per room and date; a changed range only recomputes.
            if (this.loadedFor === dayKey) {
                show(BX.Booking.nextFreeDay(this.model, room, date, range, span));
                return;
            }
            BX.Booking.loadRange(this.model, room, date.plusDays(1), span, 0).then(function (data) {
                if (!data || ticket !== self.nextTicket) {
                    return;
                }
                self.loadedFor = dayKey;
                show(BX.Booking.nextFreeDay(self.model, room, date, range, span));
            });
        },
        // The page clock is fixed at load, so an open rebook dialog polls the server clock and bookings.
        rebookOpen: function (open) {
            clearInterval(this.poll);
            this.loadedFor = '';
            this.fullDays = {};
            this.fullRoom = '';
            this.dayWindow = null;
            if (open) {
                this.poll = setInterval(this.tick, (Number(this.payload.rules.refreshSeconds) || 10) * 1000);
            }
        },
        pages: function (value) {
            if (this.page > value) {
                this.page = value;
            }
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
            var applied = {
                date: filter.date,
                timeFrom: filter.timeFrom,
                timeTo: filter.timeTo,
                participants: filter.participants,
            };
            var self = this;
            var finish = this.hold();
            finish(function () {
                self.error = '';
                self.applied = applied;
                self.queried = true;
                self.loaded = self.baseline.filter(function (row) {
                    return matchesSlot(row, applied);
                });
            });
        },
        onReset: function () {
            this.loaded = this.baseline.slice();
            this.filter = Object.assign({}, this.initialFilter);
            this.applied = null;
            this.queried = false;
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
        refreshLists: function () {
            this.baseline = this.active.slice();
            if (!this.queried || !this.applied) {
                this.loaded = this.baseline.slice();
                return;
            }
            var applied = this.applied;
            this.loaded = this.baseline.filter(function (row) {
                return matchesSlot(row, applied);
            });
        },
        details: function (id) {
            if (!this.find(id)) {
                return;
            }
            this.modal = {mode: 'view', id: id};
        },
        allowed: function (id) {
            var booking = this.find(id);
            var user = this.model.user;
            return !!(booking && (user.canManage || booking.organizer().same(user)));
        },
        openEdit: function (id) {
            var booking = this.find(id);
            var self = this;
            if (!booking || !this.allowed(id)) {
                BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_EDIT_DENIED'));
                return;
            }
            BX.Booking.loadDay(this.model, booking.room(), booking.date(), booking.id()).then(function (fresh) {
                if (!fresh) {
                    BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_ACTION_FAILED'));
                    return;
                }
                var timeline = self.model.timelineFor(booking.room(), booking.date(), booking.id());
                self.modal = {
                    mode: 'edit',
                    notice: '',
                    draft: self.draftFrom(booking, timeline, booking),
                };
            });
        },
        rebook: function (id, retried) {
            var booking = this.find(id);
            var self = this;
            if (!booking) {
                return;
            }
            var day = this.model.clock.date().plusDays(1);
            BX.Booking.loadDay(this.model, booking.room(), day, 0).then(function (fresh) {
                if (!fresh) {
                    BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_ACTION_FAILED'));
                    return;
                }
                // The first response brings the server clock; reopen on the real "tomorrow" if the page was stale.
                if (!retried && self.model.clock.date().plusDays(1).compare(day) !== 0) {
                    self.rebook(id, true);
                    return;
                }
                var timeline = self.model.timelineFor(booking.room(), day, 0);
                self.modal = {
                    mode: 'rebook',
                    notice: BX.message('BELVEB_BOOKING_REBOOK_NOTICE').replace('#DATE#', booking.date().text()).replace('#TIME#', booking.range().start().text() + '-' + booking.range().end().text()),
                    draft: new BX.Booking.Domain.BookingDraft(
                        booking.room(),
                        self.model.user,
                        day,
                        booking.range(),
                        booking.title(),
                        booking.description(),
                        booking.participants(),
                        booking.series(),
                        timeline,
                        self.model.clock,
                        new BX.Booking.Domain.NoBooking()
                    ),
                };
            });
        },
        draftFrom: function (booking, timeline, origin) {
            return new BX.Booking.Domain.BookingDraft(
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
        cancel: function (id, series) {
            var booking = this.find(id);
            if (!booking || !booking.canCancel(this.model.user, this.model.clock)) {
                BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_CANCEL_DENIED'));
                return;
            }
            var self = this;
            BX.Booking.action('cancel', {id: id, series: series || 0}).then(function (response) {
                var ids = (response.data && response.data.ids) || [id];
                ids.forEach(function (cancelId) {
                    self.hidden[cancelId] = true;
                });
                self.modal = null;
                self.refreshLists();
                BX.BelvebToast.show('success', BX.message('BELVEB_BOOKING_CANCELLED_TOAST'));
            }, function (response) {
                BX.BelvebToast.show('error', BX.Booking.actionError(response));
            });
        },
        // Loads the dates shown on the picker's day strip and marks the ones with no free time.
        onWindow: function (from, count) {
            var self = this;
            if (!this.rebookOpen) {
                return;
            }
            var room = this.modal.draft.room();
            this.dayWindow = {from: from, count: count};
            if (this.fullRoom !== room.code()) {
                this.fullRoom = room.code();
                this.fullDays = {};
            }
            var start = new BX.Booking.Domain.CalendarDate(from);
            var span = Math.max(1, Math.min(14, count));
            BX.Booking.loadRange(this.model, room, start, span, 0).then(function (data) {
                if (!data || self.fullRoom !== room.code()) {
                    return;
                }
                var marks = Object.assign({}, self.fullDays);
                for (var index = 0; index < span; index++) {
                    var day = start.plusDays(index);
                    marks[day.text()] = !self.model.timelineFor(room, day, 0).hasFree();
                }
                self.fullDays = marks;
            });
        },
        dayLabel: function (date) {
            var months = String(BX.message('BELVEB_BOOKING_MONTHS') || '').split(',');
            var parts = date.text().split('.');
            return BX.message('BELVEB_BOOKING_WEEKDAY_' + date.weekday()) + ' ' + Number(parts[0]) + ' ' + (months[Number(parts[1]) - 1] || '');
        },
        jumpDay: function () {
            var self = this;
            var next = this.nextDay;
            if (!next || !this.modal) {
                return;
            }
            var Domain = BX.Booking.Domain;
            var date = new Domain.CalendarDate(next.date);
            var room = this.modal.draft.room();
            BX.Booking.loadDay(this.model, room, date, 0).then(function (fresh) {
                if (!fresh || !self.modal) {
                    return;
                }
                var range = new Domain.TimeRange(new Domain.MinuteOfDay(next.from), new Domain.MinuteOfDay(next.to));
                self.patchDraft(self.modal.draft.withDate(date, self.model.timelineFor(room, date, 0)).withRange(range));
                BX.BelvebToast.show('success', BX.message('BELVEB_BOOKING_DAY_CHANGED').replace('#DAY#', next.label));
            });
        },
        // Reloads the open rebook day with the server clock; toasts when the chosen time has just become past.
        tick: function () {
            var self = this;
            if (!this.rebookOpen) {
                return;
            }
            var room = this.modal.draft.room();
            var date = this.modal.draft.draftDate;
            var originId = this.modal.draft.view().originId;
            BX.Booking.loadRange(this.model, room, date, 1, originId).then(function (data) {
                if (!data || !self.rebookOpen) {
                    return;
                }
                var current = self.modal.draft;
                if (current.room().code() !== room.code() || current.draftDate.compare(date) !== 0) {
                    return;
                }
                var before = current.view().analysis.kind;
                self.patchDraft(current.withDate(date, self.model.timelineFor(room, date, originId)));
                if (before !== 'past' && self.modal.draft.view().analysis.kind === 'past') {
                    BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_PAST_TOAST'));
                }
                // Other visible days may have filled up since the strip was loaded.
                if (self.dayWindow) {
                    self.onWindow(self.dayWindow.from, self.dayWindow.count);
                }
            });
        },
        patchDraft: function (next) {
            this.modal = {mode: this.modal.mode, notice: this.modal.notice, draft: next};
        },
        onTitle: function (title) {
            this.patchDraft(this.modal.draft.withTitle(title));
        },
        onDescription: function (description) {
            this.patchDraft(this.modal.draft.withDescription(description));
        },
        onSpan: function (from, to) {
            var Domain = BX.Booking.Domain;
            var start = from < to ? from : to;
            var end = from < to ? to : from;
            if (start === end) {
                return;
            }
            this.patchDraft(this.modal.draft.withRange(new Domain.TimeRange(new Domain.MinuteOfDay(start), new Domain.MinuteOfDay(end))));
        },
        onDuration: function (minutes) {
            try {
                this.patchDraft(this.modal.draft.withRange(this.modal.draft.range().withDuration(minutes)));
            } catch (error) {
                BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_TIME_BUSY'));
            }
        },
        onEndOfDay: function (from, to) {
            var Domain = BX.Booking.Domain;
            try {
                this.patchDraft(this.modal.draft.withRange(new Domain.TimeRange(new Domain.MinuteOfDay(from), new Domain.MinuteOfDay(to))));
            } catch (error) {
                BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_TIME_BUSY'));
            }
        },
        onDraftDate: function (text) {
            var Domain = BX.Booking.Domain;
            var date;
            var self = this;
            try {
                date = new Domain.CalendarDate(text);
            } catch (error) {
                return;
            }
            var originId = this.modal.draft.view().originId;
            BX.Booking.loadDay(this.model, this.modal.draft.room(), date, originId).then(function (fresh) {
                if (!fresh || !self.modal) {
                    return;
                }
                var timeline = self.model.timelineFor(self.modal.draft.room(), date, originId);
                self.patchDraft(self.modal.draft.withDate(date, timeline));
            });
        },
        onFrom: function (text) {
            this.onEdge(text, true);
        },
        onTo: function (text) {
            this.onEdge(text, false);
        },
        onEdge: function (text, isStart) {
            var Domain = BX.Booking.Domain;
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
            this.patchDraft(this.modal.draft.withRange(next));
        },
        onRepeat: function (rule) {
            var Domain = BX.Booking.Domain;
            this.patchDraft(this.modal.draft.withSeries(new Domain.SeriesRule(rule, this.modal.draft.draftDate, Domain.rules.horizonDays)));
        },
        // Found people may not be in model.people, so the domain person is built from {id, name}.
        onAdd: function (row) {
            var person = new BX.Booking.Domain.Person(row.id, row.name);
            this.patchDraft(this.modal.draft.withParticipants(this.modal.draft.draftParticipants.with(person)));
        },
        onRemove: function (row) {
            var person = new BX.Booking.Domain.Person(row.id, row.name);
            this.patchDraft(this.modal.draft.withParticipants(this.modal.draft.draftParticipants.without(person)));
        },
        onRoom: function (code) {
            var self = this;
            var room = this.model.roomByCode(code);
            if (!room) {
                return;
            }
            BX.Booking.loadDay(this.model, room, this.modal.draft.draftDate, 0).then(function (fresh) {
                if (!fresh || !self.modal) {
                    return;
                }
                var timeline = self.model.timelineFor(room, self.modal.draft.draftDate, 0);
                self.patchDraft(self.modal.draft.withRoom(room, timeline));
            });
        },
        submit: function () {
            var result = this.modal.draft.confirm();
            if (!result.accepted()) {
                BX.BelvebToast.show('error', result.view().message);
                return;
            }
            var booking = result.booking();
            var fields = BX.Booking.bookingFields(booking);
            var editing = this.modal.mode === 'edit';
            var originId = editing ? this.modal.draft.view().originId : 0;
            if (editing) {
                fields.originId = originId;
            }
            var action = editing ? 'update' : 'add';
            var self = this;
            BX.Booking.action(action, fields).then(function (response) {
                var rows = (response.data && response.data.bookings) || [];
                if (!rows.length) {
                    BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_ACTION_FAILED'));
                    return;
                }
                if (editing) {
                    self.model.bookings = self.model.bookings.filter(function (item) {
                        return item.id() !== originId;
                    });
                }
                rows.forEach(function (row) {
                    self.keep(row);
                });
                BX.BelvebToast.show('success', (response.data && response.data.message) || result.view().message);
                self.modal = null;
                self.refreshLists();
            }, function (response) {
                BX.BelvebToast.show('error', BX.Booking.actionError(response));
                // A stale page clock: refresh it so the form switches to the past-time state.
                var errors = (response && response.errors) || [];
                if (errors[0] && errors[0].code === 'PAST_TIME') {
                    self.tick();
                }
            });
        },
        keep: function (row) {
            BX.Booking.keep(this.model, row);
        },
        download: function () {
            var rows = this.active.concat(this.previous).slice(0, 1000).map(function (row) {
                // Upcoming first, so the 1000-row cap drops the oldest history.
                return {
                    room: row.room.title,
                    date: row.date,
                    time: row.timeLabel,
                    title: row.title,
                    organizer: row.organizer.name,
                    participants: row.participants.map(function (person) { return person.name; }).join('; '),
                    status: row.status,
                };
            });
            // One JSON field: a form array of rows x columns would exceed PHP max_input_vars.
            BX.Booking.action('export', {rows: JSON.stringify(rows)}).then(function (response) {
                if (!response.data || !response.data.file) {
                    BX.BelvebToast.show('error', BX.Booking.actionError(response));
                    return;
                }
                var bytes = Uint8Array.from(atob(response.data.file), function (char) { return char.charCodeAt(0); });
                var link = document.createElement('a');
                link.href = URL.createObjectURL(new Blob([bytes], {type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'}));
                link.download = response.data.name;
                link.click();
                URL.revokeObjectURL(link.href);
            }, function (response) {
                BX.BelvebToast.show('error', BX.Booking.actionError(response));
            });
        },
    },
    template: '#booking-my-bookings',
});

function blankFilter() {
    return {
        date: '',
        timeFrom: '',
        timeTo: '',
        timeLabel: '',
        participants: '',
        floor: '',
        type: '',
    };
}

function mineRows(model, hidden) {
    return model.bookings.filter(function (booking) {
        return !hidden[booking.id()]
            && booking.status() === 'booked'
            && !booking.isPast(model.clock)
            && (booking.organizer().same(model.user) || booking.participants().has(model.user));
    }).map(function (booking) {
        return booking.view(model.user, model.clock);
    });
}

function slotMinutes(value) {
    var bits = String(value || '').split(':');
    return Number(bits[0]) * 60 + Number(bits[1]);
}

function matchesSlot(row, applied) {
    if (!applied || row.date !== applied.date) {
        return false;
    }
    if (!(Number(row.participantsCount) >= Number(applied.participants))) {
        return false;
    }
    var start = slotMinutes(row.timeFrom);
    var end = slotMinutes(row.timeTo);
    var from = slotMinutes(applied.timeFrom);
    var to = slotMinutes(applied.timeTo);
    return start < to && from < end;
}

function payloadPage(payload) {
    return payload.nav && payload.nav.page ? payload.nav.page : 1;
}
</script>
