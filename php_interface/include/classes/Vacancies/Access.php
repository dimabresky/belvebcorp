<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Localization\Loc;

final class Access
{
    /** @var list<string> */
    public const GROUPS = ['editor_career'];

    public static function canManage(?int $userId = null): bool
    {
        $id = self::userId($userId);
        if ($id < 1) {
            return false;
        }
        if (self::isAdmin($id)) {
            return true;
        }

        return self::inAllowedGroups($id);
    }

    public static function canDelete(?int $userId = null): bool
    {
        $id = self::userId($userId);

        return $id > 0 && self::isAdmin($id);
    }

    public static function canEditSettings(?int $userId = null): bool
    {
        return self::canDelete($userId);
    }

    public static function requirePage(): void
    {
        global $APPLICATION;
        if (!self::canManage()) {
            $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
        }
    }

    public static function requireSettingsPage(): void
    {
        global $APPLICATION;
        if (!self::canEditSettings()) {
            $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
        }
    }

    /**
     * Admin and a request with no user are unrestricted. Any other user is limited to himself.
     */
    public static function scopeUserId(?int $userId = null): ?int
    {
        $id = self::userId($userId);
        if ($id < 1 || self::isAdmin($id)) {
            return null;
        }

        return $id;
    }

    private static function userId(?int $userId): int
    {
        if ($userId !== null) {
            return $userId;
        }

        return (int) CurrentUser::get()->getId();
    }

    private static function isAdmin(int $userId): bool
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
