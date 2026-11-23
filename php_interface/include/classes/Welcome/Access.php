<?php

namespace Belveb\Welcome;

use Bitrix\Main\Engine\CurrentUser;

/**
 * The board and a greeting are available to any signed-in user.
 */
final class Access
{
    public static function canView(?int $userId = null): bool
    {
        return self::id($userId) > 0;
    }

    public static function id(?int $userId = null): int
    {
        if ($userId !== null) {
            return $userId;
        }

        return (int) CurrentUser::get()->getId();
    }
}
