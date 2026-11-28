<?php

namespace Belveb\UpImport;

use Bitrix\Main\Type\Date;

final class Dates
{
    /**
     * Parse ddmmyy (5 or 6 digits) or YYYY-MM-DD. Returns null for 000000, 0, or empty.
     */
    public static function parse(string $value): ?Date
    {
        $value = trim($value);
        if ($value === '' || $value === '0' || $value === '000000') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            try {
                return new Date(sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]), 'Y-m-d');
            } catch (\Exception) {
                return null;
            }
        }

        if (preg_match('/^(\d{5,6})$/', $value)) {
            $padded = str_pad($value, 6, '0', STR_PAD_LEFT);
            $day = (int) substr($padded, 0, 2);
            $month = (int) substr($padded, 2, 2);
            $year = (int) substr($padded, 4, 2);

            if ($year > 50) {
                $year += 1900;
            } else {
                $year += 2000;
            }

            if ($day < 1 || $day > 31 || $month < 1 || $month > 12) {
                return null;
            }

            try {
                return new Date(sprintf('%04d-%02d-%02d', $year, $month, $day), 'Y-m-d');
            } catch (\Exception) {
                return null;
            }
        }

        return null;
    }

    /**
     * Check if date is in the past (before today).
     */
    public static function isPast(?Date $date): bool
    {
        if ($date === null) {
            return false;
        }

        $today = new Date();

        return $date->getTimestamp() < $today->getTimestamp();
    }

    /**
     * Check if date is today or in the future.
     */
    public static function isTodayOrFuture(?Date $date): bool
    {
        if ($date === null) {
            return true;
        }

        return !self::isPast($date);
    }
}
