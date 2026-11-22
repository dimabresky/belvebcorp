<?php

namespace Belveb\Departments;

use Bitrix\Main\Engine\CurrentUser;

/**
 * Same gate as the employee directory: any signed-in user, no extra role.
 */
final class Access
{
    public static function canView(?int $userId = null): bool
    {
        return self::userId($userId) > 0;
    }

    public static function canDownload(int $fileId, ?int $userId = null): bool
    {
        return self::canView($userId) && Catalog::hasFile($fileId);
    }

    private static function userId(?int $userId): int
    {
        if ($userId !== null) {
            return $userId;
        }

        return (int) CurrentUser::get()->getId();
    }
}
