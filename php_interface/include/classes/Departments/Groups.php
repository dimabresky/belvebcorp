<?php

namespace Belveb\Departments;

use Bitrix\Main\GroupTable;
use Bitrix\Main\UserGroupTable;
use Bitrix\Main\UserTable;
use CGroup;
use CMain;

/**
 * Per-department Bitrix groups (dept_<ID>, dept_manager_<ID>) aligned with UF_DEPARTMENT (TZ-1).
 */
final class Groups
{
    public const GLOBAL_MANAGER_STRING_ID = 'dept_manager';

    private static bool $syncing = false;

  /** @var array<string, int>|null */
    private static ?array $stringIdCache = null;

    public static function staffStringId(int $deptElementId): string
    {
        return 'dept_' . $deptElementId;
    }

    public static function managerStringId(int $deptElementId): string
    {
        return 'dept_manager_' . $deptElementId;
    }

    /**
     * @return array{staff: int, managers: int}
     */
    public static function ensureForDepartment(int $deptElementId): array
    {
        if ($deptElementId < 1) {
            return ['staff' => 0, 'managers' => 0];
        }

        $name = self::departmentName($deptElementId);
        if ($name === '') {
            return ['staff' => 0, 'managers' => 0];
        }

        $staffId = self::ensureGroup(
            self::staffStringId($deptElementId),
            'Отдел: ' . $name,
            'Сотрудники подразделения (UF_DEPARTMENT=' . $deptElementId . ')'
        );
        $managerId = self::ensureGroup(
            self::managerStringId($deptElementId),
            'Отв. по подразделению: ' . $name,
            'Ответственный за подразделение (UF_DEPARTMENT=' . $deptElementId . ')'
        );

        if ($staffId > 0 && $managerId > 0) {
            self::wireManagerGroup($managerId, $staffId);
        }

        return ['staff' => $staffId, 'managers' => $managerId];
    }

    public static function syncUser(int $userId): void
    {
        if ($userId < 1 || self::$syncing) {
            return;
        }

        self::$syncing = true;
        try {
            $row = UserTable::getList([
                'filter' => ['=ID' => $userId],
                'select' => ['ID', 'UF_DEPARTMENT'],
                'limit' => 1,
            ])->fetch();
            if (!is_array($row)) {
                return;
            }

            $deptId = self::normalizeDepartmentId($row['UF_DEPARTMENT'] ?? null);
            if ($deptId > 0) {
                self::ensureForDepartment($deptId);
            }

            $current = self::userGroupIds($userId);
            $stringMap = self::groupStringMap($current);
            $isGlobalManager = in_array(self::GLOBAL_MANAGER_STRING_ID, $stringMap, true);

            $plan = self::planDeptMembership($deptId, $isGlobalManager, $current, $stringMap);

            foreach ($plan['remove'] as $groupId) {
                if ($groupId === 1) {
                    continue;
                }
                UserGroupTable::delete(['USER_ID' => $userId, 'GROUP_ID' => $groupId]);
            }
            foreach (self::resolveGroupTokens($plan['add']) as $groupId) {
                UserGroupTable::add([
                    'USER_ID' => $userId,
                    'GROUP_ID' => $groupId,
                    'DATE_ACTIVE_FROM' => null,
                    'DATE_ACTIVE_TO' => null,
                ]);
            }
        } finally {
            self::$syncing = false;
        }
    }

    /**
     * @param list<int> $currentGroupIds
     * @param list<string> $groupStringIds parallel to $currentGroupIds (unknown => '')
     */
    public static function planDeptMembership(
        int $ufDepartment,
        bool $isGlobalDeptManager,
        array $currentGroupIds,
        array $groupStringIds
    ): array {
        $add = [];
        $remove = [];

        $wantedStaff = $ufDepartment > 0 ? self::staffStringId($ufDepartment) : '';
        $wantedManager = $ufDepartment > 0 ? self::managerStringId($ufDepartment) : '';

        $hasStaff = false;
        $hasManager = false;

        foreach ($currentGroupIds as $index => $groupId) {
            $stringId = (string) ($groupStringIds[$index] ?? '');
            if ($stringId === '' || !self::isDeptScopedStringId($stringId)) {
                continue;
            }

            if (str_starts_with($stringId, 'dept_manager_')) {
                if ($isGlobalDeptManager && $stringId === $wantedManager) {
                    $hasManager = true;
                    continue;
                }
                $remove[] = $groupId;
                continue;
            }

            if (str_starts_with($stringId, 'dept_')) {
                if ($stringId === $wantedStaff) {
                    $hasStaff = true;
                    continue;
                }
                $remove[] = $groupId;
            }
        }

        if ($wantedStaff !== '' && !$hasStaff) {
            $add[] = $wantedStaff;
        }
        if ($isGlobalDeptManager && $wantedManager !== '' && !$hasManager) {
            $add[] = $wantedManager;
        }

        return ['add' => $add, 'remove' => array_values(array_unique($remove))];
    }

    public static function isDeptScopedStringId(string $stringId): bool
    {
        if ($stringId === self::GLOBAL_MANAGER_STRING_ID) {
            return false;
        }

        return str_starts_with($stringId, 'dept_');
    }

    public static function departmentIdForUser(int $userId): int
    {
        if ($userId < 1) {
            return 0;
        }
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => ['UF_DEPARTMENT'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return 0;
        }

        return self::normalizeDepartmentId($row['UF_DEPARTMENT'] ?? null);
    }

