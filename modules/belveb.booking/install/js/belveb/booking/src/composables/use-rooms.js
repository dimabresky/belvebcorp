BX.Belveb.Booking.useRooms = function (props) {
    var vue = BX.Vue3;
    var Domain = BX.Belveb.Booking.Domain;
    var model = new Domain.ViewMapper().capture(props.payload);
    var filter = vue.ref(model.filter);
    var applied = vue.ref(false);
    var serverRooms = vue.ref(null);

    function replace(next) {
        filter.value = next;
    }

    function reload() {
        var query = filter.value.view();
        applied.value = true;
        BX.Belveb.Booking.action('room.list', {
            date: query.date,
            timeFrom: query.timeFrom,
            timeTo: query.timeTo,
            participants: query.participants,
            floor: query.floor,
            type: query.type,
        }).then(function (response) {
            serverRooms.value = response.data.rooms || [];
        });
    }

    return {
        filter: filter,
        filterView: vue.computed(function () {
            return filter.value.view();
        }),
        rooms: vue.computed(function () {
            if (applied.value && serverRooms.value) {
                return serverRooms.value;
            }
            if (!applied.value) {
                return model.rooms.map(function (room) {
                    return room.view();
                });
            }

            return model.rooms.filter(function (room) {
                return filter.value.matches(room, model.timelineFor(room, filter.value.date()));
            }).map(function (room) {
                return room.view();
            });
        }),
        onDate: function (date) {
            replace(filter.value.withDate(new Domain.CalendarDate(date)));
        },
        onDuration: function (minutes) {
            replace(filter.value.withRange(filter.value.range().withDuration(minutes)));
        },
        onParticipants: function (count) {
            replace(filter.value.withParticipants(count));
        },
        onFloor: function (floor) {
            replace(filter.value.withFloor(floor));
            reload();
        },
        onType: function (type) {
            replace(filter.value.withType(type));
            reload();
        },
        onSearch: reload,
        onReset: function () {
            filter.value = model.filter;
            applied.value = false;
            serverRooms.value = null;
        },
    };
};
