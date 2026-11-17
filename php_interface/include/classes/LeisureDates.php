<?php

namespace Belveb;

/**
 * Event start and end are Bitrix date-time properties. The public filter is a day range.
 */
final class LeisureDates
{
    /**
     * @return array<int|string, mixed>
     */
    public static function elementFilter(string $from, string $to): array
    {
        if ($from === '' && $to === '') {
            return [];
        }
        $fromBound = ($from !== '' ? $from : '1970-01-01') . ' 00:00:00';
        $toBound = ($to !== '' ? $to : '2999-12-31') . ' 23:59:59';

        return [[
            'LOGIC' => 'OR',
            [
                '<=PROPERTY_DATE_START' => $toBound,
                '>=PROPERTY_DATE_END' => $fromBound,
            ],
            [
                'PROPERTY_DATE_END' => false,
                '>=PROPERTY_DATE_START' => $fromBound,
                '<=PROPERTY_DATE_START' => $toBound,
            ],
        ]];
    }

    public static function label(string $startRaw, string $endRaw): string
    {
        $start = self::parse($startRaw);
        if (!$start instanceof \DateTimeImmutable) {
            return '';
        }
        $end = self::parse($endRaw);
        if ($end instanceof \DateTimeImmutable && $end->format('Y-m-d') !== $start->format('Y-m-d')) {
            return $start->format('d.m.Y') . ' - ' . $end->format('d.m.Y');
        }
        if ($start->format('H:i') !== '00:00') {
            $months = [
                1 => 'января',
                2 => 'февраля',
                3 => 'марта',
                4 => 'апреля',
                5 => 'мая',
                6 => 'июня',
                7 => 'июля',
                8 => 'августа',
                9 => 'сентября',
                10 => 'октября',
                11 => 'ноября',
                12 => 'декабря',
            ];

            return $start->format('j') . ' ' . $months[(int) $start->format('n')] . ', ' . $start->format('H:i');
        }

        return $start->format('d.m.Y');
    }

    public static function covers(string $startRaw, string $endRaw, string $from, string $to): bool
    {
        if ($from === '' && $to === '') {
            return true;
        }
        $start = self::parse($startRaw);
        if (!$start instanceof \DateTimeImmutable) {
            return false;
        }
        $end = self::parse($endRaw) ?? $start;
        if ($from !== '') {
            $rangeFrom = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $from . ' 00:00:00');
            if ($rangeFrom instanceof \DateTimeImmutable && $end < $rangeFrom) {
                return false;
            }
        }
        if ($to !== '') {
            $rangeTo = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $to . ' 23:59:59');
            if ($rangeTo instanceof \DateTimeImmutable && $start > $rangeTo) {
                return false;
            }
        }

        return true;
    }

    public static function day(string $value): string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return '';
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        $failed = !$date instanceof \DateTimeImmutable
            || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0));

        return $failed ? '' : $value;
    }

    private static function parse(string $value): ?\DateTimeImmutable
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd.m.Y H:i:s', 'd.m.Y H:i', 'd.m.Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if (
                $date instanceof \DateTimeImmutable
                && (!is_array($errors) || (($errors['warning_count'] ?? 0) === 0 && ($errors['error_count'] ?? 0) === 0))
            ) {
                return $date;
            }
        }

        return null;
    }
}
