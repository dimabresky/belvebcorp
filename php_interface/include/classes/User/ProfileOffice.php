<?php

namespace Belveb\User;

/**
 * Profile edit: parse and normalize UF_ADDRESS (office) before user save.
 */
final class ProfileOffice
{
    public const MAX_LENGTH = 255;

    /**
     * Empty string clears the field. Null means the value is invalid.
     */
    public static function fromRequest(string $raw, string $stored): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if ($trimmed === trim($stored)) {
            return trim($stored);
        }

        return self::normalize($trimmed);
    }

    public static function normalize(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if (mb_strlen($raw) > self::MAX_LENGTH) {
            return null;
        }

        return $raw;
    }

    public static function changed(string $parsed, string $stored): bool
    {
        return $parsed !== trim($stored);
    }

    public static function bitrixFieldValue(string $value): string
    {
        return trim($value);
    }
}
