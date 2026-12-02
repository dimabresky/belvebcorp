<?php

namespace Belveb\Access;

use Belveb\Departments\Catalog;
use Belveb\Departments\Groups;
use Bitrix\Main\GroupTable;
use Bitrix\Main\UserTable;
use CIBlock;

/**
 * Extended (RIGHTS_MODE=E) iblock grants for dept_manager (departments + job_instructions).
 */
final class IblockExtendedRights
{
  /** @var list<string> */
    private const EXTENDED_IBLOCK_KEYS = ['departments', 'job_instructions'];

    /**
     * @param array<string, mixed> $matrix
     * @param array<string, int> $stringIdToId
     */
    public static function applyFromMatrix(array $matrix, bool $apply, array $stringIdToId = []): array
    {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            return ['changed' => 0, 'messages' => ['iblock module not loaded']];
        }

        $rights = $matrix['iblock_rights'] ?? [];
        $iblocks = $matrix['iblocks'] ?? [];
        $changed = 0;
        $messages = [];

        $deptManagerRoleId = self::deptManagerGroupId($stringIdToId);

        foreach (self::EXTENDED_IBLOCK_KEYS as $key) {
            $rule = $rights[$key] ?? null;
            if (!is_array($rule) || !isset($rule['_extended'])) {
                continue;
            }
            $meta = $iblocks[$key] ?? null;
            if (!is_array($meta)) {
                $messages[] = "skip {$key}: unknown iblock meta";
                continue;
            }
            $iblockId = MatrixResolver::resolveIblockId($key, $meta);
            if ($iblockId === null) {
                $messages[] = "skip {$key}: iblock not found";
                continue;
            }

            if (self::ensureExtendedMode($iblockId, $apply)) {
                $changed++;
                $messages[] = "{$key}: RIGHTS_MODE=E";
            }

            $changed += self::syncScopedManagerIblockBaseRights($iblockId, $apply, $messages, $key);

            if ($key === 'departments') {
                $changed += self::syncDepartmentsElementRights($iblockId, $deptManagerRoleId, $apply, $messages);
            }
            if ($key === 'job_instructions') {
                $changed += self::syncJobInstructionsSectionRights($iblockId, $apply, $messages);
            }
        }

