<?php

namespace Belveb\User;

use Bitrix\Main\UserTable;

/**
 * Profile edit: parse, validate and normalize EMAIL before user save.
 */
final class ProfileEmail
{
    /**
     * Empty string clears the field. Null means invalid format.
     */
    public static function normalize(string $raw): ?string
    {
        $trimmed = mb_strtolower(trim($raw));
        if ($trimmed === '') {
            return '';
        }
        if (!self::validFormat($trimmed)) {
            return null;
        }

        return $trimmed;
    }

    /**
     * Null means invalid. When the posted value equals stored (trim), returns normalized stored without re-validation.
     */
    public static function fromRequest(string $raw, string $stored): ?string
    {
        if (trim($raw) === trim($stored)) {
            return self::normalizeStored($stored);
        }

        return self::normalize($raw);
    }

    public static function normalizeStored(string $stored): string
    {
        return mb_strtolower(trim($stored));
    }

    public static function changed(string $parsed, string $stored): bool
    {
        return $parsed !== self::normalizeStored($stored);
    }

    /**
     * @return array<string, mixed>
     */
    public static function duplicateFilter(string $email, int $exceptUserId): array
    {
        return [
            '=EMAIL' => $email,
            '!=ID' => $exceptUserId,
        ];
    }

    public static function isTakenByOther(string $email, int $userId): bool
    {
        if ($email === '' || $userId < 1) {
            return false;
        }

        $row = UserTable::getList([
            'filter' => self::duplicateFilter($email, $userId),
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    private static function validFormat(string $email): bool
    {
        if (function_exists('check_email')) {
            return check_email($email);
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}