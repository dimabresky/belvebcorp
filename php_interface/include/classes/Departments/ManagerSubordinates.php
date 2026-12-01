<?php

namespace Belveb\Departments;

/**
 * Subordinate groups for dept_manager_<ID> (main V scope in Bitrix).
 */
final class ManagerSubordinates
{
    public const EMPLOYER_STRING_ID = 'employer';

    /** @var list<string> */
    public const DEFAULT_INCLUDE_STRING_IDS = [self::EMPLOYER_STRING_ID];

    /**
     * Groups that must never be linked as subordinates of dept_manager_<ID>.
     *
     * @var list<string>
     */
    public const FORBIDDEN_SUBORDINATE_STRING_IDS = [
        'dept_manager',
        'tech_support',
        'content_manager',
        'editor_career',
        'editor_awards',
        'editor_everest',
        'editor_wellbeing',
        'editor_teambuilding',
        'editor_edi',
        'editor_charity',
        'shop_manager',
        'boss',
    ];

    /**
     * @param array<string, mixed> $matrix
     * @return list<string>
     */
    public static function includeStringIdsFromMatrix(array $matrix): array
    {
        $block = $matrix['dept_manager_subordinates'] ?? [];
        if (!is_array($block)) {
            return self::DEFAULT_INCLUDE_STRING_IDS;
        }
        $raw = $block['include_string_ids'] ?? null;
        if (!is_array($raw) || $raw === []) {
            return self::DEFAULT_INCLUDE_STRING_IDS;
        }

        $list = [];
        foreach ($raw as $sid) {
            if (!is_string($sid) || trim($sid) === '') {
                continue;
            }
            $sid = trim($sid);
            if (self::isForbiddenStringId($sid)) {
                continue;
            }
            $list[] = $sid;
        }

        return $list !== [] ? array_values(array_unique($list)) : self::DEFAULT_INCLUDE_STRING_IDS;
    }

    public static function isForbiddenStringId(string $stringId): bool
    {
        $stringId = trim($stringId);
        if ($stringId === '') {
            return true;
        }
        if (in_array($stringId, self::FORBIDDEN_SUBORDINATE_STRING_IDS, true)) {
            return true;
        }
        if (str_starts_with($stringId, 'editor_')) {
            return true;
        }
        if (preg_match('/^dept_manager_\d+$/', $stringId) === 1) {
            return false;
        }
        if ($stringId === Groups::GLOBAL_MANAGER_STRING_ID) {
            return true;
        }

        return false;
    }

    /**
     * @param array<string, int> $stringIdToGroupId
     * @param list<string> $includeStringIds
     * @return list<int>
     */
    public static function plannedGroupIds(int $staffGroupId, array $stringIdToGroupId, array $includeStringIds): array
    {
        $ids = [];
        foreach ($includeStringIds as $stringId) {
            if (self::isForbiddenStringId($stringId)) {
                continue;
            }
            $gid = $stringIdToGroupId[$stringId] ?? null;
            if ($gid !== null && $gid > 0 && $gid !== 1 && $gid !== 2) {
                $ids[] = (int) $gid;
            }
        }
        if ($staffGroupId > 0 && $staffGroupId !== 1 && $staffGroupId !== 2) {
            $ids[] = $staffGroupId;
        }

        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    /**
     * @param list<int> $current
     * @param list<int> $planned
     */
    public static function subordinatesNeedUpdate(array $current, array $planned): bool
    {
        $a = array_values(array_unique(array_map('intval', $current)));
        $b = array_values(array_unique(array_map('intval', $planned)));
        sort($a, SORT_NUMERIC);
        sort($b, SORT_NUMERIC);

        return $a !== $b;
    }

    /**
     * @param list<int> $groupIds
     * @param array<int, string> $idToStringId
     */
    public static function formatGroupIdList(array $groupIds, array $idToStringId): string
    {
        if ($groupIds === []) {
            return '[]';
        }
        $labels = [];
        foreach ($groupIds as $gid) {
            $gid = (int) $gid;
            $labels[] = $idToStringId[$gid] ?? ('G' . $gid);
        }

        return '[' . implode(',', $labels) . ']';
    }
}