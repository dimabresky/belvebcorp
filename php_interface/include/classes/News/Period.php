<?php

namespace Belveb\News;

/**
 * Date filter for the news list. The value is the activity start date.
 */
final class Period
{
    /**
     * @var list<string>
     */
    public const CODES = ['all', 'today', 'week', 'month', 'year'];

    public static function code(string $raw): string
    {
        return in_array($raw, self::CODES, true) ? $raw : 'all';
    }

    /**
     * @return array<string, string>
     */
    public static function filter(string $code): array
    {
        $code = self::code($code);
        if ($code === 'all') {
            return [];
        }

        $from = new \DateTimeImmutable('today');
        if ($code === 'week') {
            $from = $from->modify('-6 days');
        } elseif ($code === 'month') {
            $from = $from->modify('-1 month');
        } elseif ($code === 'year') {
            $from = $from->modify('-1 year');
        }

        return ['>=DATE_ACTIVE_FROM' => ConvertTimeStamp($from->getTimestamp(), 'FULL')];
    }
}
