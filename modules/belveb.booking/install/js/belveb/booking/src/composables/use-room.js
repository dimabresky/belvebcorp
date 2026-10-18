BX.Belveb.Booking.useRoom = function (props) {
    var vue = BX.Vue3;
    var Domain = BX.Belveb.Booking.Domain;
    var model = new Domain.ViewMapper().capture(props.payload);
    model.bookings = vue.reactive(model.bookings);
    var room = model.roomByCode(props.payload.room.code);
    var day = vue.ref(new Domain.CalendarDate(props.payload.day));
    var range = vue.ref(new Domain.TimeRange(new Domain.MinuteOfDay('13:00'), new Domain.MinuteOfDay('14:00')));
    var modal = vue.ref(null);
    var toast = vue.ref(null);
    var hidden = vue.reactive({});
    var time = vue.ref(null);

    var timeline = vue.computed(function () {
        return model.timelineFor(room, day.value, 0);
    });

    function onSelect(from, to) {
        if (from === to) {
            return;
        }
        var start = from < to ? from : to;
        var end = from < to ? to : from;
        try {
            range.value = new Domain.TimeRange(new Domain.MinuteOfDay(start), new Domain.MinuteOfDay(end));
        } catch (error) {
            return;
        }
    }

    function onEdge(text, isStart) {
        var next;
        try {
            var minute = new Domain.MinuteOfDay(text);
            next = isStart
                ? new Domain.TimeRange(minute, range.value.end())
                : new Domain.TimeRange(range.value.start(), minute);
        } catch (error) {
            return;
        }
        range.value = next;
        modal.value = modal.value.withRange(next);
    }

    return {
        room: room,
        day: day,
        range: range,
        modal: modal,
        toast: toast,
        time: time,
        timeline: timeline,
        slots: vue.computed(function () {
            return timeline.value.painted(range.value).map(function (slot) {
                return slot.view();
            });
        }),
        available: vue.computed(function () {
            return timeline.value.accepts(range.value);
        }),
        days: vue.computed(function () {
            var selected = day.value.text();
            return props.payload.days.map(function (item) {
                return {
                    date: item.date,
                    label: item.label,
                    isToday: item.isToday,
                    selected: item.date === selected,
                };
            });
        }),
        rows: vue.computed(function () {
            return model.bookings.filter(function (booking) {
                return booking.room().code() === room.code()
                    && booking.date().text() === day.value.text()
                    && !hidden[booking.id()];
            }).map(function (booking) {
                return booking.view(model.user, model.clock);
            });
        }),
        duration: vue.computed(function () {
            return range.value.durationMinutes();
        }),
        nearestFound: vue.computed(function () {
            return timeline.value.nearestFree(range.value.durationMinutes()).found();
        }),
        modalView: vue.computed(function () {
            return modal.value ? modal.value.view() : null;
        }),
        onDay: function (date) {
            day.value = new Domain.CalendarDate(date);
            BX.Belveb.Booking.action('room.timeline', {
                code: room.code(),
                date: day.value.text(),
            });
        },
        onSelect: onSelect,
        onDuration: function (minutes) {
            try {
                range.value = range.value.withDuration(minutes);
            } catch (error) {
                toast.value = {kind: 'error', text: BX.message('BELVEB_BOOKING_TIME_BUSY')};
            }
        },
        onNearest: function () {
            var minutes = range.value.durationMinutes();
            var offer = timeline.value.nearestFree(minutes);
            if (!offer.found()) {
                toast.value = {kind: 'error', text: BX.message('BELVEB_BOOKING_TIME_BUSY')};
                return;
            }
            range.value = offer.range();
            BX.Belveb.Booking.action('booking.nearestFree', {
                code: room.code(),
                date: day.value.text(),
                duration: range.value.durationMinutes(),
            }).then(function (response) {
                var data = response.data || {};
                if (!data.found) {
                    toast.value = {kind: 'error', text: BX.message('BELVEB_BOOKING_TIME_BUSY')};
                    return;
                }
                range.value = new Domain.TimeRange(
                    new Domain.MinuteOfDay(data.timeFrom),
                    new Domain.MinuteOfDay(data.timeTo)
                );
            });
        },
        scrollToTime: function () {
            time.value.scrollIntoView({behavior: 'smooth', block: 'start'});
        },
        openConfirm: function () {
            var draft = new Domain.BookingDraft(
                room,
                model.user,
                day.value,
                range.value,
                '',
                '',
                new Domain.ParticipantList([model.user]),
                new Domain.SeriesRule('none', day.value, Domain.rules.horizonDays),
                timeline.value,
                model.clock,
                new Domain.NoBooking()
            );
            var result = draft.confirm();
            if (!result.accepted() && result.code() !== 'TITLE_REQUIRED') {
                toast.value = {kind: 'error', text: result.view().message};
                return;
            }
            modal.value = draft;
        },
        close: function () {
            modal.value = null;
        },
        submit: function () {
            var result = modal.value.confirm();
            if (!result.accepted()) {
                toast.value = {kind: 'error', text: result.view().message};
                return;
            }
            var booking = result.booking();
            BX.Belveb.Booking.action('booking.add', BX.Belveb.Booking.bookingFields(booking)).then(function (response) {
                var savedId = BX.Belveb.Booking.savedId(response);
                if (!savedId) {
                    toast.value = {kind: 'error', text: BX.message('BELVEB_BOOKING_ACTION_FAILED')};
                    return;
                }
                model.bookings.push(new Domain.Booking(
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
                ));
                toast.value = {kind: 'success', text: (response.data && response.data.message) || BX.message('BELVEB_BOOKING_BOOKED')};
                modal.value = null;
                BX.Belveb.Booking.action('room.timeline', {
                    code: room.code(),
                    date: day.value.text(),
                });
            }, function (response) {
                toast.value = {kind: 'error', text: BX.Belveb.Booking.actionError(response)};
            });
        },
        cancel: function (id) {
            var booking = model.bookings.find(function (item) {
                return item.id() === id;
            });
            if (!booking || !booking.canCancel(model.user, model.clock)) {
                return;
            }
            BX.Belveb.Booking.action('booking.cancel', {id: id}).then(function () {
                hidden[id] = true;
                toast.value = {kind: 'success', text: BX.message('BELVEB_BOOKING_CANCELLED_TOAST')};
                BX.Belveb.Booking.action('room.timeline', {
                    code: room.code(),
                    date: day.value.text(),
                });
            }, function (response) {
                toast.value = {kind: 'error', text: BX.Belveb.Booking.actionError(response)};
            });
        },
        onTitle: function (title) {
            modal.value = modal.value.withTitle(title);
        },
        onDescription: function (description) {
            modal.value = modal.value.withDescription(description);
        },
        onRepeat: function (rule) {
            modal.value = modal.value.withSeries(new Domain.SeriesRule(rule, day.value, Domain.rules.horizonDays));
        },
        onAdd: function (id) {
            var person = model.people.find(function (item) {
                return item.id() === id;
            });
            modal.value = modal.value.withParticipants(modal.value.draftParticipants.with(person));
        },
        onRemove: function (id) {
            var person = model.people.find(function (item) {
                return item.id() === id;
            });
            modal.value = modal.value.withParticipants(modal.value.draftParticipants.without(person));
        },
        onSpan: function (from, to) {
            onSelect(from, to);
            modal.value = modal.value.withRange(range.value);
        },
        onDate: function (text) {
            var date;
            try {
                date = new Domain.CalendarDate(text);
            } catch (error) {
                return;
            }
            day.value = date;
            modal.value = modal.value.withDate(date, model.timelineFor(room, date, 0));
        },
        onFrom: function (text) {
            onEdge(text, true);
        },
        onTo: function (text) {
            onEdge(text, false);
        },
    };
};
