// Assert-based self-check of the booking Timeline domain. Run: node local/tools/booking-domain-check.js
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const BX = {
    namespace(name) {
        return name.split('.').reduce((node, part) => (node[part] = node[part] || {}), BX);
    },
};
const context = vm.createContext({BX, Number, Math, Date, Error, Infinity});
const dir = path.join(__dirname, '../templates/belvebcorp/js/booking');
['values.js', 'people.js', 'schedule.js', 'app.js'].forEach((file) => {
    vm.runInContext(fs.readFileSync(path.join(dir, file), 'utf8'), context, {filename: file});
});

const D = BX.Booking.Domain;
D.rules = {minDuration: 30};
const time = (value) => new D.MinuteOfDay(value);
const range = (from, to) => new D.TimeRange(time(from), time(to));
const grid = new D.Grid(time('08:00'), time('19:00'), 30);
const me = new D.Person(1, 'Me');
const other = new D.Person(2, 'Иванова Ольга');
const monday = new D.CalendarDate('16.11.2026');
const past = new D.FixedClock(new D.CalendarDate('01.01.2026'), time('09:00'));

let nextId = 1;
const booking = (organizer, from, to, day) => new D.Booking(
    nextId++, null, organizer, day || monday, range(from, to), 'Обзор бюджета', '', null, 'booked', null, 0
);
const timeline = (bookings, clock, day) => new D.Timeline(grid, bookings, me, day || monday, clock || past);
const text = (found) => (found.found() ? found.range().label() : null);

// Partial overlap: 10:30-12:00 against 10:00-11:00.
let result = timeline([booking(other, '10:00', '11:00')]).analyze(range('10:30', '12:00'));
assert.strictEqual(result.kind(), 'busy');
assert.strictEqual(result.view().hits[0].overlapFrom, '10:30');
assert.strictEqual(result.view().hits[0].overlapTo, '11:00');
assert.strictEqual(result.view().hits[0].overlapMinutes, 30);

// Touching edges is not a conflict.
assert.strictEqual(timeline([booking(other, '10:00', '11:00')]).analyze(range('11:00', '12:00')).kind(), 'free');

// Only own bookings in the way -> mine; one foreign booking -> busy.
assert.strictEqual(timeline([booking(me, '16:00', '17:00')]).analyze(range('16:00', '17:00')).kind(), 'mine');
assert.strictEqual(
    timeline([booking(me, '16:00', '17:00'), booking(other, '17:00', '18:00')]).analyze(range('16:30', '17:30')).kind(),
    'busy'
);

// Whole day booked -> full, no nearest slot.
const full = timeline([booking(other, '08:00', '19:00')]);
assert.strictEqual(full.hasFree(), false);
assert.strictEqual(full.analyze(range('10:00', '11:00')).kind(), 'full');
assert.strictEqual(full.nearestFree(60).found(), false);

// Today 14:37: earliest start is 15:00, earlier ranges are past.
const now = new D.FixedClock(monday, time('14:37'));
assert.strictEqual(timeline([], now).analyze(range('14:00', '15:00')).kind(), 'past');
assert.strictEqual(text(timeline([], now).nearestFree(60)), '15:00 – 16:00');

// Past empty range -> unavailable; same range with a booking -> busy (actual occupancy).
assert.strictEqual(timeline([], now).rangeAvailability(range('10:00', '11:00')), 'unavailable');
assert.strictEqual(
    timeline([booking(other, '10:00', '11:00')], now).rangeAvailability(range('10:00', '11:00')),
    'busy'
);
const pastSlot = timeline([], now).slots().map((slot) => slot.view()).find((slot) => slot.from === '10:00');
assert.strictEqual(pastSlot.state, 'past');
const busySlot = timeline([booking(other, '10:00', '11:00')], now).slots().map((slot) => slot.view()).find((slot) => slot.from === '10:00');
assert.strictEqual(busySlot.state, 'busy');
// Cell that contains "now" stays `now`, not grey unavailable past.
const nowCell = timeline([], now).slots().map((slot) => slot.view()).find((slot) => slot.from === '14:30');
assert.strictEqual(nowCell.state, 'now');

// Nearest slot is measured from the anchor, not from the day start.
const busyAround = [booking(other, '08:00', '09:00'), booking(other, '12:00', '19:00')];
assert.strictEqual(text(timeline(busyAround).nearestFree(60)), '09:00 – 10:00');
assert.strictEqual(text(timeline(busyAround).nearestFree(60, time('11:30'))), '11:00 – 12:00');
// A tie prefers the later start.
assert.strictEqual(text(timeline([]).nearestFree(60, time('10:15'))), '10:30 – 11:30');

// Falls back to a shorter window.
const hole = [booking(other, '08:00', '11:00'), booking(other, '12:00', '19:00')];
assert.strictEqual(text(timeline(hole).nearestFree(90, time('10:30'))), '11:00 – 12:00');

