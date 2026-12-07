<?php

namespace Belveb\User;

/**
 * Colleague profile URLs under /profile/{userId}/.
 */
final class ProfilePage
{
    public const OWN_URL = '/profile/';

    /** Page property: skip ЛК tabs block (favorites, bookings, notifications, awards). */
    public const HIDE_CABINET_PAGE_PROPERTY = 'hide_profile_cabinet';

    public static function url(int $userId): string
    {
        if ($userId < 1) {
            return self::OWN_URL;
        }

        return '/profile/' . $userId . '/';
    }

    public static function markColleagueView(\CMain $application): void
    {
        $application->SetPageProperty(self::HIDE_CABINET_PAGE_PROPERTY, 'Y');
    }

    public static function shouldHidePersonalCabinet(\CMain $application): bool
    {
        if ($application->GetPageProperty(self::HIDE_CABINET_PAGE_PROPERTY) === 'Y') {
            return true;
        }

        if (self::isColleagueProfilePath((string) $application->GetCurPage(false))) {
            return true;
        }

        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');

        return str_contains($script, '/profile/user/index.php');
    }

    public static function isColleagueProfilePath(string $path): bool
    {
        $path = explode('?', $path, 2)[0];
        $path = rtrim($path, '/');
        if ($path === '' || $path === rtrim(self::OWN_URL, '/')) {
            return false;
        }

        return (bool) preg_match('#^/profile/\d+$#', $path);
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