<?php

namespace Belveb\Home;

use Belveb\Birthday\Birthdays;
use Belveb\Booking\BookingService;
use Belveb\LeisureDates;
use Belveb\LeisureIblockInstaller;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\Date;

/**
 * Month marks for the home calendar: leisure, the viewer's bookings, birthdays.
 */
final class EventsCalendar
{
    private const BOOKINGS_URL = '/booking/my/';

    /**
     * @return array{year: int, month: int, label: string, today: string, days: array<string, list<array{title: string, href: string}>>|\stdClass}
     */
    public static function month(int $year, int $month, Date $today, string $birthdaysUrl): array
    {
        if (!checkdate($month, 1, $year)) {
            throw new \InvalidArgumentException('month');
        }

        $from = sprintf('%04d-%02d-01', $year, $month);
        $start = new Date($from, 'Y-m-d');
        $to = $start->format('Y-m-') . $start->format('t');
        $birthdaysUrl = self::href($birthdaysUrl);
        if ($birthdaysUrl === '') {
            $birthdaysUrl = '/employers/birthdays/';
        }
        $items = array_merge(
            self::leisureItems($from, $to),
            self::bookingItems($from, $to),
            self::birthdayItems($start, new Date($to, 'Y-m-d'), $birthdaysUrl)
        );
        $days = self::days($items, $from, $to);

        return [
            'year' => $year,
            'month' => $month,
            'label' => self::label($month),
            'today' => $today->format('Y-m-d'),
            'days' => $days === [] ? new \stdClass() : $days,
        ];
    }

    /**
     * Days of one leisure event that fall inside the inclusive range.
     *
     * @return list<string>
     */
    public static function spanDays(string $start, string $end, string $from, string $to): array
    {
        $cursor = \DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        $last = \DateTimeImmutable::createFromFormat('!Y-m-d', $to);
        if (!$cursor instanceof \DateTimeImmutable || !$last instanceof \DateTimeImmutable || $cursor > $last) {
            return [];
        }

        $days = [];
        while ($cursor <= $last) {
            $day = $cursor->format('Y-m-d');
            if (LeisureDates::covers($start, $end, $day, $day)) {
                $days[] = $day;
            }
            $cursor = $cursor->modify('+1 day');
        }

        return $days;
    }

    /**
     * Group titled items that fall inside the inclusive range. An empty day is omitted.
     *
     * @param list<array{date?: string, title?: string, href?: string, kind?: string}> $items
     * @return array<string, list<array{title: string, href: string, kind?: string}>>
     */
    public static function days(array $items, string $from, string $to): array
    {
        $grouped = [];
        foreach ($items as $item) {
            $date = (string) ($item['date'] ?? '');
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || $date < $from || $date > $to) {
                continue;
            }
            $row = [
                'title' => $title,
                'href' => self::href((string) ($item['href'] ?? '')),
            ];
            if (($item['kind'] ?? '') === 'birthday') {
                $row['kind'] = 'birthday';
            }
            $grouped[$date][] = $row;
        }
        ksort($grouped);

        return $grouped;
    }

    /**
     * @return list<array{date: string, title: string, href: string}>
     */
    private static function leisureItems(string $from, string $to): array
    {
        if (!Loader::includeModule('iblock')) {
            return [];
        }
        $found = \CIBlock::GetList([], [
            'TYPE' => LeisureIblockInstaller::TYPE_ID,
            'CODE' => LeisureIblockInstaller::IBLOCK_CODE,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        $iblockId = is_array($found) ? (int) $found['ID'] : 0;
        if ($iblockId < 1) {
            return [];
        }

        $filter = [
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'ACTIVE_DATE' => 'Y',
            'CHECK_PERMISSIONS' => 'Y',
        ];
        foreach (LeisureDates::elementFilter($from, $to) as $part) {
            $filter[] = $part;
        }
        $rows = \CIBlockElement::GetList(
            ['PROPERTY_DATE_START' => 'ASC', 'ID' => 'ASC'],
            $filter,
            false,
            false,
            ['ID', 'NAME', 'DETAIL_PAGE_URL', 'PROPERTY_DATE_START', 'PROPERTY_DATE_END']
        );
        $items = [];
        while ($row = $rows->GetNext()) {
            if (!is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['~NAME'] ?? ''));
            if ($title === '') {
                continue;
            }
            $href = self::href((string) ($row['~DETAIL_PAGE_URL'] ?? ''));
            $start = trim((string) ($row['~PROPERTY_DATE_START_VALUE'] ?? $row['PROPERTY_DATE_START_VALUE'] ?? ''));
            $end = trim((string) ($row['~PROPERTY_DATE_END_VALUE'] ?? $row['PROPERTY_DATE_END_VALUE'] ?? ''));
            foreach (self::spanDays($start, $end, $from, $to) as $day) {
                $items[] = ['date' => $day, 'title' => $title, 'href' => $href];
            }
        }

        return $items;
    }

    /**
     * @return list<array{date: string, title: string, href: string}>
     */
    private static function bookingItems(string $from, string $to): array
    {
        $start = new \DateTimeImmutable($from);
        $end = (new \DateTimeImmutable($to))->modify('+1 day');
        $items = [];
        foreach (BookingService::mineBetween($start, $end) as $row) {
            $items[] = [
                'date' => $row['date'],
                'title' => $row['title'],
                'href' => self::BOOKINGS_URL,
            ];
        }

        return $items;
    }

    /**
     * @return list<array{date: string, title: string, href: string, kind: string}>
     */
    private static function birthdayItems(Date $from, Date $to, string $href): array
    {
        $items = [];
        foreach (Birthdays::between($from, $to) as $row) {
            $celebrated = $row['CELEBRATED'] ?? null;
            if (!$celebrated instanceof Date) {
                continue;
            }
            $parts = [];
            foreach (['LAST_NAME', 'NAME', 'SECOND_NAME'] as $key) {
                $part = trim((string) ($row[$key] ?? ''));
                if ($part !== '') {
                    $parts[] = $part;
                }
            }
            $title = implode(' ', $parts);
            if ($title === '') {
                continue;
            }
            $items[] = [
                'date' => $celebrated->format('Y-m-d'),
                'title' => $title,
                'href' => $href,
                'kind' => 'birthday',
            ];
        }

        return $items;
    }

    private static function href(string $url): string
    {
        $url = trim($url);
        if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//') || str_contains($url, '..')) {
            return '';
        }

        return $url;
    }

    private static function label(int $month): string
    {
        $names = [
            1 => 'Январь',
            2 => 'Февраль',
            3 => 'Март',
            4 => 'Апрель',
            5 => 'Май',
            6 => 'Июнь',
            7 => 'Июль',
            8 => 'Август',
            9 => 'Сентябрь',
            10 => 'Октябрь',
            11 => 'Ноябрь',
            12 => 'Декабрь',
        ];

        return $names[$month] ?? '';
    }
}
