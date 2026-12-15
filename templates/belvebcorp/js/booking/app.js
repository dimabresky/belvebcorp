BX.namespace('Booking');

BX.Booking.action = function (name, data) {
    return BX.ajax.runComponentAction(BX.Booking.component, name, {
        mode: 'class',
        signedParameters: BX.Booking.signedParameters || '',
        data: data || {},
    });
};

BX.Booking.actionError = function (response) {
    var errors = response && response.errors;
    if (errors && errors[0] && errors[0].message) {
        return errors[0].message;
    }

    return BX.message('BELVEB_BOOKING_ACTION_FAILED');
};

// Completed/cancelled rows first, newest id first; past booked rows keep ascending id order.
BX.Booking.sortPreviousRows = function (rows) {
    var pastBooked = [];
    var closed = [];
    (rows || []).forEach(function (row) {
        if (row.status === 'completed' || row.status === 'cancelled') {
            closed.push(row);
            return;
        }
        pastBooked.push(row);
    });
    closed.sort(function (left, right) {
        return Number(right.id) - Number(left.id);
    });

    return closed.concat(pastBooked);
};

BX.Booking.mount = function (payload, root) {
    var start = function () {
        BX.Booking.component = payload.component || '';
        BX.Booking.signedParameters = payload.signedParameters || '';
        var rules = payload.rules || {};
        BX.Booking.Domain.rules = {
            horizonDays: rules.horizonDays || 90,
            cancelBefore: rules.cancelBefore || 0,
            minDuration: rules.minDuration || 30,
        };
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp({
            data: function () {
                return {payload: payload};
            },
            template: root,
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        if (BX.BelvebModal) {
            BX.BelvebModal.install(app);
        }
        if (BX.Booking.app) {
            BX.Booking.app.unmount();
            BX.Booking.app = null;
        }
        app.mount('#booking-app');
        BX.Booking.app = app;
    };
    // The bundle reads BX.Vue3 as it runs, so it has to load after ui.vue3.
    if (BX.BelvebModal || !BX.Booking.modalJs) {
        start();
        return;
    }
    BX.loadScript(BX.Booking.modalJs, start);
};

BX.Booking.keep = function (model, row) {
    var stored = new BX.Booking.Domain.ViewMapper().booking(row, model.rooms, model.people);
    var index = model.bookings.findIndex(function (item) {
        return item.id() === stored.id();
    });
    if (index >= 0) {
        model.bookings.splice(index, 1, stored);
        return;
    }
    model.bookings.push(stored);
};

// Moves the model to the server clock so "past" checks follow real time while a dialog stays open.
BX.Booking.applyClock = function (model, clock) {
    if (!clock || !clock.date || !clock.time) {
        return;
    }
    model.clock = new BX.Booking.Domain.FixedClock(
        new BX.Booking.Domain.CalendarDate(clock.date),
        new BX.Booking.Domain.MinuteOfDay(clock.time)
    );
};

BX.Booking.replaceDay = function (model, room, date, rows) {
    model.bookings = model.bookings.filter(function (booking) {
        return booking.room().code() !== room.code() || booking.date().text() !== date.text();
    });
    rows.forEach(function (row) {
        BX.Booking.keep(model, row);
    });
};

BX.Booking.loadDay = function (model, room, date, ignoreId) {
    return BX.Booking.action('timeline', {
        code: room.code(),
        date: date.text(),
        ignoreId: ignoreId || 0,
    }).then(function (response) {
        var bookings = response && response.status === 'success' && response.data
            ? response.data.bookings
            : null;
        if (!Array.isArray(bookings)) {
            return false;
        }
        BX.Booking.applyClock(model, response.data.clock);
        BX.Booking.replaceDay(model, room, date, bookings);
        return true;
    }, function () {
        return false;
    });
};

// Next day after `date` (within `horizon` days) that can host the range, else its nearest window.
// Days whose bookings are not loaded into the model look free, so load them first.
BX.Booking.nextFreeDay = function (model, room, date, range, horizon) {
    var days = horizon || 14;
    for (var offset = 1; offset <= days; offset++) {
        var day = date.plusDays(offset);
        var timeline = model.timelineFor(room, day, 0);
        if (timeline.accepts(range)) {
            return {date: day, range: range};
        }
        var found = timeline.nearestFree(range.durationMinutes(), range.start());
        if (found.found()) {
            return {date: day, range: found.range()};
        }
    }

    return null;
};

// Loads `days` (1-14) dates of a room at once; resolves to the response data ({bookings, clock}) or null on failure.
BX.Booking.loadRange = function (model, room, date, days, ignoreId) {
    days = days > 0 ? Math.min(Math.floor(days), 14) : 1;

    return BX.Booking.action('timeline', {
        code: room.code(),
        date: date.text(),
        days: days,
        ignoreId: ignoreId || 0,
    }).then(function (response) {
        var data = response && response.status === 'success' ? response.data : null;
        if (!data || !Array.isArray(data.bookings)) {
            return null;
        }
        var end = date.plusDays(days);
        model.bookings = model.bookings.filter(function (booking) {
            return booking.room().code() !== room.code()
                || booking.date().compare(date) < 0
                || booking.date().compare(end) >= 0;
        });
        BX.Booking.applyClock(model, data.clock);
        data.bookings.forEach(function (row) {
            BX.Booking.keep(model, row);
        });
        return data;
    }, function () {
        return null;
    });
};

BX.Booking.savedId = function (response) {
    var booking = response && response.data && response.data.booking;

    return booking && booking.id ? booking.id : 0;
};

BX.Booking.endOfDayState = function (timeline, timeFrom) {
    if (!timeline || !timeFrom) {
        return {
            enabled: false,
            reason: 'short',
            from: '',
            to: '',
        };
    }
    try {
        return timeline.endOfDayState(new BX.Booking.Domain.MinuteOfDay(timeFrom));
    } catch (error) {
        return {
            enabled: false,
            reason: 'short',
            from: timeFrom,
            to: '',
        };
    }
};

BX.Booking.endOfDayTooltip = function (state) {
    if (!state) {
        return '';
    }
    if (state.reason === 'busy') {
        return BX.message('BELVEB_BOOKING_UNTIL_DAY_BUSY')
            .replace('#FROM#', state.busyFrom || '')
            .replace('#TO#', state.busyTo || '');
    }
    if (state.reason === 'past') {
        return BX.message('BELVEB_BOOKING_UNTIL_DAY_PAST');
    }
    if (state.reason === 'short') {
        var min = (BX.Booking.Domain.rules && BX.Booking.Domain.rules.minDuration) || 30;
        return BX.message('BELVEB_BOOKING_UNTIL_DAY_SHORT').replace('#MIN#', String(min));
    }

    return '';
};

BX.Booking.fitRange = function (from, to, workTo) {
    function minutes(hhmm) {
        var parts = hhmm.split(':');
        return Number(parts[0]) * 60 + Number(parts[1]);
    }

    var start = new BX.Booking.Domain.MinuteOfDay(from);
    var endTotal = Math.min(minutes(to), minutes(workTo));
    if (endTotal <= start.total()) {
        return null;
    }
    var hour = Math.floor(endTotal / 60);
    var minute = endTotal % 60;

    return new BX.Booking.Domain.TimeRange(
        start,
        new BX.Booking.Domain.MinuteOfDay(String(hour).padStart(2, '0') + ':' + String(minute).padStart(2, '0'))
    );
};

BX.Booking.bookingFields = function (booking) {
    return {
        room: booking.room().code(),
        date: booking.date().text(),
        timeFrom: booking.range().start().text(),
        timeTo: booking.range().end().text(),
        title: booking.title(),
        description: booking.description(),
        participants: booking.participants().view().map(function (person) {
            return person.id;
        }),
        repeat: booking.series().rule(),
    };
};