    public static function userHasGlobalDeptManagerRole(int $userId): bool
    {
        $gid = self::groupIdByString(self::GLOBAL_MANAGER_STRING_ID);

        return $gid > 0 && in_array($gid, self::userGroupIds($userId), true);
    }

    public static function isTargetAdmin(int $userId): bool
    {
        return in_array(1, self::userGroupIds($userId), true);
    }

    /**
     * Whether a dept_manager may open the edit form for $targetUserId (same UF_DEPARTMENT, not admin).
     */
    public static function canDeptManagerEditUser(int $managerUserId, int $targetUserId): bool
    {
        if ($managerUserId < 1 || $targetUserId < 1) {
            return false;
        }
        if (!self::userHasGlobalDeptManagerRole($managerUserId)) {
            return false;
        }
        if (self::isTargetAdmin($targetUserId)) {
            return false;
        }
        $managerDept = self::departmentIdForUser($managerUserId);
        $targetDept = self::departmentIdForUser($targetUserId);

        return $managerDept > 0 && $managerDept === $targetDept;
    }

    private static function departmentName(int $deptElementId): string
    {
        foreach (Catalog::plain(false) as $row) {
            if ((int) ($row['id'] ?? 0) === $deptElementId) {
                return trim((string) ($row['name'] ?? ''));
            }
        }

        return '';
    }

    private static function ensureGroup(string $stringId, string $name, string $description): int
    {
        $existing = self::groupIdByString($stringId);
        if ($existing > 0) {
            return $existing;
        }

        $group = new CGroup();
        $id = (int) $group->Add([
            'ACTIVE' => 'Y',
            'NAME' => $name,
            'STRING_ID' => $stringId,
            'DESCRIPTION' => $description,
        ]);
        if ($id > 0) {
            self::$stringIdCache = null;
        }

        return $id;
    }

    private static function wireManagerGroup(int $managerGroupId, int $staffGroupId): void
    {
        if ($managerGroupId < 1 || $staffGroupId < 1) {
            return;
        }

        CGroup::SetSubordinateGroups($managerGroupId, [$staffGroupId]);

        global $APPLICATION;
        if (is_object($APPLICATION)) {
            $APPLICATION->SetGroupRight('main', $managerGroupId, 'V');
        } elseif (class_exists(CMain::class)) {
            (new CMain())->SetGroupRight('main', $managerGroupId, 'V');
        }
    }

    /**
     * @param list<int> $groupIds
     * @return list<string>
     */
    private static function groupStringMap(array $groupIds): array
    {
        if ($groupIds === []) {
            return [];
        }

        $rows = GroupTable::getList([
            'filter' => ['@ID' => $groupIds],
            'select' => ['ID', 'STRING_ID'],
        ])->fetchAll();

        $byId = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $byId[(int) $row['ID']] = trim((string) ($row['STRING_ID'] ?? ''));
        }

        $list = [];
        foreach ($groupIds as $groupId) {
            $list[] = $byId[$groupId] ?? '';
        }

        return $list;
    }

    /**
     * @return list<int>
     */
    private static function userGroupIds(int $userId): array
    {
        $rows = UserGroupTable::getList([
            'filter' => ['=USER_ID' => $userId],
            'select' => ['GROUP_ID'],
        ])->fetchAll();

        $ids = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $ids[] = (int) $row['GROUP_ID'];
            }
        }

        return $ids;
    }

    private static function groupIdByString(string $stringId): int
    {
        self::loadStringIdCache();

        return self::$stringIdCache[$stringId] ?? 0;
    }

    private static function loadStringIdCache(): void
    {
        if (self::$stringIdCache !== null) {
            return;
        }

        $rows = GroupTable::getList([
            'select' => ['ID', 'STRING_ID'],
        ])->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $sid = trim((string) ($row['STRING_ID'] ?? ''));
            if ($sid !== '') {
                $map[$sid] = (int) $row['ID'];
            }
        }

        self::$stringIdCache = $map;
    }

    private static function normalizeDepartmentId(mixed $raw): int
    {
        if (is_array($raw)) {
            foreach ($raw as $item) {
                $id = self::normalizeDepartmentId($item);
                if ($id > 0) {
                    return $id;
                }
            }

            return 0;
        }
        if (is_int($raw) || (is_string($raw) && preg_match('/^-?\d+$/', $raw) === 1)) {
            return max(0, (int) $raw);
        }

        return 0;
    }

    /**
     * Resolves planned string group ids to numeric ids (for sync).
     *
     * @param list<int|string> $tokens string id or numeric group id
     * @return list<int>
     */
    public static function resolveGroupTokens(array $tokens): array
    {
        $ids = [];
        foreach ($tokens as $token) {
            if (is_int($token) && $token > 0) {
                $ids[] = $token;
                continue;
            }
            if (is_string($token) && $token !== '') {
                if (ctype_digit($token)) {
                    $ids[] = (int) $token;
                    continue;
                }
                $gid = self::groupIdByString($token);
                if ($gid > 0) {
                    $ids[] = $gid;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    public static function resetCache(): void
    {
        self::$stringIdCache = null;
    }

    public static function groupIdForString(string $stringId): int
    {
        return self::groupIdByString($stringId);
    }
}