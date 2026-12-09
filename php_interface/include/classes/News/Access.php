<?php

namespace Belveb\News;

use Bitrix\Main\Engine\CurrentUser;

/**
 * Home and employee-only news surfaces: any signed-in user.
 */
final class Access
{
    public static function canView(?int $userId = null): bool
    {
        return self::userId($userId) > 0;
    }

    private static function userId(?int $userId): int
    {
        if ($userId !== null) {
            return $userId;
        }

        return (int) CurrentUser::get()->getId();
    }
}