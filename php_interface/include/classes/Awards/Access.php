<?php

namespace Belveb\Awards;

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Localization\Loc;

final class Access
{
    /** @var list<string> STRING_ID of extra groups. */
    public const GROUPS = ['editor_awards'];

    public static function canManage(?int $userId = null): bool
    {
        if ($userId === null) {
            $current = CurrentUser::get();
            $userId = (int) $current->getId();
            if ($userId < 1) {
                return false;
            }
            if ($current->isAdmin()) {
                return true;
            }
        } else {
            if ($userId < 1) {
                return false;
            }
            $current = CurrentUser::get();
            if ((int) $current->getId() === $userId && $current->isAdmin()) {
                return true;
            }
            $ids = array_map('intval', \CUser::GetUserGroup($userId));
            if (in_array(1, $ids, true)) {
                return true;
            }
        }

        return self::inAllowedGroups($userId);
    }

    public static function canDelete(?int $userId = null): bool
    {
        if ($userId === null) {
            $current = CurrentUser::get();

            return (int) $current->getId() > 0 && $current->isAdmin();
        }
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

    public static function requirePage(): void
    {
        global $APPLICATION;
        if (!self::canManage()) {
            $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
        }
    }

    private static function inAllowedGroups(int $userId): bool
    {
        if (self::GROUPS === []) {
            return false;
        }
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
