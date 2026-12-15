<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$icon = static function (string $file): string {
    return htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/booking/' . $file);
};
?>
<template id="booking-profile-list">
<div class="belveb-booking-profile flex w-full flex-col">
    <div class="flex flex-col gap-6 xl:flex-row xl:items-center xl:gap-[70px]">
        <h1 class="belveb-booking-profile__title flex items-center gap-[15px] tracking-[-0.8px] text-foreground">
            <?= GetMessage('BELVEB_BOOKING_PROFILE_TITLE') ?>
            <img src="<?= $icon('icon-info-circle.svg') ?>" width="25" height="25" alt="">
        </h1>
        <a class="btn belveb-booking-profile__go w-full gap-[10px] px-[10px] xl:w-[310px]" :href="payload.urls.rooms">
            <img src="<?= $icon('icon-office.svg') ?>" width="29" height="29" alt="">
            <?= GetMessage('BELVEB_BOOKING_GO_ROOMS') ?>
        </a>
    </div>
    <div class="booking-date relative w-full max-w-[260px]">
        <button type="button" class="belveb-booking-profile__date flex h-[52px] w-full items-center gap-[10px] rounded-[15px] bg-white px-[10px] pr-8 text-left" @click="showDate">
            <img :src="payload.assets.calendar" width="25" height="25" alt="">
            <span class="flex min-w-0 flex-col gap-[5px]">
                <span class="text-[13px] font-medium leading-[14px] text-muted"><?= GetMessage('BELVEB_BOOKING_DATE') ?></span>
                <span class="text-[15px] font-medium leading-[15px]" :class="date ? 'text-foreground' : 'text-muted'">{{ date || '<?= GetMessage('BELVEB_BOOKING_DATE_EMPTY') ?>' }}</span>
            </span>
        </button>
        <button v-if="date" type="button" class="absolute top-1/2 right-2 -translate-y-1/2" @click.stop="clearDate" aria-label="<?= GetMessage('BELVEB_BOOKING_CLEAR_DATE') ?>">
            <img src="<?= $icon('icon-close.svg') ?>" width="16" height="16" alt="">
        </button>
        <input ref="dateInput" class="pointer-events-none absolute inset-0 opacity-0" type="text" readonly tabindex="-1" aria-hidden="true">
    </div>
    <p v-if="rows.length === 0" class="text-[15px] text-muted"><?= GetMessage('BELVEB_BOOKING_NO_BOOKINGS') ?></p>
    <ul v-else class="flex flex-col gap-[15px]">
        <li v-for="row in pageRows" :key="row.id" class="belveb-booking-profile__card flex flex-col rounded-[20px] border-2 border-border bg-white xl:flex-row xl:items-center">
            <div class="belveb-booking-profile__photo relative w-full overflow-hidden rounded-[16px] bg-canvas xl:shrink-0">
                <img v-if="row.room.image" class="h-full w-full object-cover" :src="row.room.image" alt="">
                <span class="absolute top-[22px] left-[18px] inline-flex h-[35px] items-center rounded-[15px] bg-primary px-[22px] text-[15px] font-medium leading-[22px] text-white"><?= GetMessage('BELVEB_BOOKING_STATUS_BOOKED') ?></span>
            </div>
            <div class="flex min-w-0 flex-1 flex-col gap-[10px] xl:items-end">
                <div class="flex w-full flex-col gap-6 xl:flex-row xl:items-center xl:justify-between xl:gap-10">
                    <div class="min-w-0 xl:w-[374px]">
                        <p class="text-[20px] font-medium leading-[28px] text-muted">{{ row.room.label }}</p>
                        <p class="text-[25px] font-bold leading-[32px] text-foreground">{{ row.room.title }}</p>
                        <div class="belveb-booking-profile__meta flex flex-col">
                            <booking-meta-item :icon="payload.assets.people" :text="row.participantsLabel" width="25" height="25"></booking-meta-item>
                            <span class="flex flex-wrap items-center gap-[15px]">
                                <booking-meta-item :icon="payload.assets.time" :text="row.timeFrom + ' - ' + row.timeTo" width="25" height="25"></booking-meta-item>
                                <booking-meta-item :icon="payload.assets.calendar" :text="row.dateLabel" width="25" height="25"></booking-meta-item>
                            </span>
                            <booking-meta-item :icon="payload.assets.person" :text="row.organizer.name" width="25" height="25"></booking-meta-item>
                        </div>
                    </div>
                    <div class="flex w-full flex-col gap-[10px] xl:w-[212px]">
                        <button type="button" class="btn belveb-booking-profile__cancel w-full" @click="openView(row.id)"><?= GetMessage('BELVEB_BOOKING_DETAILS') ?></button>
                        <button v-if="row.canCancel" type="button" class="btn belveb-booking-profile__cancel w-full" @click="cancel(row.id)"><?= GetMessage('BELVEB_BOOKING_CANCEL_MEETING') ?></button>
                        <button v-if="row.canCancel && row.repeat && row.repeat.rule !== 'none'" type="button" class="btn belveb-booking-profile__cancel w-full" @click="cancel(row.id, 1)"><?= GetMessage('BELVEB_BOOKING_CANCEL_SERIES') ?></button>
                    </div>
                </div>
                <button v-if="allowed(row.id)" type="button" class="belveb-booking-profile__edit inline-flex items-center gap-[10px] text-[15px] font-medium leading-[15px] text-heading" @click="openEdit(row.id)">
                    <span class="inline-flex size-[25px] items-center justify-center rounded-full bg-tint">
                        <img src="<?= $icon('icon-pencil.svg') ?>" width="12" height="12" alt="">
                    </span>
                    <?= GetMessage('BELVEB_BOOKING_EDIT_LINK') ?>
                </button>
            </div>
        </li>
    </ul>
    <ui-pagination v-if="pages > 1" :page="page" :pages="pages" label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_BOOKING_PAGES')) ?>" @change="setPage"></ui-pagination>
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
    <booking-edit-modal
        v-if="modal && modal.mode === 'edit' && modalView"
        :draft="modalView.draft"
        :slots="modalView.slots"
        :grid="modalView.draft.room.grid"
        :clock="payload.clock"
        :assets="payload.assets"
        :durations="payload.filterOptions.durations"
        :end-of-day-timeline="modalView.endOfDayTimeline"
        :horizon-days="payload.rules.horizonDays"
        @close="modal = null"
        @back="openView(modalView.draft.originId)"
        @title="onTitle"
        @description="onDescription"
        @date="onDraftDate"
        @from="onFrom"
        @to="onTo"
        @span="onSpan"
        @duration="onDuration"
        @end-of-day="onEndOfDay"
        @toggle="onToggle"
        @submit="submit"
    ></booking-edit-modal>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-profile-list', {
    props: {
        payload: {type: Object, required: true},
    },
    data: function () {
        return {
            model: new BX.Booking.Domain.ViewMapper().capture(this.payload),
            date: '',
            page: 1,
            pageSize: 5,
            hidden: {},
            modal: null,
        };
    },
    computed: {
        rows: function () {
            var self = this;
            var date = this.date;
            var rows = this.model.bookings.filter(function (booking) {
                var mine = booking.organizer().same(self.model.user) || booking.participants().has(self.model.user);
                if (!mine || self.hidden[booking.id()] || booking.status() !== 'booked' || booking.isPast(self.model.clock)) {
                    return false;
                }
                return !date || booking.date().text() === date;
            });
            rows.sort(function (left, right) {
                var byDate = left.date().compare(right.date());
                if (byDate !== 0) {
                    return byDate;
                }
                return left.range().start().total() - right.range().start().total();
            });
            return rows.map(function (booking) {
                return booking.view(self.model.user, self.model.clock);
            });
        },
        pages: function () {
            return Math.max(1, Math.ceil(this.rows.length / this.pageSize));
        },
        pageRows: function () {
            var start = (this.page - 1) * this.pageSize;
            return this.rows.slice(start, start + this.pageSize);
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
            var draft = this.modal.draft;
            return {
                draft: draft.view(),
                slots: draft.room ? draft.range ? this.painted(draft) : [] : [],
                endOfDayTimeline: draft.timeline(),
            };
        },
    },
    watch: {
        pages: function (value) {
            if (this.page > value) {
                this.page = value;
            }
        },
    },
    mounted: function () {
        var input = this.$refs.dateInput;
        var self = this;
        this.picker = new Datepicker(input, {
            language: 'ru',
            format: 'dd.mm.yyyy',
            autohide: true,
            weekStart: 1,
            todayHighlight: true,
            showOnClick: false,
            showOnFocus: false,
        });
        this.onPicked = function (event) {
            var date = event.detail.date;
            if (!date) {
                return;
            }
            self.date = self.pad(date.getDate()) + '.' + self.pad(date.getMonth() + 1) + '.' + date.getFullYear();
            self.page = 1;
        };
        input.addEventListener('changeDate', this.onPicked);
    },
    beforeUnmount: function () {
        var input = this.$refs.dateInput;
        if (input && this.onPicked) {
            input.removeEventListener('changeDate', this.onPicked);
        }
        if (this.picker) {
            this.picker.destroy();
        }
    },
    methods: {
        pad: function (value) {
            return String(value).padStart(2, '0');
        },
        showDate: function () {
            if (this.picker) {
                this.picker.show();
            }
        },
        clearDate: function () {
            this.date = '';
            this.page = 1;
            if (this.picker) {
                this.picker.setDate({clear: true});
            }
        },
        setPage: function (next) {
            this.page = next;
        },
        find: function (id) {
            return this.model.bookings.find(function (booking) {
                return booking.id() === id;
            });
        },
        allowed: function (id) {
            var booking = this.find(id);
            var user = this.model.user;
            return !!(booking && (user.canManage || booking.organizer().same(user)));
        },
        openView: function (id) {
            if (!this.find(id)) {
                return;
            }
            this.modal = {mode: 'view', id: id};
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
                    id: id,
                    draft: new BX.Booking.Domain.BookingDraft(
                        booking.room(),
                        booking.organizer(),
                        booking.date(),
                        booking.range(),
                        booking.title(),
                        booking.description(),
                        booking.participants(),
                        booking.series(),
                        timeline,
                        self.model.clock,
                        booking
                    ),
                };
            });
        },
        painted: function (draft) {
            return this.model.timelineFor(draft.room(), draft.draftDate, draft.view().originId).painted(draft.range()).map(function (slot) {
                return slot.view();
            });
        },
        patchDraft: function (next) {
            this.modal = {mode: 'edit', id: this.modal.id, draft: next};
        },
        onTitle: function (title) {
            this.patchDraft(this.modal.draft.withTitle(title));
        },
        onDescription: function (description) {
            this.patchDraft(this.modal.draft.withDescription(description));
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
                this.applyRange(this.modal.draft.withRange(next));
            } catch (error) {
                BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_TIME_BUSY'));
            }
        },
        onDuration: function (minutes) {
            try {
                this.applyRange(this.modal.draft.withRange(this.modal.draft.range().withDuration(minutes)));
            } catch (error) {
                BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_TIME_BUSY'));
            }
        },
        onEndOfDay: function (from, to) {
            var Domain = BX.Booking.Domain;
            try {
                this.applyRange(this.modal.draft.withRange(new Domain.TimeRange(new Domain.MinuteOfDay(from), new Domain.MinuteOfDay(to))));
            } catch (error) {
                BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_TIME_BUSY'));
            }
        },
        onSpan: function (from, to) {
            var Domain = BX.Booking.Domain;
            var draft = this.modal.draft;
            var current = draft.range();
            var end = to;
            if (bookingMinutes(from, to) <= 30) {
                var total = bookingMinutes('00:00', from) + (current.end().total() - current.start().total());
                var limit = bookingMinutes('00:00', draft.view().room.grid.workTo);
                if (total > limit) {
                    total = limit;
                }
                end = bookingHhmm(total);
            }
            try {
                this.applyRange(draft.withRange(new Domain.TimeRange(new Domain.MinuteOfDay(from), new Domain.MinuteOfDay(end))));
            } catch (error) {
                BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_TIME_BUSY'));
            }
        },
        applyRange: function (next) {
            var result = next.confirm();
            if (!result.accepted() && result.code() !== 'TITLE_REQUIRED') {
                BX.BelvebToast.show('error', result.view().message);
                return;
            }
            this.patchDraft(next);
        },
        onToggle: function (person) {
            var Domain = BX.Booking.Domain;
            var known = this.model.people.find(function (item) {
                return item.id() === person.id;
            });
            var entity = known || new Domain.Person(person.id, person.name, person.avatar);
            var list = this.modal.draft.draftParticipants;
            this.patchDraft(this.modal.draft.withParticipants(list.has(entity) ? list.without(entity) : list.with(entity)));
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
                BX.BelvebToast.show('success', BX.message('BELVEB_BOOKING_CANCELLED_TOAST'));
            }, function (response) {
                BX.BelvebToast.show('error', BX.Booking.actionError(response));
            });
        },
        submit: function () {
            var result = this.modal.draft.confirm();
            if (!result.accepted()) {
                BX.BelvebToast.show('error', result.view().message);
                return;
            }
            var fields = BX.Booking.bookingFields(result.booking());
            var originId = this.modal.draft.view().originId;
            fields.originId = originId;
            var self = this;
            BX.Booking.action('update', fields).then(function (response) {
                var rows = (response.data && response.data.bookings) || [];
                if (!rows.length) {
                    BX.BelvebToast.show('error', BX.message('BELVEB_BOOKING_ACTION_FAILED'));
                    return;
                }
                self.model.bookings = self.model.bookings.filter(function (item) {
                    return item.id() !== originId;
                });
                rows.forEach(function (row) {
                    self.keep(row);
                });
                BX.BelvebToast.show('success', (response.data && response.data.message) || result.view().message);
                self.modal = null;
            }, function (response) {
                BX.BelvebToast.show('error', BX.Booking.actionError(response));
            });
        },
        keep: function (row) {
            BX.Booking.keep(this.model, row);
        },
    },
    template: '#booking-profile-list',
});
</script>
