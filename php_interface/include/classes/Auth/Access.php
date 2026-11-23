<?php

namespace Belveb\Auth;

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;

final class Access
{
    public static function canEdit(?int $userId = null): bool
    {
        $id = $userId ?? (int) CurrentUser::get()->getId();
        if ($id < 1) {
            return false;
        }
        $current = CurrentUser::get();
        if ((int) $current->getId() === $id && $current->isAdmin()) {
            return true;
        }
        $groups = array_map('intval', \CUser::GetUserGroup($id));

        return in_array(1, $groups, true);
    }

    public static function requirePage(): void
    {
        global $APPLICATION;
        if (!self::canEdit()) {
            $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
        }
    }
}
