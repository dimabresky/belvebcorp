<?php

namespace Belveb\Absence;

/**
 * Rules for absences an employee may enter in their own profile (not HR/UP).
 */
final class SelfPolicy
{
    /** @var list<string> */
    public const MANUAL_TYPES = ['sick', 'trip', 'training'];

    public static function isManualType(string $type): bool
    {
        return in_array($type, self::MANUAL_TYPES, true);
    }

    public static function isOwnEditable(string $type, string $source): bool
    {
        return $source === 'self' && self::isManualType($type);
    }

    public static function showsInBadge(string $type, string $source): bool
    {
        if ($source === 'hr' || $source === 'up') {
            return true;
        }

        return $source === 'self' && self::isManualType($type);
    }

    public static function storesSheetNumber(string $type): bool
    {
        return $type === 'sick';
    }

    /** Profile sick leave cannot start in the future; trip and training may. */
    public static function startNotAfterToday(string $type): bool
    {
        return $type === 'sick';
    }

    public static function canReturnEarly(string $type, string $source): bool
    {
        return self::isOwnEditable($type, $source);
    }
}
