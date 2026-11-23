<?php

namespace Belveb\Welcome;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;

Loc::loadMessages(__FILE__);

/**
 * The seven-day window a newcomer stays on the board. No storage.
 */
final class Period
{
    public static function today(): Date
    {
        return new Date();
    }

    /**
     * @return array{from: Date, to: Date}
     */
    public static function window(Date $today, string $period): array
    {
        $to = self::copy($today);
        $from = $period === 'today' ? self::copy($today) : self::shift($today, -6);

        return ['from' => $from, 'to' => $to];
    }

    public static function contains(Date $start, Date $from, Date $to): bool
    {
        $day = $start->format('Y-m-d');

        return $day >= $from->format('Y-m-d') && $day <= $to->format('Y-m-d');
    }

    public static function label(Date $start, Date $today): string
    {
        if ($start->format('Y-m-d') === $today->format('Y-m-d')) {
            return (string) Loc::getMessage('BELVEB_WELCOME_FIRST_DAY');
        }

        return (string) Loc::getMessage('BELVEB_WELCOME_SINCE', [
            '#DAY#' => $start->format('j'),
            '#MONTH#' => (string) Loc::getMessage('BELVEB_WELCOME_MONTH_' . (int) $start->format('n')),
        ]);
    }

    public static function fromMixed(mixed $value): ?Date
    {
        if ($value instanceof Date) {
            return self::copy($value);
        }
        if ($value instanceof \DateTimeInterface) {
            return new Date($value->format('Y-m-d'), 'Y-m-d');
        }
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $trimmed = trim((string) $value);
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $trimmed, $match) === 1) {
            return new Date($match[1], 'Y-m-d');
        }
        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})/', $trimmed, $match) === 1) {
            return new Date($match[3] . '-' . $match[2] . '-' . $match[1], 'Y-m-d');
        }

        return null;
    }

    public static function copy(Date $date): Date
    {
        return new Date($date->format('Y-m-d'), 'Y-m-d');
    }

    public static function shift(Date $date, int $days): Date
    {
        $next = self::copy($date);
        if ($days !== 0) {
            $next->add($days . ' days');
        }

        return $next;
    }
}
