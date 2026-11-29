<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_BOOKING_FORMAT')) {
    return;
}

define('BELVEB_BOOKING_FORMAT', true);
?>
<script data-skip-moving="true">
function bookingMinutes(from, to) {
    function total(value) {
        var bits = String(value || '').split(':');
        return Number(bits[0]) * 60 + Number(bits[1] || 0);
    }
    return total(to) - total(from);
}

function bookingHhmm(total) {
    var hour = Math.floor(total / 60);
    var minute = total % 60;
    return String(hour).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
}

// HH:MM options from `from` to `to` every `step` minutes; `extra` (the current value) is kept even when off the grid.
function bookingClocks(step, from, to, extra) {
    var cursor = bookingMinutes('00:00', from);
    var end = bookingMinutes('00:00', to);
    var list = [];
    while (cursor <= end) {
        list.push(bookingHhmm(cursor));
        cursor += step;
    }
    if (extra && list.indexOf(extra) < 0) {
        list.push(extra);
        list.sort();
    }
    return list;
}

function bookingDuration(from, to) {
    var minutes = bookingMinutes(from, to);
    if (minutes <= 0) {
        return '';
    }
    var hours = Math.floor(minutes / 60);
    var rest = minutes % 60;
    var hourWord = BX.message('BELVEB_BOOKING_HOUR_SHORT');
    var minuteWord = BX.message('BELVEB_BOOKING_MINUTE_SHORT');
    if (hours && rest) {
        return hours + ' ' + hourWord + ' ' + rest + ' ' + minuteWord;
    }
    if (hours) {
        return hours + ' ' + hourWord;
    }
    return rest + ' ' + minuteWord;
}

function bookingShortName(name) {
    var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (parts.length < 2) {
        return parts[0] || '';
    }
    return parts[0] + ' ' + parts.slice(1).map(function (part) {
        return part.charAt(0) + '.';
    }).join('');
}

// shortcut: browser copy of Avatar::initials, update both when the letter rule changes
function bookingInitials(name) {
    var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    function letter(part) {
        var match = String(part || '').match(/\p{L}/u);
        return match ? match[0].toLocaleUpperCase() : '';
    }
    if (parts.length < 2) {
        return letter(parts[0]);
    }
    return letter(parts[0]) + letter(parts[1]);
}

function bookingWeekIndex(text) {
    var parts = String(text || '').split('.');
    var date = new Date(Number(parts[2]), Number(parts[1]) - 1, Number(parts[0]));
    var day = date.getDay();
    return day === 0 ? 7 : day;
}

if (bookingMinutes('14:00', '15:30') !== 90 || bookingHhmm(90) !== '01:30') {
    throw new Error('booking duration');
}
if (bookingShortName('Меркулов Евгений Павлович') !== 'Меркулов Е.П.' || bookingInitials('Меркулов Евгений') !== 'МЕ') {
    throw new Error('booking name');
}
if (bookingWeekIndex('21.09.2026') !== 1) {
    throw new Error('booking weekday');
}
</script>