        return ['changed' => $changed, 'messages' => $messages];
    }

    private static function syncScopedManagerIblockBaseRights(
        int $iblockId,
        bool $apply,
        array &$messages,
        string $iblockKey
    ): int {
        $changed = 0;
        $additions = [];
        foreach (Catalog::plain(false) as $dept) {
            $deptId = (int) ($dept['id'] ?? 0);
            if ($deptId < 1) {
                continue;
            }
            Groups::ensureForDepartment($deptId);
            $managerGid = Groups::groupIdForString(Groups::managerStringId($deptId));
            if ($managerGid < 1) {
                continue;
            }
            $additions[$managerGid] = 'R';
        }

        if ($additions === []) {
            $messages[] = "{$iblockKey}: scoped iblock R — no dept_manager_<ID> groups";

            return 0;
        }

        $current = CIBlock::GetGroupPermissions($iblockId);
        if (!is_array($current)) {
            $current = [];
        }

        $merged = AccessMatrix::mergeIblockPermissions($current, $additions);
        if (!$merged['changed']) {
            $messages[] = "{$iblockKey}: scoped iblock R already set";

            return 0;
        }

        if ($apply) {
            CIBlock::SetPermission($iblockId, $merged['merged']);
        }

        $changed = count($additions);
        $messages[] = "{$iblockKey}: scoped dept_manager_<ID> iblock R groups={$changed}";

        return $changed;
    }

    private static function ensureExtendedMode(int $iblockId, bool $apply): bool
    {
        $row = \CIBlock::GetByID($iblockId)->Fetch();
        if (!is_array($row)) {
            return false;
        }
        if ((string) ($row['RIGHTS_MODE'] ?? '') === 'E') {
            return false;
        }
        if (!$apply) {
            return true;
        }

        $ib = new \CIBlock();
        $ok = $ib->Update($iblockId, ['RIGHTS_MODE' => 'E']);

        return $ok === true;
    }

    private static function syncDepartmentsElementRights(
        int $iblockId,
        int $deptManagerGroupId,
        bool $apply,
        array &$messages
    ): int {
        if ($deptManagerGroupId < 1) {
            $messages[] = 'departments: dept_manager group missing';

            return 0;
        }

        $changed = 0;
        foreach (Catalog::plain(false) as $dept) {
            $deptId = (int) ($dept['id'] ?? 0);
            if ($deptId < 1 || !self::elementExists($iblockId, $deptId)) {
                continue;
            }
            Groups::ensureForDepartment($deptId);
            $managerGid = Groups::groupIdForString(Groups::managerStringId($deptId));
            if ($managerGid < 1) {
                continue;
            }
            if ($apply) {
                if (self::grantElementGroupRight($iblockId, $deptId, $managerGid)) {
                    $changed++;
                }
            } else {
                $changed++;
            }
        }

        $managers = UserTable::getList([
            'filter' => [
                '=ACTIVE' => 'Y',
                '=GROUPS.GROUP_ID' => $deptManagerGroupId,
            ],
            'select' => ['ID', 'UF_DEPARTMENT'],
        ]);

        $userGrants = 0;
        while ($user = $managers->fetch()) {
            if (!is_array($user)) {
                continue;
            }
            $userId = (int) $user['ID'];
            foreach (Groups::managerScopeDepartmentIds($userId) as $deptId) {
                if ($deptId < 1 || !self::elementExists($iblockId, $deptId)) {
                    continue;
                }
                if ($apply) {
                    if (self::grantElementUserRight($iblockId, $deptId, $userId)) {
                        $userGrants++;
                    }
                } else {
                    $userGrants++;
                }
            }
        }

        $changed += $userGrants;
        $messages[] = "departments: element grants planned/updated={$changed} (user-level={$userGrants})";

        return $changed;
    }

    private static function syncJobInstructionsSectionRights(int $iblockId, bool $apply, array &$messages): int
    {
        $changed = 0;
        foreach (Catalog::plain(false) as $dept) {
            $deptId = (int) ($dept['id'] ?? 0);
            if ($deptId < 1) {
                continue;
            }
            Groups::ensureForDepartment($deptId);
            $managerGid = Groups::groupIdForString(Groups::managerStringId($deptId));
            if ($managerGid < 1) {
                continue;
            }

            $sectionId = self::findJobInstructionsSectionId($iblockId, $deptId);
            if ($sectionId === null) {
                continue;
            }

            if ($apply) {
                if (self::grantSectionGroupRight($iblockId, $sectionId, $managerGid)) {
                    $changed++;
                }
            } else {
                $changed++;
            }
        }

        $messages[] = "job_instructions: section grants planned/updated={$changed}";

        return $changed;
    }

    private static function findJobInstructionsSectionId(int $iblockId, int $deptElementId): ?int
    {
        $candidates = [
            'dept_' . $deptElementId,
            (string) $deptElementId,
        ];
        foreach ($candidates as $xmlId) {
            $row = \CIBlockSection::GetList([], [
                'IBLOCK_ID' => $iblockId,
                'XML_ID' => $xmlId,
                'CHECK_PERMISSIONS' => 'N',
            ], false, ['ID'])->Fetch();
            if (is_array($row)) {
                return (int) $row['ID'];
            }
        }

        $row = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'dept_' . $deptElementId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID'])->Fetch();
        if (is_array($row)) {
            return (int) $row['ID'];
        }

        return null;
    }

    private static function elementExists(int $iblockId, int $elementId): bool
    {
        $row = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'ID' => $elementId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();

        return is_array($row);
    }

    private static function grantElementGroupRight(int $iblockId, int $elementId, int $groupId): bool
    {
        if (!class_exists(\CIBlockElementRights::class)) {
            return false;
        }

        $taskId = self::writeTaskId($iblockId);
        if ($taskId < 1) {
            return false;
        }

        $rights = new \CIBlockElementRights($iblockId, $elementId);
        $current = $rights->GetRights();
        $code = 'G' . $groupId;
        foreach ($current as $right) {
            if (is_array($right) && ($right['GROUP_CODE'] ?? '') === $code) {
                return false;
            }
        }

        $suffix = count($current);
        $current['n' . $suffix] = [
            'GROUP_CODE' => $code,
            'TASK_ID' => $taskId,
        ];

        return $rights->SetRights($current) === true;
    }

    private static function grantElementUserRight(int $iblockId, int $elementId, int $userId): bool
    {
        if (!class_exists(\CIBlockElementRights::class)) {
            return false;
        }

        $taskId = self::writeTaskId($iblockId);
        if ($taskId < 1) {
            return false;
        }

        $rights = new \CIBlockElementRights($iblockId, $elementId);
        $current = $rights->GetRights();
        $code = 'U' . $userId;
        foreach ($current as $right) {
            if (is_array($right) && ($right['GROUP_CODE'] ?? '') === $code) {
                return false;
            }
        }

        $suffix = count($current);
        $current['n' . $suffix] = [
            'GROUP_CODE' => $code,
            'TASK_ID' => $taskId,
        ];

        return $rights->SetRights($current) === true;
    }

    private static function grantSectionGroupRight(int $iblockId, int $sectionId, int $groupId): bool
    {
        if (!class_exists(\CIBlockSectionRights::class)) {
            return false;
        }

        $taskId = self::writeTaskId($iblockId);
        if ($taskId < 1) {
            return false;
        }

        $rights = new \CIBlockSectionRights($iblockId, $sectionId);
        $current = $rights->GetRights();
        $code = 'G' . $groupId;
        foreach ($current as $right) {
            if (is_array($right) && ($right['GROUP_CODE'] ?? '') === $code) {
                return false;
            }
        }

        $suffix = count($current);
        $current['n' . $suffix] = [
            'GROUP_CODE' => $code,
            'TASK_ID' => $taskId,
        ];

        return $rights->SetRights($current) === true;
    }

    private static function writeTaskId(int $iblockId): int
    {
        if (class_exists(\CIBlockRights::class) && method_exists(\CIBlockRights::class, 'LetterToTask')) {
            $taskId = (int) \CIBlockRights::LetterToTask($iblockId, 'W');
            if ($taskId > 0) {
                return $taskId;
            }
        }

        return 54;
    }

    /**
     * @param array<string, int> $stringIdToId
     */
    private static function deptManagerGroupId(array $stringIdToId): int
    {
        $fromMap = $stringIdToId['dept_manager'] ?? 0;
        if ($fromMap > 0) {
            return $fromMap;
        }

        $row = GroupTable::getList([
            'filter' => ['=STRING_ID' => Groups::GLOBAL_MANAGER_STRING_ID],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }
}