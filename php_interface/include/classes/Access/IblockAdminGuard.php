<?php

namespace Belveb\Access;

use Bitrix\Main\GroupTable;

/**
 * Closes standard iblock admin UI for users who only inherit G2/employer read on an iblock.
 * Role-specific grants come from config/access_matrix.json → iblock_rights (same as setup_access).
 */
final class IblockAdminGuard
{
    /** @var list<string> */
    private const GUARDED_SCRIPTS = [
        'iblock_element_admin.php',
        'iblock_list_admin.php',
        'iblock_section_admin.php',
        'iblock_element_edit.php',
    ];

    private const MIN_LETTER_RANK = 1;

    /** @var array<string, mixed>|null */
    private static ?array $matrix = null;

    /** @var array<int, string>|null iblockId => matrix key */
    private static ?array $iblockIdToKey = null;

  /** @var array<string, int>|null string_id => group id */
    private static ?array $stringIdToGroupId = null;

    public static function onProlog(): void
    {
        if (!defined('ADMIN_SECTION') || ADMIN_SECTION !== true) {
            return;
        }

        $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if (!in_array($script, self::GUARDED_SCRIPTS, true)) {
            return;
        }

        $iblockId = (int) ($_REQUEST['IBLOCK_ID'] ?? 0);
        if ($iblockId <= 0) {
            return;
        }

        global $USER;
        if (!is_object($USER) || !$USER->IsAuthorized()) {
            return;
        }

        if ($USER->IsAdmin()) {
            return;
        }

        if (self::userHasExplicitIblockGrant((int) $USER->GetID(), $iblockId)) {
            return;
        }

        self::deny();
    }

    public static function userHasExplicitIblockGrant(int $userId, int $iblockId): bool
    {
        if ($userId <= 0 || $iblockId <= 0) {
            return false;
        }

        self::bootstrap();

        $iblockKey = self::$iblockIdToKey[$iblockId] ?? null;
        if ($iblockKey === null) {
            return false;
        }

        $rules = self::$matrix['iblock_rights'][$iblockKey] ?? null;
        if (!is_array($rules)) {
            return false;
        }

        $userStringIds = self::userRoleStringIds($userId);
        if ($userStringIds === []) {
            return false;
        }

        return self::hasExplicitGrantInRules($rules, $userStringIds);
    }

    /**
     * @param array<string, string> $rules
     * @param list<string> $userStringIds
     */
    public static function hasExplicitGrantInRules(array $rules, array $userStringIds): bool
    {
        foreach ($userStringIds as $stringId) {
            if (!isset($rules[$stringId])) {
                continue;
            }
            $letter = strtoupper(trim((string) $rules[$stringId]));
            if ($letter === '' || $letter === 'D') {
                continue;
            }
            if (self::letterRank($letter) >= self::MIN_LETTER_RANK) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public static function userRoleStringIds(int $userId): array
    {
        self::bootstrap();

        $groups = self::$matrix['groups'] ?? [];
        if (!is_array($groups)) {
            return [];
        }

        $roleToString = [];
        foreach ($groups as $role => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $stringId = $meta['string_id'] ?? null;
            if (is_string($stringId) && $stringId !== '') {
                $roleToString[$role] = $stringId;
            }
        }

        $userGroups = \CUser::GetUserGroup($userId);
        if (!is_array($userGroups)) {
            return [];
        }

        $ids = array_flip(array_map('intval', $userGroups));
        $matched = [];

        foreach ($roleToString as $stringId) {
            $groupId = self::$stringIdToGroupId[$stringId] ?? null;
            if ($groupId !== null && isset($ids[$groupId])) {
                $matched[] = $stringId;
            }
        }

        return $matched;
    }

    private static function deny(): void
    {
        if (!headers_sent()) {
            header($_SERVER['SERVER_PROTOCOL'] . ' 403 Forbidden');
        }
        echo 'Доступ запрещён';
        exit;
    }

    private static function bootstrap(): void
    {
        if (self::$matrix !== null) {
            return;
        }

        self::$matrix = self::loadMatrix();
        self::$iblockIdToKey = [];
        self::$stringIdToGroupId = [];

        $iblocks = self::$matrix['iblocks'] ?? [];
        if (is_array($iblocks)) {
            foreach ($iblocks as $key => $meta) {
                if (!is_array($meta)) {
                    continue;
                }
                if (isset($meta['id']) && is_numeric($meta['id'])) {
                    self::$iblockIdToKey[(int) $meta['id']] = (string) $key;
                }
            }
        }

        $groups = self::$matrix['groups'] ?? [];
        if (is_array($groups)) {
            foreach ($groups as $meta) {
                if (!is_array($meta)) {
                    continue;
                }
                $stringId = $meta['string_id'] ?? null;
                if (!is_string($stringId) || $stringId === '') {
                    continue;
                }
                if (isset($meta['id']) && is_numeric($meta['id'])) {
                    self::$stringIdToGroupId[$stringId] = (int) $meta['id'];
                }
            }
        }

        if (self::$stringIdToGroupId !== []) {
            return;
        }

        foreach (array_keys($groups) as $role) {
            $meta = $groups[$role] ?? null;
            if (!is_array($meta)) {
                continue;
            }
            $stringId = $meta['string_id'] ?? null;
            if (!is_string($stringId) || $stringId === '') {
                continue;
            }
            $row = GroupTable::getList([
                'filter' => ['=STRING_ID' => $stringId],
                'select' => ['ID'],
                'limit' => 1,
            ])->fetch();
            if (is_array($row)) {
                self::$stringIdToGroupId[$stringId] = (int) $row['ID'];
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function loadMatrix(): array
    {
        $docRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $candidates = [
            $docRoot . '/local/config/access_matrix.json',
            $docRoot . '/../config/access_matrix.json',
        ];

        foreach ($candidates as $path) {
            if (!is_file($path)) {
                continue;
            }
            $raw = file_get_contents($path);
            if ($raw === false) {
                continue;
            }
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return ['iblock_rights' => [], 'iblocks' => [], 'groups' => []];
    }

    private static function letterRank(string $letter): int
    {
        static $rank = ['D' => 0, 'R' => 1, 'U' => 2, 'W' => 3, 'X' => 4];

        return $rank[$letter] ?? 0;
    }
}