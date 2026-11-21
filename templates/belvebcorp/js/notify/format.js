(function () {
    'use strict';

    BX.namespace('BX.Belveb.NotifyFormat');

    function message(key, replace) {
        var text = BX.message(key) || '';
        if (!replace) {
            return text;
        }
        Object.keys(replace).forEach(function (token) {
            text = text.split(token).join(String(replace[token]));
        });
        return text;
    }

    function stamp(iso) {
        var match = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/);
        if (!match) {
            return null;
        }
        return {
            y: +match[1],
            mo: +match[2],
            d: +match[3],
            h: +match[4],
            mi: +match[5],
            utc: Date.UTC(+match[1], +match[2] - 1, +match[3], +match[4], +match[5]),
        };
    }

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function dateLabel(parts, withYear) {
        var month = message('BELVEB_NOTIFY_FORMAT_MONTH_' + parts.mo);
        var label = parts.d + ' ' + month;
        return withYear ? label + ' ' + parts.y : label;
    }

    function plural(n, one, few, many) {
        var mod10 = n % 10;
        var mod100 = n % 100;
        if (mod10 === 1 && mod100 !== 11) {
            return one;
        }
        if (mod10 >= 2 && mod10 <= 4 && (mod100 < 10 || mod100 >= 20)) {
            return few;
        }
        return many;
    }

    BX.Belveb.NotifyFormat.plural = plural;

    BX.Belveb.NotifyFormat.relative = function (createdAt, nowIso, shiftMs) {
        var created = stamp(createdAt);
        var now = stamp(nowIso);
        if (!created || !now) {
            return '';
        }
        var elapsed = (now.utc + Math.max(0, Number(shiftMs) || 0)) - created.utc;
        var minutes = Math.floor(elapsed / 60000);
        if (minutes < 1) {
            return message('BELVEB_NOTIFY_FORMAT_JUST_NOW');
        }
        if (minutes < 60) {
            return message(plural(
                minutes,
                'BELVEB_NOTIFY_FORMAT_MINUTES_ONE',
                'BELVEB_NOTIFY_FORMAT_MINUTES_FEW',
                'BELVEB_NOTIFY_FORMAT_MINUTES_MANY'
            ), { '#N#': minutes });
        }
        var hours = Math.floor(minutes / 60);
        if (hours < 24) {
            var dayDiff = (Date.UTC(now.y, now.mo - 1, now.d) - Date.UTC(created.y, created.mo - 1, created.d)) / 86400000;
            if (dayDiff === 0) {
                return message(plural(
                    hours,
                    'BELVEB_NOTIFY_FORMAT_HOURS_ONE',
                    'BELVEB_NOTIFY_FORMAT_HOURS_FEW',
                    'BELVEB_NOTIFY_FORMAT_HOURS_MANY'
                ), { '#N#': hours });
            }
        }
        var time = pad(created.h) + ':' + pad(created.mi);
        var dayDiff2 = (Date.UTC(now.y, now.mo - 1, now.d) - Date.UTC(created.y, created.mo - 1, created.d)) / 86400000;
        if (dayDiff2 === 1) {
            return message('BELVEB_NOTIFY_FORMAT_YESTERDAY') + ' ' + message('BELVEB_NOTIFY_FORMAT_AT') + ' ' + time;
        }
        return dateLabel(created, created.y !== now.y) + ' ' + message('BELVEB_NOTIFY_FORMAT_AT') + ' ' + time;
    };

    BX.Belveb.NotifyFormat.absolute = function (createdAt) {
        var parts = stamp(createdAt);
        if (!parts) {
            return '';
        }
        return pad(parts.d) + '.' + pad(parts.mo) + '.' + parts.y + ' г., ' + pad(parts.h) + ':' + pad(parts.mi);
    };
})();
