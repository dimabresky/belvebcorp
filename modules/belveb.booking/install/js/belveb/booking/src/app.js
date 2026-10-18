BX.namespace('Belveb.Booking');

BX.Belveb.Booking.action = function (name, data) {
    return BX.ajax.runAction('belveb:booking.' + name, {data: data || {}});
};

BX.Belveb.Booking.actionError = function (response) {
    var errors = response && response.errors;
    if (errors && errors[0] && errors[0].message) {
        return errors[0].message;
    }

    return BX.message('BELVEB_BOOKING_ACTION_FAILED');
};

BX.Belveb.Booking.mount = function (payload) {
    var rules = payload.rules || {};
    BX.Belveb.Booking.Domain.rules = {
        horizonDays: rules.horizonDays || 90,
        cancelBefore: rules.cancelBefore || 0,
    };
    var tags = {
        rooms: 'belveb-booking-rooms-list',
        my: 'belveb-booking-my-bookings',
        room: 'belveb-booking-room-detail',
    };
    var tag = tags[payload.page] || tags.rooms;
    var bitrixVue = BX.Vue3.BitrixVue;
    var app = bitrixVue.createApp({
        data: function () {
            return {payload: payload};
        },
        template: '<' + tag + ' :payload="payload"></' + tag + '>',
    });
    Object.keys(bitrixVue.components).forEach(function (name) {
        app.component(name, bitrixVue.getMutableComponent(name));
    });
    app.mount('#belveb-booking-app');
};

BX.Belveb.Booking.savedId = function (response) {
    var booking = response && response.data && response.data.booking;

    return booking && booking.id ? booking.id : 0;
};

BX.Belveb.Booking.bookingFields = function (booking) {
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
