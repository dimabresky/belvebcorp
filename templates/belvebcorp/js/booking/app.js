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

BX.Booking.mount = function (payload, root) {
    var start = function () {
        BX.Booking.component = payload.component || '';
        BX.Booking.signedParameters = payload.signedParameters || '';
        var rules = payload.rules || {};
        BX.Booking.Domain.rules = {
            horizonDays: rules.horizonDays || 90,
            cancelBefore: rules.cancelBefore || 0,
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
        app.mount('#booking-app');
    };
    // The bundle reads BX.Vue3 as it runs, so it has to load after ui.vue3.
    if (BX.BelvebModal || !BX.Booking.modalJs) {
        start();
        return;
    }
    BX.loadScript(BX.Booking.modalJs, start);
};

BX.Booking.savedId = function (response) {
    var booking = response && response.data && response.data.booking;

    return booking && booking.id ? booking.id : 0;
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
