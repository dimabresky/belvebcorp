<?php

namespace Belveb\User;

/**
 * Profile edit: parse and normalize UF_INNER_PHONE before user save.
 */
final class ProfileInnerPhone
{
    public const MAX_LENGTH = 40;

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

    /**
     * Empty string is valid (clear). Null means invalid input (non-digits or too long).
     */
    public static function normalize(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if (strlen($raw) > self::MAX_LENGTH || !ctype_digit($raw)) {
            return null;
        }

        return $raw;
    }

    /**
     * Value for CUser::Update — single string UF (MULTIPLE=N) is cleared with an empty string, not false.
     */
    public static function bitrixFieldValue(string $value): string
    {
        return trim($value);
    }
}