<?php

namespace Belveb\Departments;

use Belveb\Access\MatrixResolver;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Loader;
use Bitrix\Main\UserTable;

/**
 * Read-only DeptManager / department groups diagnostics (CLI).
 */
final class Diagnostics
{
    /**
     * @return array<string, mixed>
     */
    public static function forLogin(string $login): array
    {
        $user = UserTable::getList([
            'filter' => ['=LOGIN' => $login],
            'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'UF_DEPARTMENT', 'WORK_DEPARTMENT'],
            'limit' => 1,
        ])->fetch();

        if (!is_array($user)) {
            return ['error' => 'user_not_found', 'login' => $login];
        }

        return self::forUserId((int) $user['ID'], $user);
    }

    /**
     * @param array<string, mixed>|null $userRow
     * @return array<string, mixed>
     */
    public static function forUserId(int $userId, ?array $userRow = null): array
    {
        if ($userId < 1) {
            return ['error' => 'invalid_user_id'];
        }

        if ($userRow === null) {
            $userRow = UserTable::getList([
                'filter' => ['=ID' => $userId],
                'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'UF_DEPARTMENT', 'WORK_DEPARTMENT'],
                'limit' => 1,
            ])->fetch();
        }
        if (!is_array($userRow)) {
            return ['error' => 'user_not_found', 'userId' => $userId];
        }

        $groups = self::userGroups($userId);
        $ufDept = Groups::departmentIdFromFields($userRow['UF_DEPARTMENT'] ?? null);
        $resolvedDept = Groups::resolveDepartmentId($userId, $userRow);

        $subordinates = [];
        foreach ($groups as $group) {
            $gid = (int) ($group['ID'] ?? 0);
            if ($gid < 1) {
                continue;
            }
            $sub = \CGroup::GetSubordinateGroups($gid);
            if (is_array($sub) && $sub !== []) {
                $subordinates[$gid] = array_values(array_map('intval', $sub));
            }
        }

        $mainRights = [];
        foreach ($groups as $group) {
            $gid = (int) ($group['ID'] ?? 0);
            $sid = (string) ($group['STRING_ID'] ?? '');
            if ($gid < 1) {
                continue;
            }
            $letter = self::mainModuleLetter($gid);
            $mainRights[] = ['groupId' => $gid, 'stringId' => $sid, 'main' => $letter];
        }

        $iblocks = [
            'departments' => self::iblockSnapshot('departments'),
            'job_instructions' => self::iblockSnapshot('job_instructions'),
        ];

        return [
            'user' => [
                'id' => $userId,
                'login' => (string) ($userRow['LOGIN'] ?? ''),
                'name' => trim((string) ($userRow['LAST_NAME'] ?? '') . ' ' . (string) ($userRow['NAME'] ?? '')),
                'ufDepartment' => $ufDept,
                'workDepartment' => trim((string) ($userRow['WORK_DEPARTMENT'] ?? '')),
                'resolvedDepartment' => $resolvedDept,
                'membershipDepartment' => Groups::membershipDepartmentId($userId, $userRow),
                'managerScopeDepartmentIds' => Groups::managerScopeDepartmentIds($userId),
                'isGlobalDeptManager' => Groups::userHasGlobalDeptManagerRole($userId),
                'headDepartmentIds' => Groups::departmentIdsWhereUserIsHead($userId),
            ],
            'groups' => $groups,
            'subordinates' => $subordinates,
            'mainModuleRights' => $mainRights,
            'iblocks' => $iblocks,
        ];
    }

    /**
     * @return list<array{ID: int, STRING_ID: string, NAME: string}>
     */
    private static function userGroups(int $userId): array
    {
        $list = [];
        foreach (Groups::userGroupIdsPublic($userId) as $gid) {
            $g = GroupTable::getById($gid)->fetch();
            if (is_array($g)) {
                $list[] = [
                    'ID' => $gid,
                    'STRING_ID' => trim((string) ($g['STRING_ID'] ?? '')),
                    'NAME' => trim((string) ($g['NAME'] ?? '')),
                ];
            }
        }

        return $list;
    }

    private static function mainModuleLetter(int $groupId): string
    {
        if ($groupId < 1) {
            return '';
        }

        if (method_exists(\CGroup::class, 'GetModulePermission')) {
            $taskId = (int) \CGroup::GetModulePermission($groupId, 'main');
            if ($taskId > 0) {
                return strtoupper(trim((string) \CTask::GetLetter($taskId)));
            }
        }

        return '';
    }

    /**
     * @return array<string, mixed>
     */
    private static function iblockSnapshot(string $key): array
    {
        $out = ['key' => $key, 'id' => null, 'rightsMode' => null, 'groupLetters' => []];
        if (!Loader::includeModule('iblock')) {
            $out['error'] = 'iblock_module';

            return $out;
        }

        $matrix = self::loadMatrix();
        MatrixResolver::bootstrapFromMatrix($matrix);
        $meta = $matrix['iblocks'][$key] ?? null;
        if (!is_array($meta)) {
            $out['error'] = 'unknown_key';

            return $out;
        }

        $id = MatrixResolver::resolveIblockId($key, $meta);
        if ($id === null) {
            $out['error'] = 'not_found';

            return $out;
        }

        $out['id'] = $id;
        $row = \CIBlock::GetByID($id)->Fetch();
        if (is_array($row)) {
            $out['rightsMode'] = (string) ($row['RIGHTS_MODE'] ?? '');
            $out['name'] = (string) ($row['NAME'] ?? '');
        }

        $perms = \CIBlock::GetGroupPermissions($id);
        if (is_array($perms)) {
            foreach ($perms as $gid => $letter) {
                $gid = (int) $gid;
                $g = GroupTable::getById($gid)->fetch();
                $sid = is_array($g) ? (string) ($g['STRING_ID'] ?? ('G' . $gid)) : ('G' . $gid);
                $out['groupLetters'][$sid] = strtoupper((string) $letter);
            }
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private static function loadMatrix(): array
    {
        $docRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        foreach ([$docRoot . '/local/config/access_matrix.json', $docRoot . '/../config/access_matrix.json'] as $path) {
            if (!is_file($path)) {
                continue;
            }
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}