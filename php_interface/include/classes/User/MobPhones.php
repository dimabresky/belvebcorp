<?php

namespace Belveb\User;

/**
 * Additional mobile numbers stored in UF_MOB_PHONE.
 */
final class MobPhones
{
    public const FIELD = 'UF_MOB_PHONE';

    public const MAX_COUNT = 5;

    /**
     * @param mixed $value Raw Bitrix user field value
     * @return list<string>
     */
    public static function list(mixed $value): array
    {
        if (is_array($value)) {
            return self::sanitize($value);
        }
        if (is_string($value) && trim($value) !== '') {
            return self::sanitize([$value]);
        }

        return [];
    }

    /**
     * Trims values, drops empties, removes duplicates (first occurrence wins).
     *
     * @param list<mixed> $phones
     * @return list<string>
     */
    public static function sanitize(array $phones): array
    {
        $seen = [];
        $out = [];
        foreach ($phones as $phone) {
            if (!is_string($phone) && !is_int($phone) && !is_float($phone)) {
                continue;
            }
            $text = trim((string) $phone);
            if ($text === '') {
                continue;
            }
            if (isset($seen[$text])) {
                continue;
            }
            $seen[$text] = true;
            $out[] = $text;
        }

        return $out;
    }

    /**
     * @param list<string> $phones
     * @return list<string>
     */
    public static function cap(array $phones, int $max = self::MAX_COUNT): array
    {
        if ($max < 1) {
            return [];
        }

        return array_slice(self::sanitize($phones), 0, $max);
    }
}