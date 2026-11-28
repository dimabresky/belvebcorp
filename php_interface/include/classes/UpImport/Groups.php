<?php

namespace Belveb\UpImport;

use Bitrix\Main\GroupTable;
use Bitrix\Main\UserGroupTable;

final class Groups
{
    /** @var array<string, int>|null */
    private static ?array $cache = null;

    /**
     * Assign groups to user based on department and CAT field.
     * Returns array of group IDs to assign.
     *
     * @return list<int>
     */
    public static function assign(string $indexZp, string $leaf, string $cat, string $position): array
    {
        $baseGroup = DepartmentMap::getGroup($indexZp, $leaf);
        $groups = [];

        $employerId = self::groupId('employer');
        $bossId = self::groupId('boss');

        if ($employerId > 0 && $baseGroup === 'employer') {
            $groups[] = $employerId;
        }

        // Boss assignment: primary by CAT=1, fallback by position keywords if CAT is empty
        if ($bossId > 0) {
            if ($cat === '1') {
                $groups[] = $bossId;
            } elseif ($cat === '' && self::isBossByPosition($position)) {
                $groups[] = $bossId;
            }
        }

        return array_values(array_unique($groups));
    }

    /**
     * Check if position indicates boss (fallback when CAT is empty).
     * Per spec: words "начальник", "руководитель", "директор" without leading "заместитель".
     */
    public static function isBossByPosition(string $position): bool
    {
        $lower = mb_strtolower($position);

        if (preg_match('/^заместитель\b/u', $lower)) {
            return false;
        }

        return preg_match('/\b(начальник|руководитель|директор)\b/u', $lower) === 1;
    }

    /**
     * Update user groups, preserving editor_career, editor_absence, and admin.
     */
    public static function updateUserGroups(int $userId, array $newGroups): void
    {
        $current = self::getUserGroups($userId);
        $preserve = [];

        foreach ($current as $groupId) {
            $stringId = self::groupStringId($groupId);
            if (in_array($stringId, ['editor_career', 'editor_absence'], true) || $groupId === 1) {
                $preserve[] = $groupId;
            }
        }

        $final = array_values(array_unique(array_merge($preserve, $newGroups)));

        $existing = $current;
        $toAdd = array_diff($final, $existing);
        $toRemove = array_diff($existing, $final);

        foreach ($toRemove as $groupId) {
            if ($groupId === 1) {
                continue;
            }
            UserGroupTable::delete(['USER_ID' => $userId, 'GROUP_ID' => $groupId]);
        }

        foreach ($toAdd as $groupId) {
            UserGroupTable::add([
                'USER_ID' => $userId,
                'GROUP_ID' => $groupId,
                'DATE_ACTIVE_FROM' => null,
                'DATE_ACTIVE_TO' => null,
            ]);
        }
    }

    /**
     * @return list<int>
     */
    private static function getUserGroups(int $userId): array
    {
        $rows = UserGroupTable::getList([
            'filter' => ['=USER_ID' => $userId],
            'select' => ['GROUP_ID'],
        ])->fetchAll();

        $groups = [];
        foreach ($rows as $row) {
            $groups[] = (int) $row['GROUP_ID'];
        }

        return $groups;
    }

    private static function groupId(string $stringId): int
    {
        self::loadCache();

        return self::$cache[$stringId] ?? 0;
    }

    private static function groupStringId(int $id): string
    {
        self::loadCache();

        foreach (self::$cache as $stringId => $groupId) {
            if ($groupId === $id) {
                return $stringId;
            }
        }

        return '';
    }

    private static function loadCache(): void
    {
        if (self::$cache !== null) {
            return;
        }

        $rows = GroupTable::getList([
            'select' => ['ID', 'STRING_ID'],
        ])->fetchAll();

        $cache = [];
        foreach ($rows as $row) {
            $stringId = trim((string) ($row['STRING_ID'] ?? ''));
            if ($stringId !== '') {
                $cache[$stringId] = (int) $row['ID'];
            }
        }

        self::$cache = $cache;
    }

    public static function reset(): void
    {
        self::$cache = null;
    }
}
