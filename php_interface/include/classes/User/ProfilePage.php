<?php

namespace Belveb\User;

/**
 * Colleague profile URLs under /profile/{userId}/.
 */
final class ProfilePage
{
    public const OWN_URL = '/profile/';

    public static function url(int $userId): string
    {
        if ($userId < 1) {
            return self::OWN_URL;
        }

        return '/profile/' . $userId . '/';
    }

    /**
     * @param array{avatar: bool, phone: bool, workPhone?: bool, mobile?: bool, birthday: bool} $see
     * @param array<string, mixed> $card
     * @return array<string, mixed>
     */
    public static function sanitizeColleagueCard(array $card, array $see): array
    {
        if (!($see['avatar'] ?? false)) {
            $card['PHOTO'] = '';
            if (is_array($card['AVATAR'] ?? null)) {
                $card['AVATAR']['photo'] = '';
            }
        }
        if (!($see['phone'] ?? false)) {
            $card['PHONE'] = '';
            $card['PHONE_HREF'] = '';
            $card['MOBILE'] = '';
            $card['MOBILE_HREF'] = '';
        } else {
            $work = trim((string) ($card['PHONE'] ?? ''));
            $mobile = trim((string) ($card['MOBILE'] ?? ''));
            if ($mobile !== '' && $mobile === $work) {
                $card['MOBILE'] = '';
                $card['MOBILE_HREF'] = '';
            }
        }
        if (!($see['birthday'] ?? false)) {
            $card['BIRTHDAY'] = '';
        }

        $card['CONSENTS'] = [
            'items' => [],
            'codes' => [],
            'checked' => [],
        ];
        $card['COLLEAGUE_HINTS'] = [
            'avatar' => false,
            'phone' => false,
        ];

        return $card;
    }

    public static function parseUserId(mixed $raw): int
    {
        if (is_string($raw) || is_int($raw)) {
            $id = (int) $raw;

            return $id > 0 ? $id : 0;
        }

        return 0;
    }
}