// nextFreeDay: same time next day, else nearest window, else null.
const model = {
    rows: [booking(other, '10:00', '11:00', monday.plusDays(1))],
    timelineFor(room, day) {
        return timeline(this.rows.filter((row) => row.date().compare(day) === 0), past, day);
    },
};
let next = BX.Booking.nextFreeDay(model, null, monday, range('10:30', '12:00'), 14);
assert.strictEqual(next.date.text(), '17.11.2026');
assert.strictEqual(next.range.label(), '11:00 – 12:30');
model.rows = [booking(other, '08:00', '19:00', monday.plusDays(1))];
next = BX.Booking.nextFreeDay(model, null, monday, range('10:30', '12:00'), 14);
assert.strictEqual(next.date.text(), '18.11.2026');
model.rows = [];
assert.strictEqual(BX.Booking.nextFreeDay(model, null, monday, range('10:30', '12:00')).date.text(), '17.11.2026');
assert.strictEqual(BX.Booking.nextFreeDay({timelineFor: () => full}, null, monday, range('10:00', '11:00'), 3), null);

// Draft view: analysis with the nearest slot, shorter window flagged.
const roomRow = {code: 'r1', capacity: 10, grid: {workFrom: '08:00', workTo: '19:00', stepMinutes: 30}};
const draftFor = (bookings, from, to) => new D.BookingDraft(
    new D.Room(roomRow), me, monday, range(from, to), 'T', '', new D.ParticipantList([me]),
    new D.SeriesRule('none', monday, 90), timeline(bookings), past, new D.NoBooking()
);
let view = draftFor([booking(other, '10:00', '11:00')], '10:30', '12:00').view();
assert.strictEqual(view.analysis.kind, 'busy');
assert.strictEqual(view.analysis.nearest.from, '11:00');
assert.strictEqual(view.analysis.nearest.shorter, false);
assert.strictEqual(view.canSubmit, false);
view = draftFor([booking(other, '08:00', '11:00'), booking(other, '12:00', '19:00')], '10:30', '12:00').view();
assert.strictEqual(view.analysis.nearest.minutes, 60);
assert.strictEqual(view.analysis.nearest.shorter, true);
view = new D.BookingDraft(
    new D.Room(roomRow), me, monday, range('14:00', '15:00'), 'T', '', new D.ParticipantList([me]),
    new D.SeriesRule('none', monday, 90), timeline([], now), now, new D.NoBooking()
).view();
assert.strictEqual(view.analysis.kind, 'past');
assert.strictEqual(view.analysis.now, '14:37');
assert.strictEqual(view.analysis.earliest, '15:00');
assert.strictEqual(view.analysis.nearest.from, '15:00');
view = draftFor([booking(other, '08:00', '19:00')], '10:30', '12:00').view();
assert.strictEqual(view.analysis.kind, 'full');
assert.strictEqual(view.analysis.nearest, null);
view = draftFor([], '10:30', '12:00').view();
assert.strictEqual(view.analysis.kind, 'free');
assert.strictEqual(view.analysis.nearest, null);

// Participant count is not limited by room capacity.
const smallRoom = {code: 'r2', capacity: 2, grid: roomRow.grid};
const crowd = new D.ParticipantList([
    new D.Person(1, 'Me'),
    new D.Person(2, 'A'),
    new D.Person(3, 'B'),
    new D.Person(4, 'C'),
]);
const overCapacityDraft = new D.BookingDraft(
    new D.Room(smallRoom), me, monday, range('10:00', '11:00'), 'Large meeting', '', crowd,
    new D.SeriesRule('none', monday, 90), timeline([]), past, new D.NoBooking()
);
assert.strictEqual(overCapacityDraft.confirm().accepted(), true);
assert.strictEqual(overCapacityDraft.view().canSubmit, true);

const sorted = BX.Booking.sortPreviousRows([
    {id: 3, status: 'completed'},
    {id: 10, status: 'booked'},
    {id: 7, status: 'cancelled'},
    {id: 5, status: 'booked'},
    {id: 9, status: 'completed'},
]);
const sortLabels = sorted.map((row) => row.id + ':' + row.status).join(',');
assert.strictEqual(sortLabels, '9:completed,7:cancelled,3:completed,10:booked,5:booked');

// Until end of day: free interval to workTo.
let eod = timeline([], past).endOfDayState(time('10:00'));
assert.strictEqual(eod.enabled, true);
assert.strictEqual(eod.from, '10:00');
assert.strictEqual(eod.to, '19:00');

// Past selected start on today shifts to the nearest free grid slot after now.
const todayNow = new D.FixedClock(monday, time('14:37'));
eod = timeline([], todayNow).endOfDayState(time('10:00'));
assert.strictEqual(eod.enabled, true);
assert.strictEqual(eod.from, '15:00');
assert.strictEqual(eod.to, '19:00');

// Conflicting booking inside the end-of-day window.
eod = timeline([booking(other, '15:00', '16:00')], past).endOfDayState(time('14:00'));
assert.strictEqual(eod.enabled, false);
assert.strictEqual(eod.reason, 'busy');
assert.strictEqual(eod.busyFrom, '15:00');
assert.strictEqual(eod.busyTo, '16:00');

// Less than min duration left today.
const late = new D.FixedClock(monday, time('18:45'));
eod = timeline([], late).endOfDayState(time('18:45'));
assert.strictEqual(eod.enabled, false);
assert.strictEqual(eod.reason, 'short');

// Editing: the booking being changed must not block itself.
const mineId = 700;
const mineBooking = new D.Booking(
    mineId, null, me, monday, range('14:00', '15:00'), 'Mine', '', null, 'booked', null, 0
);
eod = timeline([mineBooking], past, monday).ignore(mineId).endOfDayState(time('14:00'));
assert.strictEqual(eod.enabled, true);
assert.strictEqual(eod.from, '14:00');

console.log('booking domain: ok');
