<?php

namespace Belveb\Absence;

use Belveb\AbsenceInstaller;
use Belveb\Departments\Groups;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Localization\Loc;

/**
 * Public board: any signed-in user. Admin pages: administrators, editor_absence and dept_manager.
 */
final class Access
{
    /** @var list<string> */
    public const GROUPS = [
        AbsenceInstaller::GROUP_CODE,
        Groups::GLOBAL_MANAGER_STRING_ID,
    ];

    public static function canView(?int $userId = null): bool
    {
        return self::userId($userId) > 0;
    }

    public static function canManage(?int $userId = null): bool
    {
        $userId = self::userId($userId);
        if ($userId < 1) {
            return false;
        }
        if (self::isAdmin($userId)) {
            return true;
        }

        return self::inAllowedGroups($userId);
    }

    public static function canDelete(?int $userId = null): bool
    {
        return self::canManage($userId);
    }

    public static function requirePage(): void
    {
        global $APPLICATION;
        if (!self::canManage()) {
            $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
        }
    }

    public static function isAdmin(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }
        $current = CurrentUser::get();
        if ((int) $current->getId() === $userId && $current->isAdmin()) {
            return true;
        }
        $ids = array_map('intval', \CUser::GetUserGroup($userId));

        return in_array(1, $ids, true);
    }

    private static function userId(?int $userId): int
    {
        if ($userId !== null) {
            return $userId;
        }

        return (int) CurrentUser::get()->getId();
    }

    private static function inAllowedGroups(int $userId): bool
    {
        $ids = array_map('intval', \CUser::GetUserGroup($userId));
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return false;
        }
        $row = GroupTable::getList([
            'filter' => [
                '@ID' => $ids,
                '@STRING_ID' => self::GROUPS,
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }
}
