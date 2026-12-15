<?php

namespace Belveb\User;

/**
 * Profile edit: parse and normalize UF_MOB_PHONE before user save.
 */
final class ProfileMobPhones
{
    public const ERROR_INVALID = 'invalid';
    public const ERROR_LIMIT = 'limit';

    /**
     * @param list<string>|null $phones
     */
    public function __construct(
        public readonly ?array $phones,
        public readonly ?string $error = null,
    ) {
    }

    /**
     * @param list<mixed> $raw Request values (mobPhones[])
     * @param list<string> $stored Values already in the database
     * @param string $primaryMobile Saved primary mobile (PERSONAL_MOBILE)
     * @param callable(string, string): ?string $phoneField Same rules as profile work/mobile fields
     */
    public static function fromRequest(
        array $raw,
        array $stored,
        string $primaryMobile,
        callable $phoneField,
    ): self {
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
                if ($text === $one || MobPhones::sameNumber($text, $one)) {
                    $normalized[] = $one;
                    $matchedStored = true;
                    break;
                }
            }
            if ($matchedStored) {
                continue;
            }

            $duplicateInRequest = false;
            foreach ($normalized as $one) {
                if (MobPhones::sameNumber($text, $one)) {
                    $duplicateInRequest = true;
                    break;
                }
            }
            if ($duplicateInRequest) {
                continue;
            }

            $phone = $phoneField($text, '');
            if ($phone === null || $phone === '') {
                return new self(null, self::ERROR_INVALID);
            }
            $normalized[] = $phone;
        }

        $storedAdjusted = self::withoutPrimary(MobPhones::sanitize($stored), $primaryMobile);
        $list = self::withoutPrimary(MobPhones::sanitize($normalized), $primaryMobile);
        $newCount = count($list);
        $storedCount = count($storedAdjusted);

        if ($newCount > MobPhones::MAX_COUNT && $newCount > $storedCount) {
            return new self(null, self::ERROR_LIMIT);
        }

        return new self($list);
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
            if (MobPhones::sameNumber($phone, $primary)) {
                continue;
            }
            $out[] = $phone;
        }

        return $out;
    }

    /**
     * @param list<string> $phones
     * @param list<string> $match
     * @return list<string>
     */
    public static function withoutMatching(array $phones, string ...$match): array
    {
        $list = MobPhones::sanitize($phones);
        foreach ($match as $candidate) {
            $list = self::withoutPrimary($list, $candidate);
        }

        return $list;
    }

    /**
     * Value for CUser::Update — multiple UF string fields must get an array to clear rows in b_utm_user.
     *
     * @return list<string>
     */
    public static function bitrixFieldValue(array $phones): array
    {
        return MobPhones::sanitize($phones);
    }

    /**
     * Raw mobPhones[] / mobPhonesPosted flag from form POST (not merged query string).
     *
     * @param array<string, mixed> $post getPostList()->toArray()
     * @return array{posted: bool, raw: list<mixed>|null, invalid: bool}
     */
    public static function postedExtrasFromPost(array $post): array
    {
        $posted = (string) ($post['mobPhonesPosted'] ?? '') === 'Y';
        if (!$posted) {
            return ['posted' => false, 'raw' => null, 'invalid' => false];
        }
        $raw = $post['mobPhones'] ?? [];
        if (!is_array($raw)) {
            return ['posted' => true, 'raw' => null, 'invalid' => true];
        }

        return ['posted' => true, 'raw' => array_values($raw), 'invalid' => false];
    }

    /**
     * Stored baseline for the edit form (DB list preferred over displayed extras).
     *
     * @param list<string> $displayExtras MOB_PHONES card field
     * @param list<string> $storedExtras MOB_PHONES_STORED
     * @return list<string>
     */
    public static function editBaseline(array $displayExtras, array $storedExtras): array
    {
        $stored = MobPhones::sanitize($storedExtras);
        if ($stored !== []) {
            return $stored;
        }

        return MobPhones::sanitize($displayExtras);
    }

    /**
     * @param list<string> $left
     * @param list<string> $right
     */
    public static function extrasEqual(array $left, array $right): bool
    {
        return MobPhones::sanitize($left) === MobPhones::sanitize($right);
    }
}
