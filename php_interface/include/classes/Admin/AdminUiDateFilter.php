<?php

namespace Belveb\Admin;

use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;

/**
 * Read date bounds from CAdminUiList $filterValues after AddFilter().
 */
final class AdminUiDateFilter
{
    /**
     * @param array<string, mixed> $filterValues
     */
    public static function readFrom(array $filterValues, string $fieldId): mixed
    {
        return $filterValues['>=' . $fieldId]
            ?? $filterValues['>' . $fieldId]
            ?? $filterValues[$fieldId . '_from']
            ?? null;
    }

    /**
     * @param array<string, mixed> $filterValues
     */
    public static function readTo(array $filterValues, string $fieldId): mixed
    {
        return $filterValues['<=' . $fieldId]
            ?? $filterValues['<' . $fieldId]
            ?? $filterValues[$fieldId . '_to']
            ?? null;
    }

    public static function parseDate(mixed $raw): ?Date
    {
        if ($raw instanceof Date) {
            return $raw;
        }
        if ($raw instanceof DateTime) {
            return new Date($raw->format('Y-m-d'), 'Y-m-d');
        }
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        foreach (['Y-m-d', 'd.m.Y', 'd.m.Y H:i:s', 'Y-m-d H:i:s'] as $format) {
            try {
                return new Date($raw, $format);
            } catch (\Throwable) {
            }
        }
        try {
            return new Date($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $filterValues
     */
    public static function boundsAsDates(array $filterValues, string $fieldId): array
    {
        return [
            'from' => self::parseDate(self::readFrom($filterValues, $fieldId)),
            'to' => self::parseDate(self::readTo($filterValues, $fieldId)),
        ];
    }
}