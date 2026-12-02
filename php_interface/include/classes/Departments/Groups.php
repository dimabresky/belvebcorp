<?php

namespace Belveb\Departments;

use Bitrix\Main\Config\Option;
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

    /**
     * @param array{dryRun?: bool, writeManagerUf?: bool} $options
     * @return array{userId: int, resolvedDepartment: int, added: list<int>, removed: list<int>, skipped: bool}
     */
    public static function syncUser(int $userId, array $options = []): array
    {
        $empty = [
            'userId' => $userId,
            'resolvedDepartment' => 0,
            'added' => [],
            'removed' => [],
            'skipped' => true,
        ];
        if ($userId < 1 || self::$syncing) {
            return $empty;
        }

        $dryRun = ($options['dryRun'] ?? false) === true;
        $writeManagerUf = ($options['writeManagerUf'] ?? false) === true;

        self::$syncing = true;
        try {
            $row = UserTable::getList([
                'filter' => ['=ID' => $userId],
                'select' => ['ID', 'UF_DEPARTMENT'],
                'limit' => 1,
            ])->fetch();
            if (!is_array($row)) {
                return $empty;
            }

            $current = self::userGroupIds($userId);
            $stringMap = self::groupStringMap($current);
            $isGlobalManager = in_array(self::GLOBAL_MANAGER_STRING_ID, $stringMap, true);

            $deptId = self::resolveDepartmentId($userId, $row, $stringMap);
            if ($deptId > 0) {
                self::ensureForDepartment($deptId);
            }

            if (
                $writeManagerUf
                && !$dryRun
                && $isGlobalManager
                && $deptId > 0
                && self::departmentIdFromFields($row['UF_DEPARTMENT'] ?? null) < 1
            ) {
                $user = new \CUser();
                $user->Update($userId, ['UF_DEPARTMENT' => $deptId]);
                $row['UF_DEPARTMENT'] = $deptId;
            }

            $plan = self::planDeptMembership($deptId, $isGlobalManager, $current, $stringMap);
            $report = [
                'userId' => $userId,
                'resolvedDepartment' => $deptId,
                'added' => [],
                'removed' => $plan['remove'],
                'skipped' => false,
            ];

            if ($dryRun) {
                $report['added'] = self::resolveGroupTokens($plan['add']);

                return $report;
            }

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
                $report['added'][] = $groupId;
            }

            return $report;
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
        if (self::userHasGlobalDeptManagerRole($userId)) {
            $scope = self::managerScopeDepartmentIds($userId);

            return $scope[0] ?? 0;
        }
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => ['ID', 'UF_DEPARTMENT'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return 0;
        }

        return self::membershipDepartmentId($userId, $row);
    }

    /**
     * Department binding for roster, phone directory and colleague checks (UF_DEPARTMENT first).
     *
     * @param array<string, mixed> $userRow
     */
    public static function membershipDepartmentId(int $userId, array $userRow, ?array $groupStringIds = null): int
    {
        $fromUf = self::departmentIdFromFields($userRow['UF_DEPARTMENT'] ?? null);
        if ($fromUf > 0) {
            return $fromUf;
        }

        if ($groupStringIds === null) {
            $groupStringIds = self::groupStringMap(self::userGroupIds($userId));
        }

        foreach ($groupStringIds as $stringId) {
            $stringId = (string) $stringId;
            if (preg_match('/^dept_(\d+)$/', $stringId, $m) === 1) {
                return (int) $m[1];
            }
        }

        return 0;
    }

    /**
     * Departments a global dept_manager may manage (scoped dept_manager_<ID>, then HEAD, then roster).
     *
     * @return list<int>
     */
    public static function managerScopeDepartmentIds(int $userId): array
    {
        if ($userId < 1 || !self::userHasGlobalDeptManagerRole($userId)) {
            return [];
        }

        $groupStringIds = self::groupStringMap(self::userGroupIds($userId));
        $ids = [];
        foreach ($groupStringIds as $stringId) {
            $stringId = (string) $stringId;
            if (preg_match('/^dept_manager_(\d+)$/', $stringId, $m) === 1) {
                $id = (int) $m[1];
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }

        if ($ids !== []) {
            return array_values(array_unique($ids));
        }

        $heads = self::departmentIdsWhereUserIsHead($userId);
        if ($heads !== []) {
            return $heads;
        }

        $row = self::userRow($userId);
        $fromRoster = self::membershipDepartmentId($userId, $row, $groupStringIds);

        return $fromRoster > 0 ? [$fromRoster] : [];
    }

    /**
     * Effective department for access (UF first, then dept groups, then HEAD of iblock).
     *
     * @param array<string, mixed> $userRow
     * @param list<string>|null $groupStringIds
     */
    public static function resolveDepartmentId(int $userId, array $userRow, ?array $groupStringIds = null): int
    {
        $fromUf = self::departmentIdFromFields($userRow['UF_DEPARTMENT'] ?? null);
        if ($fromUf > 0) {
            return $fromUf;
        }

        if ($groupStringIds === null) {
            $groupStringIds = self::groupStringMap(self::userGroupIds($userId));
        }

        $isGlobalManager = in_array(self::GLOBAL_MANAGER_STRING_ID, $groupStringIds, true);
        if ($isGlobalManager) {
            $heads = self::departmentIdsWhereUserIsHead($userId);
            if ($heads !== []) {
                return $heads[0];
            }
        }

        $fromGroups = self::departmentIdFromGroupStringIds($groupStringIds);
        if ($fromGroups > 0) {
            return $fromGroups;
        }

        $heads = self::departmentIdsWhereUserIsHead($userId);
        if ($heads !== []) {
            return $heads[0];
        }

        return 0;
    }

    /**
     * @param list<string> $stringIds
     */
    public static function departmentIdFromGroupStringIds(array $stringIds): int
    {
        foreach ($stringIds as $stringId) {
            $stringId = (string) $stringId;
            if (preg_match('/^dept_manager_(\d+)$/', $stringId, $m) === 1) {
                return (int) $m[1];
            }
            if (preg_match('/^dept_(\d+)$/', $stringId, $m) === 1) {
                return (int) $m[1];
            }
        }

        return 0;
    }

    /**
     * @return list<int>
     */
    public static function departmentIdsWhereUserIsHead(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }
        $ids = [];
        foreach (Catalog::visible() as $element) {
            if (!is_array($element)) {
                continue;
            }
            $headIds = $element['headIds'] ?? [];
            if (!is_array($headIds)) {
                continue;
            }
            if (in_array($userId, array_map('intval', $headIds), true)) {
                $ids[] = (int) ($element['id'] ?? 0);
            }
        }

        return array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
    }

    public static function departmentIdFromFields(mixed $raw): int
    {
        return self::normalizeDepartmentId($raw);
    }

    public static function usersShareDeptStaffGroup(int $userIdA, int $userIdB): bool
    {
        if ($userIdA < 1 || $userIdB < 1) {
            return false;
        }
        $a = self::deptStaffGroupIdsForUser($userIdA);
        $b = self::deptStaffGroupIdsForUser($userIdB);
        if ($a === [] || $b === []) {
            return false;
        }

        return array_intersect($a, $b) !== [];
    }

    /**
     * @return list<int>
     */
    public static function userGroupIdsPublic(int $userId): array
    {
        return self::userGroupIds($userId);
    }

    public static function userHasGlobalDeptManagerRole(int $userId): bool
    {
        $gid = self::groupIdByString(self::GLOBAL_MANAGER_STRING_ID);

        return $gid > 0 && in_array($gid, self::userGroupIds($userId), true);
    }

    public static function isTargetAdmin(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }
        $protected = self::protectedEditTargetGroupIds();
        if ($protected === []) {
            return false;
        }
        $member = self::userGroupIds($userId);

        return array_intersect($protected, $member) !== [];
    }

    /**
     * Any non-admin user may be edited by dept_manager (Bitrix main V + subordinate groups).
     */
    public static function canDeptManagerEditUser(int $managerUserId, int $targetUserId): bool
    {
        if ($managerUserId < 1 || $targetUserId < 1) {
            return false;
        }
        if (!self::userHasGlobalDeptManagerRole($managerUserId)) {
            return false;
        }
        if ($managerUserId === $targetUserId) {
            return true;
        }

        return !self::isTargetAdmin($targetUserId);
    }

    /**
     * Groups that must never be subordinated to global dept_manager (administrators).
     *
     * @return list<int>
     */
    public static function protectedEditTargetGroupIds(): array
    {
        $ids = [];
        foreach (self::protectedEditTargetGroupStringIds() as $stringId) {
            $gid = self::groupIdByString($stringId);
            if ($gid > 0) {
                $ids[] = $gid;
            }
        }
        $fromOption = (int) Option::get('belveb', 'access_admin_group_id', '0');
        if ($fromOption > 0) {
            $ids[] = $fromOption;
        }

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * @return list<int> all site groups except protected (for global dept_manager subordinates).
     */
    public static function globalDeptManagerSubordinateGroupIds(): array
    {
        $exclude = array_fill_keys(self::protectedEditTargetGroupIds(), true);
        $rows = GroupTable::getList([
            'select' => ['ID'],
            'order' => ['ID' => 'ASC'],
        ])->fetchAll();

        $ids = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $gid = (int) ($row['ID'] ?? 0);
            if ($gid < 1 || isset($exclude[$gid])) {
                continue;
            }
            $ids[] = $gid;
        }

        return $ids;
    }

    /**
     * Wire global dept_manager: main V and subordinate = all groups except administrators.
     */
    public static function syncGlobalDeptManagerAccess(bool $apply): bool
    {
        $managerGid = self::groupIdByString(self::GLOBAL_MANAGER_STRING_ID);
        if ($managerGid < 1) {
            return false;
        }

        $planned = self::globalDeptManagerSubordinateGroupIds();
        if ($planned === []) {
            return false;
        }

        $current = self::subordinateGroupIds($managerGid);
        $needsSub = ManagerSubordinates::subordinatesNeedUpdate($current, $planned);

        if ($apply) {
            if ($needsSub) {
                \CGroup::SetSubordinateGroups($managerGid, $planned);
            }
            self::setMainModuleLetterForGroup($managerGid, 'V');
        }

        return $needsSub;
    }

    /**
     * @return list<string>
     */
    private static function protectedEditTargetGroupStringIds(): array
    {
        $raw = function_exists('belvebEnv') ? belvebEnv('BELVEB_ACCESS_PROTECTED_GROUP_STRING_IDS') : '';
        $list = [];
        foreach (explode(',', $raw) as $part) {
            $part = trim($part);
            if ($part !== '') {
                $list[] = $part;
            }
        }

        return $list;
    }

    private static function departmentName(int $deptElementId): string
    {
        foreach (Catalog::plain(false) as $row) {
            if ((int) ($row['id'] ?? 0) === $deptElementId) {
                return trim((string) ($row['name'] ?? ''));
            }
        }

        if (\Bitrix\Main\Loader::includeModule('iblock')) {
            $iblockId = Catalog::iblockId();
            if ($iblockId !== null) {
                $el = \CIBlockElement::GetByID($deptElementId)->Fetch();
                if (is_array($el) && (int) ($el['IBLOCK_ID'] ?? 0) === $iblockId) {
                    return trim((string) ($el['NAME'] ?? ''));
                }
            }
        }

        return '';
    }

    /**
     * @return array<string, mixed>
     */
    private static function userRow(int $userId): array
    {
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => ['ID', 'UF_DEPARTMENT'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? $row : ['ID' => $userId];
    }

    /**
     * @return list<int>
     */
    private static function deptStaffGroupIdsForUser(int $userId): array
    {
        $map = self::groupStringMap(self::userGroupIds($userId));
        $ids = [];
        foreach (self::userGroupIds($userId) as $index => $gid) {
            $sid = (string) ($map[$index] ?? '');
            if (preg_match('/^dept_(\d+)$/', $sid) === 1) {
                $ids[] = $gid;
            }
        }

        return $ids;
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

    /**
     * Letter for main module rights via group task (same mechanism as setup_access modules step).
     */
    public static function mainModuleLetterForGroup(int $groupId): string
    {
        if ($groupId < 1) {
            return '';
        }

        if (method_exists(CGroup::class, 'GetModulePermission')) {
            $taskId = (int) CGroup::GetModulePermission($groupId, 'main');
            if ($taskId > 0) {
                return strtoupper(trim((string) \CTask::GetLetter($taskId)));
            }
        }

        return '';
    }

    /**
     * @return list<int>
     */
    public static function subordinateGroupIds(int $managerGroupId): array
    {
        if ($managerGroupId < 1) {
            return [];
        }
        $raw = \CGroup::GetSubordinateGroups($managerGroupId);
        if (!is_array($raw)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $raw), static fn (int $id): bool => $id > 0));
    }

    /**
     * Subordinate groups scoped to one dept staff group (excludes G2 and other non-dept links).
     *
     * @param list<int> $subordinateIds
     * @return list<int>
     */
    public static function filterDeptScopedSubordinates(array $subordinateIds, int $staffGroupId): array
    {
        if ($staffGroupId < 1) {
            return [];
        }

        return array_values(array_filter(
            $subordinateIds,
            static fn (int $id): bool => $id === $staffGroupId
        ));
    }

    /**
     * @param list<string>|null $includeStringIds
     * @return list<int>
     */
    public static function plannedManagerSubordinateGroupIds(int $staffGroupId, ?array $includeStringIds = null): array
    {
        self::loadStringIdCache();
        $include = $includeStringIds ?? ManagerSubordinates::DEFAULT_INCLUDE_STRING_IDS;
        $map = self::$stringIdCache ?? [];

        return ManagerSubordinates::plannedGroupIds($staffGroupId, $map, $include);
    }

    public static function applyManagerSubordinateGroups(
        int $managerGroupId,
        int $staffGroupId,
        ?array $includeStringIds = null
    ): void {
        if ($managerGroupId < 1 || $staffGroupId < 1) {
            return;
        }

        $planned = self::plannedManagerSubordinateGroupIds($staffGroupId, $includeStringIds);
        if ($planned === []) {
            return;
        }

        \CGroup::SetSubordinateGroups($managerGroupId, $planned);
        self::setMainModuleLetterForGroup($managerGroupId, 'V');
    }

    /**
     * Active users in employer without any dept_<ID> staff group (main V can reach them via employer).
     *
     * @return array{count: int, userIds: list<int>}
     */
    public static function employerUsersWithoutDeptStaffGroup(): array
    {
        $employerGid = self::groupIdByString(ManagerSubordinates::EMPLOYER_STRING_ID);
        if ($employerGid < 1) {
            return ['count' => 0, 'userIds' => []];
        }

        $userIds = [];
        $rows = UserGroupTable::getList([
            'filter' => ['=GROUP_ID' => $employerGid, '=USER.ACTIVE' => 'Y'],
            'select' => ['USER_ID'],
        ])->fetchAll();
        foreach ($rows as $row) {
            if (is_array($row)) {
                $userIds[] = (int) $row['USER_ID'];
            }
        }
        $userIds = array_values(array_unique(array_filter($userIds, static fn (int $id): bool => $id > 0)));
        sort($userIds, SORT_NUMERIC);

        $withoutDept = [];
        foreach ($userIds as $userId) {
            if (!self::userHasDeptStaffGroup($userId)) {
                $withoutDept[] = $userId;
            }
        }

        return ['count' => count($withoutDept), 'userIds' => $withoutDept];
    }

    private static function userHasDeptStaffGroup(int $userId): bool
    {
        foreach (self::groupStringMap(self::userGroupIds($userId)) as $sid) {
            if (preg_match('/^dept_\d+$/', (string) $sid) === 1 && !str_starts_with((string) $sid, 'dept_manager_')) {
                return true;
            }
        }

        return false;
    }

    private static function wireManagerGroup(int $managerGroupId, int $staffGroupId): void
    {
        self::applyManagerSubordinateGroups($managerGroupId, $staffGroupId, null);
    }

    public static function setMainModuleLetterForGroup(int $groupId, string $letter): void
    {
        if ($groupId < 1) {
            return;
        }

        $letter = strtoupper(trim($letter));
        if ($letter === '') {
            return;
        }

        global $APPLICATION;
        if (is_object($APPLICATION)) {
            $APPLICATION->SetGroupRight('main', $groupId, $letter);
        } elseif (class_exists(CMain::class)) {
            (new CMain())->SetGroupRight('main', $groupId, $letter);
        }

        $taskId = \CTask::GetIdByLetter($letter, 'main', 'module');
        if ($taskId === false || (int) $taskId < 1) {
            return;
        }

        $taskId = (int) $taskId;
        if (method_exists(CGroup::class, 'SetModulePermission')) {
            CGroup::SetModulePermission($groupId, 'main', $taskId);

            return;
        }

        CGroup::SetTasksForModule('main', [
            $groupId => ['ID' => $taskId],
        ]);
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