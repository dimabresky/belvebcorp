<?php

namespace Belveb\Birthday;

use Bitrix\Main\Type\Date;

/**
 * Birthday dates. A celebration exists only on the real day of that year.
 * 29 February is skipped when the year is not a leap year.
 */
final class Calendar
{
    public static function occurrence(Date $birthday, int $year): ?Date
    {
        $month = (int) $birthday->format('n');
        $day = (int) $birthday->format('j');
        if (!checkdate($month, $day, $year)) {
            return null;
        }

        return new Date(sprintf('%04d-%02d-%02d', $year, $month, $day), 'Y-m-d');
    }

    /**
     * The next celebration on or after today. A past day this year is next year's date.
     */
    public static function nearestOccurrence(Date $birthday, Date $today): ?Date
    {
        $year = (int) $today->format('Y');
        for ($shift = 0; $shift < 8; $shift++) {
            $occurrence = self::occurrence($birthday, $year + $shift);
            if ($occurrence !== null && self::compare($occurrence, $today) >= 0) {
                return $occurrence;
            }
        }

        return null;
    }

    /**
     * open only on the celebration day. done wins over every other state.
     */
    public static function state(Date $occurrence, Date $today, bool $done, bool $self): string
    {
        if ($done) {
            return 'done';
        }
        if ($self) {
            return 'self';
        }
        $order = self::compare($occurrence, $today);
        if ($order === 0) {
            return 'open';
        }

        return $order > 0 ? 'future' : 'closed';
    }

    /**
     * @return array{0: Date, 1: Date}
     */
    public static function range(string $period, Date $today): array
    {
        if ($period === 'week') {
            return [self::copy($today), self::shift($today, 6)];
        }
        if ($period === 'month') {
            $start = new Date($today->format('Y-m') . '-01', 'Y-m-d');

            return [$start, new Date($today->format('Y-m-') . $start->format('t'), 'Y-m-d')];
        }

        return [self::copy($today), self::copy($today)];
    }

    public static function isToday(?Date $birthday, Date $today): bool
    {
        if ($birthday === null) {
            return false;
        }
        $occurrence = self::occurrence($birthday, (int) $today->format('Y'));

        return $occurrence !== null && self::compare($occurrence, $today) === 0;
    }

    /**
     * Russian plural slot: 1 colleague, 2 colleagues, 5 colleagues.
     */
    public static function colleagues(int $count): int
    {
        $n = abs($count) % 100;
        $n1 = $n % 10;
        if ($n > 10 && $n < 20) {
            return 5;
        }
        if ($n1 > 1 && $n1 < 5) {
            return 2;
        }
        if ($n1 === 1) {
            return 1;
        }

        return 5;
    }

    public static function compare(Date $left, Date $right): int
    {
        return $left->format('Y-m-d') <=> $right->format('Y-m-d');
    }

    public static function shift(Date $date, int $days): Date
    {
        $next = self::copy($date);
        if ($days !== 0) {
            $next->add($days . ' days');
        }

        return $next;
    }

    public static function copy(Date $date): Date
    {
        return new Date($date->format('Y-m-d'), 'Y-m-d');
    }
}
