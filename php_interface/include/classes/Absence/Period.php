<?php

namespace Belveb\Absence;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;

Loc::loadMessages(__FILE__);

/**
 * Date window and captions for the public board. No storage.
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
    public static function window(Date $selected, string $period): array
    {
        $from = self::fromMixed($selected) ?? self::today();
        $to = new Date($from->format('Y-m-d'), 'Y-m-d');
        if ($period === 'week') {
            $to->add('6 days');
        }

        return ['from' => $from, 'to' => $to];
    }

    public static function overlaps(Date $from, ?Date $to, Date $windowFrom, Date $windowTo): bool
    {
        return $from->getTimestamp() <= $windowTo->getTimestamp()
            && ($to === null || $to->getTimestamp() >= $windowFrom->getTimestamp());
    }

    /** Whether two absence intervals share at least one day (open end = no upper bound). */
    public static function intersects(Date $from, ?Date $to, Date $otherFrom, ?Date $otherTo): bool
    {
        $beforeOtherEnd = $otherTo === null || $from->getTimestamp() <= $otherTo->getTimestamp();
        $otherBeforeEnd = $to === null || $otherFrom->getTimestamp() <= $to->getTimestamp();

        return $beforeOtherEnd && $otherBeforeEnd;
    }

    /**
     * @return array{kind: 'until'|'starts'|'open', days: int, text: string}
     */
    public static function caption(Date $selected, Date $from, ?Date $to): array
    {
        $selected = self::fromMixed($selected) ?? self::today();
        $from = self::fromMixed($from) ?? $selected;
        $to = $to === null ? null : self::fromMixed($to);

        if ($from->getTimestamp() <= $selected->getTimestamp() && $to === null) {
            return [
                'kind' => 'open',
                'days' => 0,
                'text' => self::phrase('BELVEB_ABSENCE_CAPTION_OPEN'),
            ];
        }
        if (
            $from->getTimestamp() <= $selected->getTimestamp()
            && $to !== null
            && $to->getTimestamp() >= $selected->getTimestamp()
        ) {
            $days = self::between($selected, $to);
            if ($days === 0) {
                return [
                    'kind' => 'until',
                    'days' => 0,
                    'text' => self::phrase('BELVEB_ABSENCE_CAPTION_TODAY'),
                ];
            }

            return [
                'kind' => 'until',
                'days' => $days,
                'text' => self::until($days),
            ];
        }

        $days = max(1, self::between($selected, $from));

        return [
            'kind' => 'starts',
            'days' => $days,
            'text' => self::phrase('BELVEB_ABSENCE_CAPTION_STARTS', [
                '#N#' => (string) $days,
                '#DAYS#' => self::daysWord($days),
            ]),
        ];
    }

    public static function label(Date $from, ?Date $to): string
    {
        $fromText = $from->format('d.m.Y');
        if ($to === null) {
            return self::phrase('BELVEB_ABSENCE_PERIOD_OPEN', ['#FROM#' => $fromText]);
        }

        return self::phrase('BELVEB_ABSENCE_PERIOD_RANGE', [
            '#FROM#' => $fromText,
            '#TO#' => $to->format('d.m.Y'),
        ]);
    }

    public static function daysWord(int $count): string
    {
        $count = abs($count) % 100;
        $last = $count % 10;
        if ($count > 10 && $count < 20) {
            return self::phrase('BELVEB_ABSENCE_DAY_MANY');
        }
        if ($last > 1 && $last < 5) {
            return self::phrase('BELVEB_ABSENCE_DAY_FEW');
        }
        if ($last === 1) {
            return self::phrase('BELVEB_ABSENCE_DAY_ONE');
        }

        return self::phrase('BELVEB_ABSENCE_DAY_MANY');
    }

    public static function fromMixed(mixed $value): ?Date
    {
        if ($value instanceof Date) {
            return new Date($value->format('Y-m-d'), 'Y-m-d');
        }
        if ($value instanceof \DateTimeInterface) {
            return new Date($value->format('Y-m-d'), 'Y-m-d');
        }
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $trimmed = trim((string) $value);
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $trimmed, $match) === 1) {
            return self::parse($match[1], '!Y-m-d');
        }
        if (preg_match('/^(\d{2}\.\d{2}\.\d{4})/', $trimmed, $match) === 1) {
            return self::parse($match[1], '!d.m.Y');
        }

        return null;
    }

    public static function iso(Date $date): string
    {
        return $date->format('Y-m-d');
    }

    private static function until(int $days): string
    {
        return self::phrase('BELVEB_ABSENCE_CAPTION_UNTIL', [
            '#N#' => (string) $days,
            '#DAYS#' => self::daysWord($days),
        ]);
    }

    private static function between(Date $earlier, Date $later): int
    {
        $start = new \DateTimeImmutable($earlier->format('Y-m-d'));
        $end = new \DateTimeImmutable($later->format('Y-m-d'));

        return (int) $start->diff($end)->days;
    }

    private static function parse(string $value, string $format): ?Date
    {
        $date = \DateTimeImmutable::createFromFormat($format, $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors['warning_count'] ?? 0) > 0
            || ($errors['error_count'] ?? 0) > 0
        ) {
            return null;
        }

        return new Date($date->format('Y-m-d'), 'Y-m-d');
    }

    /**
     * @param array<string, string> $replace
     */
    private static function phrase(string $code, array $replace = []): string
    {
        $message = Loc::getMessage($code, $replace);

        return is_string($message) && $message !== '' ? $message : $code;
    }
}
