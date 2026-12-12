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
     * Empty string is valid (clear). Null means invalid input.
     */
    public static function normalize(string $raw): ?string
    {
        $raw = trim(preg_replace('/\s+/u', ' ', $raw) ?? '');
        if ($raw === '') {
            return '';
        }
        if (mb_strlen($raw) > self::MAX_LENGTH) {
            return null;
        }
        if (self::looksLikeBelarusMobile($raw)) {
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

    /**
     * Belarus mobile / national dial patterns that must not be stored as an inner extension.
     */
    public static function looksLikeBelarusMobile(string $raw): bool
    {
        if (preg_match('/\+[\s]*375/u', $raw) === 1) {
            return true;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return false;
        }

        if (str_starts_with($digits, '00375')) {
            $national = substr($digits, 5);
            if (strlen($national) >= 9) {
                return true;
            }
        }

        if (str_starts_with($digits, '375') && strlen($digits) >= 12) {
            return true;
        }

        if (str_starts_with($digits, '80') && strlen($digits) === 11) {
            return true;
        }

        return strlen($digits) === 9;
    }
}