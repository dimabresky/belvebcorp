<?php

namespace Belveb\Access;

/**
 * Ensures Bitrix module tasks with explicit operations (e.g. main tech_support: view_all_users + view_event_log).
 */
final class ModuleCustomTasks
{
    public const TASK_MAIN_TECH_SUPPORT = 'belveb_main_tech_support';

    /** @var list<string> */
    public const MAIN_TECH_SUPPORT_OPERATIONS = [
        'view_own_profile',
        'view_all_users',
        'view_groups',
        'view_tasks',
        'view_other_settings',
        'view_event_log',
    ];

    /**
     * @param list<string> $current
     * @param list<string> $desired
     */
    public static function operationsNeedUpdate(array $current, array $desired): bool
    {
        $a = array_values(array_unique(array_map('strval', $current)));
        $b = array_values(array_unique(array_map('strval', $desired)));
        sort($a, SORT_STRING);
        sort($b, SORT_STRING);

        return $a !== $b;
    }

    /**
     * @param array<string, mixed> $matrix
     * @return array<string, array{moduleId: string, taskName: string, taskLetter: string, logicalLetter: string, groupStringId: string}>
     */
    public static function assignmentMapFromMatrix(array $matrix): array
    {
        $map = [];
        $definitions = $matrix['module_custom_tasks'] ?? [];
        if (!is_array($definitions)) {
            return $map;
        }

        foreach ($definitions as $moduleId => $tasks) {
            if (!is_array($tasks)) {
                continue;
            }
            foreach ($tasks as $taskName => $meta) {
                if (!is_array($meta) || str_starts_with((string) $taskName, '_')) {
                    continue;
                }
                $taskLetter = self::normalizeLetter((string) ($meta['task_letter'] ?? 'Q'));
                if ($taskLetter === '') {
                    $taskLetter = 'Q';
                }
                $logicalLetter = self::normalizeLetter((string) ($meta['module_letter'] ?? ''));
                $groups = $meta['groups'] ?? [];
                if (!is_array($groups)) {
                    continue;
                }
                foreach ($groups as $groupStringId) {
                    if (!is_string($groupStringId) || $groupStringId === '') {
                        continue;
                    }
                    $key = $moduleId . ':' . $groupStringId;
                    $map[$key] = [
                        'moduleId' => (string) $moduleId,
                        'taskName' => (string) $taskName,
                        'taskLetter' => $taskLetter,
                        'logicalLetter' => $logicalLetter,
                        'groupStringId' => $groupStringId,
                    ];
                }
            }
        }

        return $map;
    }

    /**
     * @param array<string, mixed> $meta
     * @return list<string>
     */
    public static function operationsFromDefinition(array $meta): array
    {
        $ops = $meta['operations'] ?? [];
        if (!is_array($ops)) {
            return [];
        }
        $list = [];
        foreach ($ops as $op) {
            if (is_string($op) && $op !== '') {
                $list[] = $op;
            }
        }

        return $list;
    }

    public static function findTaskIdByName(string $moduleId, string $taskName): ?int
    {
        if (!class_exists(\CTask::class)) {
            return null;
        }

        $row = \CTask::GetList(
            [],
            [
                'MODULE_ID' => $moduleId,
                'BINDING' => 'module',
                'NAME' => $taskName,
            ]
        )->Fetch();

        return $row ? (int) $row['ID'] : null;
    }

    /**
     * @param array<string, mixed> $meta
     * @return array{taskId: ?int, operationsChanged: bool, created: bool}
     */
    public static function ensureTask(string $moduleId, string $taskName, array $meta, bool $apply): array
    {
        $operations = self::operationsFromDefinition($meta);
        if ($operations === []) {
            return ['taskId' => null, 'operationsChanged' => false, 'created' => false];
        }

        $taskId = self::findTaskIdByName($moduleId, $taskName);
        $created = false;

        if ($taskId === null && $apply) {
            $taskLetter = self::normalizeLetter((string) ($meta['task_letter'] ?? 'Q'));
            if ($taskLetter === '') {
                $taskLetter = 'Q';
            }
            $taskId = (int) \CTask::Add([
                'NAME' => $taskName,
                'MODULE_ID' => $moduleId,
                'LETTER' => $taskLetter,
                'BINDING' => 'module',
                'DESCRIPTION' => (string) ($meta['title'] ?? $taskName),
            ]);
            if ($taskId <= 0) {
                return ['taskId' => null, 'operationsChanged' => false, 'created' => false];
            }
            $created = true;
        }

        if ($taskId === null) {
            return ['taskId' => null, 'operationsChanged' => true, 'created' => false];
        }

        $currentOps = self::taskOperationNames($taskId);
        $operationsChanged = self::operationsNeedUpdate($currentOps, $operations);

        if ($operationsChanged && $apply) {
            \CTask::SetOperations($taskId, $operations, true);
        }

        return ['taskId' => $taskId, 'operationsChanged' => $operationsChanged, 'created' => $created];
    }

    /**
     * @return list<string>
     */
    public static function taskOperationNames(int $taskId): array
    {
        if ($taskId <= 0 || !class_exists(\CTask::class)) {
            return [];
        }

        $ops = \CTask::GetOperations($taskId, true);
        if (!is_array($ops)) {
            return [];
        }

        $names = [];
        foreach ($ops as $op) {
            if (is_string($op) && $op !== '') {
                $names[] = $op;
                continue;
            }
            if (is_numeric($op)) {
                $opId = (int) $op;
                if ($opId > 0 && class_exists(\COperation::class)) {
                    $row = \COperation::GetByID($opId);
                    if (is_array($row) && !empty($row['NAME'])) {
                        $names[] = (string) $row['NAME'];
                    }
                }
            }
        }

        return $names;
    }

    private static function normalizeLetter(string $letter): string
    {
        return strtoupper(trim($letter));
    }
}