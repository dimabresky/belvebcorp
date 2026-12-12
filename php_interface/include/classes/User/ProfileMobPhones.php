<?php

namespace Belveb\User;

/**
 * Profile edit: parse and normalize UF_MOB_PHONE before user save.
 */
final class ProfileMobPhones
{
    /**
     * @param list<mixed> $raw Request values (mobPhones[])
     * @param list<string> $stored Values already in the database
     * @param string $primaryMobile Saved primary mobile (PERSONAL_MOBILE)
     * @param callable(string, string): ?string $phoneField Same rules as profile work/mobile fields
     * @return list<string>|null Null when any non-empty value is invalid
     */
    public static function fromRequest(
        array $raw,
        array $stored,
        string $primaryMobile,
        callable $phoneField,
    ): ?array {
        $stored = MobPhones::sanitize($stored);
        $normalized = [];

        foreach ($raw as $item) {
            if (!is_string($item) && !is_int($item) && !is_float($item)) {
                continue;
            }
            $text = trim((string) $item);
            if ($text === '') {
                continue;
            }

            $matchedStored = false;
            foreach ($stored as $one) {
                if ($text === $one) {
                    $normalized[] = $one;
                    $matchedStored = true;
                    break;
                }
            }
            if ($matchedStored) {
                continue;
            }

            $phone = $phoneField($text, '');
            if ($phone === null || $phone === '') {
                return null;
            }
            $normalized[] = $phone;
        }

        $list = MobPhones::sanitize($normalized);
        $list = self::withoutPrimary($list, $primaryMobile);

        return MobPhones::cap($list);
    }

    /**
     * @param list<string> $phones
     * @return list<string>
     */
    public static function withoutPrimary(array $phones, string $primaryMobile): array
    {
        $primary = trim($primaryMobile);
        $list = MobPhones::sanitize($phones);
        if ($primary === '') {
            return $list;
        }

        $out = [];
        foreach ($list as $phone) {
            if ($phone === $primary) {
                continue;
            }
            $out[] = $phone;
        }

        return $out;
    }

    /**
     * Value for CUser::Update when all additional numbers were removed.
     *
     * @return list<string>|false
     */
    public static function bitrixFieldValue(array $phones): array|false
    {
        $list = MobPhones::sanitize($phones);

        return $list === [] ? false : $list;
    }
}