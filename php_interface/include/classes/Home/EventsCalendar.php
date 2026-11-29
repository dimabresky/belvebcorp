<?php

namespace Belveb\Home;

use Belveb\Booking\BookingService;
use Bitrix\Main\Type\Date;

/**
 * Month marks for the home calendar: the viewer's meeting bookings.
 */
final class EventsCalendar
{
    private const BOOKINGS_URL = '/booking/my/';

    /**
     * @return array{year: int, month: int, label: string, today: string, days: array<string, list<array{title: string, href: string}>>|\stdClass}
     */
    public static function month(int $year, int $month, Date $today): array
    {
        if (!checkdate($month, 1, $year)) {
            throw new \InvalidArgumentException('month');
        }

        $from = sprintf('%04d-%02d-01', $year, $month);
        $start = new Date($from, 'Y-m-d');
        $to = $start->format('Y-m-') . $start->format('t');
        $days = self::days(self::bookingItems($from, $to), $from, $to);

        return [
            'year' => $year,
            'month' => $month,
            'label' => self::label($month),
            'today' => $today->format('Y-m-d'),
            'days' => $days === [] ? new \stdClass() : $days,
        ];
    }

    /**
     * Group titled items that fall inside the inclusive range. An empty day is omitted.
     *
     * @param list<array{date?: string, title?: string, href?: string}> $items
     * @return array<string, list<array{title: string, href: string}>>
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
            $grouped[$date][] = [
                'title' => $title,
                'href' => self::href((string) ($item['href'] ?? '')),
            ];
        }
        ksort($grouped);

        return $grouped;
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
