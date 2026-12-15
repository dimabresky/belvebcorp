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
            $key = self::digitKey($text);
            if ($key !== '') {
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
            } elseif (isset($seen['@' . $text])) {
                continue;
            } else {
                $seen['@' . $text] = true;
            }
            $out[] = $text;
        }

        return $out;
    }

    /**
     * Nine national digits for a Belarus mobile (+375…), or empty when not recognized.
     */
    public static function digitKey(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';
        if (str_starts_with($digits, '375')) {
            $digits = substr($digits, 3);
        }
        if (strlen($digits) !== 9) {
            return '';
        }

        return $digits;
    }

    public static function sameNumber(string $left, string $right): bool
    {
        $leftKey = self::digitKey($left);
        $rightKey = self::digitKey($right);
        if ($leftKey !== '' && $rightKey !== '' && $leftKey === $rightKey) {
            return true;
        }

        return trim($left) === trim($right);
    }

    public static function storageReady(): bool
    {
        return self::fieldId() > 0;
    }

    public static function fieldId(): int
    {
        static $fieldId = null;
        if (is_int($fieldId)) {
            return $fieldId;
        }
        $fieldId = 0;
        if (!class_exists(\CUserTypeEntity::class)) {
            return 0;
        }
        $row = \CUserTypeEntity::GetList([], ['ENTITY_ID' => 'USER', 'FIELD_NAME' => self::FIELD])->Fetch();
        if (is_array($row)) {
            $fieldId = (int) ($row['ID'] ?? 0);
        }

        return $fieldId;
    }

    /**
     * Loads multiple UF_MOB_PHONE values via USER_FIELD_MANAGER (reliable for b_utm_user rows).
     *
     * @return list<string>
     */
    public static function valuesForUser(int $userId): array
    {
        if ($userId < 1 || !self::storageReady()) {
            return [];
        }
        global $USER_FIELD_MANAGER;
        if (!is_object($USER_FIELD_MANAGER)) {
            return [];
        }
        $lang = defined('LANGUAGE_ID') ? (string) LANGUAGE_ID : 'ru';
        $fields = $USER_FIELD_MANAGER->GetUserFields('USER', $userId, $lang);
        if (!is_array($fields) || !isset($fields[self::FIELD])) {
            return [];
        }

        return self::list($fields[self::FIELD]['VALUE'] ?? null);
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