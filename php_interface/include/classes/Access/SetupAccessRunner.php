<?php

namespace Belveb\Access;

use Belveb\Departments\Catalog;
use Belveb\Departments\Groups;
use Belveb\Departments\ManagerSubordinates;
use Bitrix\Main\Config\Option;
use Bitrix\Main\GroupTable;
use Bitrix\Main\UserTable;
use CIBlock;
use CGroup;
use CMain;

/**
 * Applies config/access_matrix.json (additive merge, dry-run by default).
 */
final class SetupAccessRunner
{
    private bool $apply;
    /** @var list<string> */
    private array $only;
    private ?string $dumpIdsPath;
    private string $matrixPath;

    /** @var array<string, mixed> */
    private array $matrix;
    /** @var array<string, int> string_id => id */
    private array $stringIdToId = [];
    /** @var array<string, int> ROLE key => id */
    private array $roleToGroupId = [];

    /** @var list<array{object: string, before: string, after: string, action: string}> */
    private array $rows = [];

    /** @var array<int, string> dry-run placeholder id (negative) => "new:<string_id>" */
    private array $placeholders = [];

    /** One backup directory per run. */
    private ?string $backupDir = null;

    public function __construct(
        string $matrixPath,
        bool $apply = false,
        array $only = [],
        ?string $dumpIdsPath = null
    ) {
        $this->matrixPath = $matrixPath;
        $this->apply = $apply;
        $this->only = $only;
        $this->dumpIdsPath = $dumpIdsPath;
    }

    public function run(): int
    {
        if (!is_file($this->matrixPath)) {
            fwrite(STDERR, "Matrix not found: {$this->matrixPath}\n");

            return 1;
        }

        $raw = file_get_contents($this->matrixPath);
        if ($raw === false) {
            fwrite(STDERR, "Cannot read matrix\n");

            return 1;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            fwrite(STDERR, "Invalid JSON in matrix\n");

            return 1;
        }

        $this->matrix = $decoded;
        $this->resolveGroups();

        if ($this->shouldRun('groups')) {
            $this->stepGroups();
        }
        if ($this->shouldRun('iblocks')) {
            $this->stepIblocks();
        }
        if ($this->shouldRun('extended')) {
            $this->stepExtended();
        }
        if ($this->shouldRun('folders')) {
            $this->stepFolders();
        }
        if ($this->shouldRun('modules')) {
            $this->stepModules();
        }
        if ($this->shouldRun('panel')) {
            $this->stepPanel();
        }
        if ($this->shouldRun('dept_subordinates')) {
            $this->stepDeptManagerSubordinates();
        }
        if ($this->dumpIdsPath !== null) {
            $this->stepDumpIds();
        }

        $this->printTable();

        return 0;
    }

    private function shouldRun(string $step): bool
    {
        return $this->only === [] || in_array($step, $this->only, true);
    }

    private function resolveGroups(): void
    {
        $groups = $this->matrix['groups'] ?? [];
        foreach ($groups as $role => $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = $row['id'] ?? null;
            $stringId = $row['string_id'] ?? null;
            if ($id !== null) {
                $this->roleToGroupId[$role] = (int) $id;
            }
            if (is_string($stringId) && $stringId !== '') {
                $resolved = $this->findGroupIdByStringId($stringId);
                if ($resolved !== null) {
                    $this->stringIdToId[$stringId] = $resolved;
                    $this->roleToGroupId[$role] = $resolved;
                }
            }
        }

        // Groups referenced only by STRING_ID (e.g. "boss" in @auth) are not in matrix.groups.
        $extra = $this->matrix['authorized_groups_alias']['@auth'] ?? [];
        foreach (is_array($extra) ? $extra : [] as $stringId) {
            if (!is_string($stringId) || $stringId === '' || isset($this->stringIdToId[$stringId])) {
                continue;
            }
            $resolved = $this->findGroupIdByStringId($stringId);
            if ($resolved !== null) {
                $this->stringIdToId[$stringId] = $resolved;
            }
        }
    }

    private function findGroupIdByStringId(string $stringId): ?int
    {
        static $cache = [];
        if (array_key_exists($stringId, $cache)) {
            return $cache[$stringId];
        }

        $row = GroupTable::getList([
            'filter' => ['=STRING_ID' => $stringId],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        $cache[$stringId] = $row ? (int) $row['ID'] : null;

        return $cache[$stringId];
    }

    private function stepGroups(): void
    {
        $groups = $this->matrix['groups'] ?? [];
        foreach ($groups as $role => $row) {
            if (!is_array($row)) {
                continue;
            }
            $stringId = $row['string_id'] ?? null;
            if (!is_string($stringId) || $stringId === '') {
                continue;
            }
            if (($row['status'] ?? '') !== 'to_create') {
                continue;
            }

            $existing = $this->findGroupIdByStringId($stringId);
            if ($existing !== null) {
                $this->row("group:{$stringId}", 'exists', "id={$existing}", 'noop');
                $this->stringIdToId[$stringId] = $existing;
                $this->roleToGroupId[$role] = $existing;
                continue;
            }

            $fields = [
                'NAME' => (string) ($row['title'] ?? $stringId),
                'STRING_ID' => $stringId,
                'DESCRIPTION' => (string) ($row['description'] ?? ''),
                'ACTIVE' => 'Y',
            ];

            $this->row("group:{$stringId}", '—', json_encode($fields, JSON_UNESCAPED_UNICODE), 'set');

            if (!$this->apply) {
                // Placeholder so that the dry-run shows the rights of groups that do not exist yet.
                $placeholder = -1 - count($this->placeholders);
                $this->placeholders[$placeholder] = 'new:' . $stringId;
                $this->stringIdToId[$stringId] = $placeholder;
                $this->roleToGroupId[$role] = $placeholder;
                continue;
            }

            if ($this->apply) {
                $group = new CGroup();
                $newId = (int) $group->Add($fields);
                if ($newId <= 0) {
                    fwrite(STDERR, "CGroup::Add failed for {$stringId}: " . $group->LAST_ERROR . "\n");
                    continue;
                }
                $this->stringIdToId[$stringId] = $newId;
                $this->roleToGroupId[$role] = $newId;
            }
        }
    }

    private function stepIblocks(): void
    {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            fwrite(STDERR, "iblock module not loaded\n");

            return;
        }

        $rights = $this->matrix['iblock_rights'] ?? [];
        $iblocks = $this->matrix['iblocks'] ?? [];

        foreach ($rights as $key => $rule) {
            if (!is_array($rule) || str_starts_with((string) $key, '_')) {
                continue;
            }
            $hasGrant = false;
            foreach ($rule as $ruleKey => $ruleValue) {
                if (!str_starts_with((string) $ruleKey, '_')) {
                    $hasGrant = true;
                    break;
                }
            }
            if (!$hasGrant) {
                continue;
            }

            $meta = $iblocks[$key] ?? null;
            if (!is_array($meta)) {
                fwrite(STDERR, "Warning: unknown iblock key {$key}\n");
                continue;
            }

            $iblockId = MatrixResolver::resolveIblockId($key, $meta);
            if ($iblockId === null) {
                fwrite(STDERR, "Warning: iblock not found for {$key}\n");
                continue;
            }

            $add = AccessMatrix::iblockRightsForKey($rule, $this->stringIdToId);
            if ($add === []) {
                continue;
            }

            $current = CIBlock::GetGroupPermissions($iblockId);
            if (!is_array($current)) {
                $current = [];
            }

            $merged = AccessMatrix::mergeIblockPermissions($current, $add);
            $before = $this->format($current);
            $after = $this->format($merged['merged']);
            $action = $merged['changed'] ? 'set' : 'noop';
            $this->row("iblock:{$key}", $before, $after, $action);

            if ($merged['changed'] && $this->apply) {
                CIBlock::SetPermission($iblockId, $merged['merged']);
            }
        }
    }

    private function stepExtended(): void
    {
        $rights = $this->matrix['iblock_rights'] ?? [];
        $hasExtended = false;
        foreach ($rights as $rule) {
            if (is_array($rule) && isset($rule['_extended'])) {
                $hasExtended = true;
                break;
            }
        }

        if (!$hasExtended) {
            return;
        }

        if (!class_exists(\Belveb\Departments\Groups::class)) {
            $this->row('extended', '—', '—', 'skip');
            fwrite(STDOUT, "extended: skipped: Belveb\\Departments\\Groups missing\n");

            return;
        }

        $result = IblockExtendedRights::applyFromMatrix($this->matrix, $this->apply, $this->stringIdToId);
        $action = $result['changed'] > 0 ? 'set' : 'noop';
        $this->row('extended', '—', 'changed=' . (int) $result['changed'], $action);
        foreach ($result['messages'] as $line) {
            fwrite(STDOUT, 'extended: ' . $line . "\n");
        }
    }

    private function stepFolders(): void
    {
        global $APPLICATION;

        if (!is_object($APPLICATION)) {
            fwrite(STDERR, "APPLICATION not available\n");

            return;
        }

        $folders = $this->matrix['folders'] ?? [];
        $authGroups = $this->matrix['authorized_groups_alias']['@auth'] ?? [];
        if (!is_array($authGroups)) {
            $authGroups = [];
        }

        $siteId = defined('SITE_ID') ? (string) SITE_ID : 's1';

        foreach ($folders as $path => $rules) {
            if (!is_array($rules)) {
                continue;
            }

            // GetFileAccessPermission() returns the effective right of the CURRENT user
            // (task ids in task mode), not the per-group table. Read $PERM from the file.
            $current = $this->readFolderPermissions($path);

            $rules = AccessMatrix::expandGuestDeny($rules);
            $additions = AccessMatrix::expandFolderRules($rules, $this->stringIdToId, $authGroups);
            $protect = $path === '/bitrix/admin/';
            $merged = AccessMatrix::applyFolderRules($current, $additions, $protect);

            $before = $this->format($current);
            $after = $this->format($merged['merged']);
            $action = $merged['changed'] ? 'set' : 'noop';
            $this->row("folder:{$path}", $before, $after, $action);

            if ($merged['changed'] && $this->apply) {
                if (!$this->backupAccessFile($path)) {
                    fwrite(STDERR, "Backup failed for {$path}, folder skipped\n");
                    continue;
                }
                $APPLICATION->SetFileAccessPermission([$siteId, $path], $merged['merged']);
            }
        }
    }

    /**
     * @return array{file: string, key: string}
     */
    private function accessLocation(string $publicPath): array
    {
        return AccessMatrix::accessLocation((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), $publicPath);
    }

    /**
     * @return array<int|string, string> group id or "*" => letter
     */
    private function readFolderPermissions(string $publicPath): array
    {
        $location = $this->accessLocation($publicPath);
        if (!is_file($location['file'])) {
            return [];
        }
        $read = static function (string $file): array {
            $PERM = [];
            include $file;

            return is_array($PERM) ? $PERM : [];
        };
        $perm = $read($location['file'])[$location['key']] ?? [];
        $result = [];
        foreach (is_array($perm) ? $perm : [] as $group => $value) {
            if (is_int($value) || ctype_digit((string) $value)) {
                $value = (string) \CTask::GetLetter((int) $value);
            }
            $result[$group] = strtoupper((string) $value);
        }

        return $result;
    }

    private function backupAccessFile(string $publicPath): bool
    {
        $location = $this->accessLocation($publicPath);
        if (!is_file($location['file'])) {
            return true;
        }
        $docRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        if ($this->backupDir === null) {
            $this->backupDir = $docRoot . '/upload/belveb_access_backup/' . date('Y-m-d_His');
        }
        if (!is_dir($this->backupDir) && !mkdir($this->backupDir, 0750, true)) {
            return false;
        }
        $relative = ltrim(substr($location['file'], strlen($docRoot)), '/');
        $dest = $this->backupDir . '/' . str_replace('/', '__', $relative);
        if (is_file($dest)) {
            return true; // the same parent file was already saved in this run
        }

        return copy($location['file'], $dest);
    }

    /**
     * @param array<int|string, string> $permissions
     */
    private function format(array $permissions): string
    {
        return AccessMatrix::formatPermissions(AccessMatrix::labelPlaceholders($permissions, $this->placeholders));
    }

    private function stepModules(): void
    {
        $customAssignments = ModuleCustomTasks::assignmentMapFromMatrix($this->matrix);
        $customTaskIds = $this->ensureCustomModuleTasks();

        $modules = $this->matrix['modules'] ?? [];
        $main = new CMain();

        foreach ($modules as $moduleId => $levels) {
            if (!is_array($levels)) {
                continue;
            }

            foreach ($levels as $stringId => $desired) {
                if (str_starts_with((string) $stringId, '_')) {
                    continue;
                }

                $groupId = $this->stringIdToId[$stringId] ?? null;
                if ($groupId === null || $groupId <= 0) {
                    continue;
                }
                if ($groupId === 1 || $groupId === 2) {
                    continue;
                }

                $assignmentKey = $moduleId . ':' . $stringId;
                $custom = $customAssignments[$assignmentKey] ?? null;

                $desiredLetter = $custom !== null
                    ? $custom['taskLetter']
                    : (string) $desired;

                $currentLetter = (string) $main->GetGroupRight($moduleId, [$groupId], 'N', 'N');
                $currentTaskId = $this->getModuleTaskIdForGroup($groupId, (string) $moduleId);
                $currentTaskLetter = $currentTaskId > 0
                    ? strtoupper(trim((string) \CTask::GetLetter($currentTaskId)))
                    : '';

                $desiredTaskId = null;
                if ($custom !== null) {
                    $desiredTaskId = $customTaskIds[$custom['taskName']] ?? null;
                }

                $compareTask = in_array((string) $moduleId, ['main', 'fileman'], true);
                $merge = AccessMatrix::modulePermissionNeedsUpdate(
                    $currentLetter === '' ? 'D' : $currentLetter,
                    $currentTaskLetter,
                    $desiredLetter,
                    $compareTask,
                    $currentTaskId > 0 ? $currentTaskId : null,
                    $desiredTaskId
                );

                $before = $this->formatModuleModuleState(
                    $currentLetter,
                    $currentTaskId,
                    $custom !== null ? $custom['taskName'] : null
                );
                $after = $custom !== null
                    ? $merge['level'] . '(task:' . $custom['taskName'] . ')'
                    : $merge['level'];
                if ($custom !== null && $custom['logicalLetter'] !== '') {
                    $after .= '[' . $custom['logicalLetter'] . ']';
                }
                $action = 'noop';

                if ($merge['changed']) {
                    if ($custom !== null) {
                        if ($desiredTaskId === null || $desiredTaskId <= 0) {
                            $this->row(
                                "module:{$moduleId}:{$stringId}",
                                $before,
                                $after,
                                'warn: custom task missing ' . $custom['taskName']
                            );
                            continue;
                        }
                        $action = 'set';
                    } else {
                        $taskId = \CTask::GetIdByLetter($merge['level'], $moduleId, 'module');
                        if ($taskId === false) {
                            $this->row(
                                "module:{$moduleId}:{$stringId}",
                                $before,
                                $after,
                                'warn: no task for letter ' . $merge['level']
                            );
                            continue;
                        }
                        $desiredTaskId = (int) $taskId;
                        $action = 'set';
                    }
                }

                $this->row("module:{$moduleId}:{$stringId}", $before, $after, $action);

                if ($action === 'set' && $this->apply) {
                    $main->SetGroupRight($moduleId, $groupId, $merge['level']);
                    if ($desiredTaskId !== null && $desiredTaskId > 0) {
                        $this->setModuleTaskForGroup($groupId, (string) $moduleId, $desiredTaskId);
                    }
                }
            }
        }
    }

    /**
     * @return array<string, int> taskName => id
     */
    private function ensureCustomModuleTasks(): array
    {
        $definitions = $this->matrix['module_custom_tasks'] ?? [];
        if (!is_array($definitions)) {
            return [];
        }

        $resolved = [];
        foreach ($definitions as $moduleId => $tasks) {
            if (!is_array($tasks)) {
                continue;
            }
            foreach ($tasks as $taskName => $meta) {
                if (!is_array($meta) || str_starts_with((string) $taskName, '_')) {
                    continue;
                }
                $result = ModuleCustomTasks::ensureTask((string) $moduleId, (string) $taskName, $meta, $this->apply);
                $ops = ModuleCustomTasks::operationsFromDefinition($meta);
                $existingId = ModuleCustomTasks::findTaskIdByName((string) $moduleId, (string) $taskName);
                $beforeOps = $existingId !== null
                    ? ModuleCustomTasks::taskOperationNames($existingId)
                    : [];

                if ($result['created'] || $result['operationsChanged']) {
                    $action = $this->apply ? 'set' : 'noop';
                    if (!$this->apply && ($existingId === null || ModuleCustomTasks::operationsNeedUpdate($beforeOps, $ops))) {
                        $action = 'set';
                    }
                    $this->row(
                        'module_task:' . $moduleId . ':' . $taskName,
                        $existingId !== null ? 'id=' . $existingId : '—',
                        'ops=' . count($ops),
                        $action
                    );
                } else {
                    $this->row(
                        'module_task:' . $moduleId . ':' . $taskName,
                        $existingId !== null ? 'id=' . $existingId : '—',
                        'ops=' . count($ops),
                        'noop'
                    );
                }

                if ($result['taskId'] !== null && $result['taskId'] > 0) {
                    $resolved[(string) $taskName] = $result['taskId'];
                } elseif ($existingId !== null) {
                    $resolved[(string) $taskName] = $existingId;
                }
            }
        }

        return $resolved;
    }

    private function formatModuleModuleState(string $letter, int $taskId, ?string $expectedTaskName = null): string
    {
        $letter = strtoupper(trim($letter));
        if ($letter === '') {
            $letter = 'D';
        }
        if ($taskId <= 0) {
            return $letter;
        }

        if ($expectedTaskName !== null) {
            $row = \CTask::GetByID($taskId)->Fetch();
            $name = is_array($row) ? (string) ($row['NAME'] ?? '') : '';
            if ($name === $expectedTaskName) {
                return $letter . '(task:' . $expectedTaskName . ')';
            }

            return $letter . '(taskId:' . $taskId . '!=' . $expectedTaskName . ')';
        }

        $taskLetter = strtoupper(trim((string) \CTask::GetLetter($taskId)));
        if ($taskLetter === '' || $taskLetter === $letter) {
            return $letter;
        }

        return $letter . '(task:' . $taskLetter . ')';
    }

    private function currentModuleTaskLetter(int $groupId, string $moduleId): string
    {
        $taskId = $this->getModuleTaskIdForGroup($groupId, $moduleId);
        if ($taskId <= 0) {
            return '';
        }

        return strtoupper(trim((string) \CTask::GetLetter($taskId)));
    }

    private function getModuleTaskIdForGroup(int $groupId, string $moduleId): int
    {
        if (method_exists(CGroup::class, 'GetModulePermission')) {
            return (int) CGroup::GetModulePermission($groupId, $moduleId);
        }

        if (!class_exists(\Bitrix\Main\GroupTaskTable::class)) {
            return 0;
        }

        $row = \Bitrix\Main\GroupTaskTable::getList([
            'filter' => [
                '=GROUP_ID' => $groupId,
                '=TASK.MODULE_ID' => $moduleId,
                '=TASK.BINDING' => 'module',
            ],
            'select' => ['TASK_ID'],
            'limit' => 1,
        ])->fetch();

        return $row ? (int) $row['TASK_ID'] : 0;
    }

    private function setModuleTaskForGroup(int $groupId, string $moduleId, int $taskId): void
    {
        if ($taskId <= 0) {
            return;
        }

        if (method_exists(CGroup::class, 'SetModulePermission')) {
            CGroup::SetModulePermission($groupId, $moduleId, $taskId);

            return;
        }

        CGroup::SetTasksForModule($moduleId, [
            $groupId => ['ID' => $taskId],
        ]);
    }

    private function stepPanel(): void
    {
        $panel = $this->matrix['panel'] ?? [];
        $showFor = $panel['show_for'] ?? null;
        if (!is_array($showFor)) {
            fwrite(STDERR, "Warning: panel.show_for missing in matrix\n");

            return;
        }

        $groupIds = [];
        foreach ($showFor as $stringId) {
            if (!is_string($stringId) || $stringId === '') {
                continue;
            }
            $groupId = $this->stringIdToId[$stringId] ?? null;
            if ($groupId !== null && $groupId > 0) {
                $groupIds[] = (int) $groupId;
            }
        }

        $rawCurrent = Option::get('main', 'show_panel_for_users', '');
        $current = @unserialize($rawCurrent, ['allowed_classes' => false]);
        if (!is_array($current)) {
            $current = [];
        }

        $hideRaw = Option::get('main', 'hide_panel_for_users', '');
        $hide = @unserialize($hideRaw, ['allowed_classes' => false]);
        if (!is_array($hide)) {
            $hide = [];
        }

        foreach ($groupIds as $groupId) {
            $code = 'G' . $groupId;
            if (in_array($code, $hide, true)) {
                fwrite(STDERR, "Warning: {$code} is in hide_panel_for_users; not changing hide list\n");
            }
        }

        $merge = AccessMatrix::mergeShowPanelForUsers($current, $groupIds);
        $before = $this->formatPanelCodes($current);
        $after = $this->formatPanelCodes($merge['merged']);
        $action = $merge['changed'] ? 'set' : 'noop';
        $this->row('panel:show_panel_for_users', $before, $after, $action);

        if ($merge['changed'] && $this->apply) {
            Option::set('main', 'show_panel_for_users', serialize($merge['merged']));
        }
    }

    /**
     * @param array<int|string, mixed> $codes
     */
    private function formatPanelCodes(array $codes): string
    {
        $list = [];
        foreach ($codes as $code) {
            $trimmed = trim((string) $code);
            if ($trimmed !== '') {
                $list[] = $trimmed;
            }
        }
        sort($list, SORT_STRING);
        if ($list === []) {
            return '[]';
        }

        return '[' . implode(',', $list) . ']';
    }

    private function stepDumpIds(): void
    {
        $payload = [
            'iblock' => [],
            'type' => [],
            'group' => [],
            'user' => [],
        ];

        foreach ($this->matrix['iblocks'] ?? [] as $key => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $id = MatrixResolver::resolveIblockId($key, $meta);
            if ($id !== null) {
                $payload['iblock'][$key] = $id;
            }
            if (isset($meta['type'])) {
                $payload['type'][$key] = $meta['type'];
            }
        }

        foreach ($this->matrix['groups'] ?? [] as $role => $meta) {
            if (isset($this->roleToGroupId[$role])) {
                $payload['group'][$role] = $this->roleToGroupId[$role];
            }
        }

        foreach ($this->matrix['groups'] ?? [] as $role => $meta) {
            if (!is_array($meta) || !isset($meta['account_env']['login'])) {
                continue;
            }
            $envKey = (string) $meta['account_env']['login'];
            if (!str_starts_with($envKey, 'ROLE_') || !str_ends_with($envKey, '_LOGIN')) {
                continue;
            }
            $login = belvebEnv($envKey);
            if ($login === '') {
                fwrite(STDERR, "user:{$role} не найден — задайте {$envKey}\n");

                continue;
            }

            $user = UserTable::getList([
                'filter' => ['=LOGIN' => $login],
                'select' => ['ID'],
                'limit' => 1,
            ])->fetch();

            if ($user) {
                $payload['user'][$role] = (int) $user['ID'];
            }
        }

        $this->appendDeptColleagueUserId($payload);
        $this->appendAdminDenyUserId($payload);

        $dir = dirname($this->dumpIdsPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(
            $this->dumpIdsPath,
            json_encode(
                $payload,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT
            ) . "\n"
        );

        $this->row('dump-ids', '—', $this->dumpIdsPath, 'set');
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function appendDeptColleagueUserId(array &$payload): void
    {
        if (!class_exists(\Belveb\Departments\Groups::class)) {
            return;
        }

        $managerId = (int) ($payload['user']['DEPT_MANAGER'] ?? 0);
        if ($managerId < 1) {
            return;
        }

        $scope = \Belveb\Departments\Groups::managerScopeDepartmentIds($managerId);
        if ($scope === []) {
            fwrite(STDERR, "DEPT_COLLEAGUE: dept_manager user {$managerId} has no manager scope\n");

            return;
        }

        $colleague = null;
        foreach ($scope as $deptId) {
            $colleague = UserTable::getList([
                'filter' => [
                    '=ACTIVE' => 'Y',
                    '!ID' => $managerId,
                    '=UF_DEPARTMENT' => $deptId,
                ],
                'select' => ['ID'],
                'order' => ['ID' => 'ASC'],
                'limit' => 1,
            ])->fetch();
            if (is_array($colleague)) {
                break;
            }
        }

        if (is_array($colleague)) {
            $payload['user']['DEPT_COLLEAGUE'] = (int) $colleague['ID'];
        } else {
            fwrite(STDERR, 'DEPT_COLLEAGUE: no colleague with UF_DEPARTMENT in manager scope '
                . implode(',', $scope) . "\n");
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function appendAdminDenyUserId(array &$payload): void
    {
        $adminGid = (int) ($this->roleToGroupId['ADMIN'] ?? 0);
        if ($adminGid < 1) {
            fwrite(STDERR, "ADMIN_DENY: ADMIN group id not resolved\n");

            return;
        }

        $managerId = (int) ($payload['user']['DEPT_MANAGER'] ?? 0);
        $candidate = UserTable::getList([
            'filter' => [
                '=ACTIVE' => 'Y',
                '=GROUPS.GROUP_ID' => $adminGid,
            ],
            'select' => ['ID'],
            'order' => ['ID' => 'ASC'],
            'limit' => 20,
        ]);

        while ($user = $candidate->fetch()) {
            if (!is_array($user)) {
                continue;
            }
            $targetId = (int) ($user['ID'] ?? 0);
            if ($targetId < 2 || ($managerId > 0 && $targetId === $managerId)) {
                continue;
            }
            $payload['user']['ADMIN_DENY'] = $targetId;

            return;
        }

        fwrite(STDERR, "ADMIN_DENY: no active administrator account for deny probe\n");
    }

    private function persistAccessAdminGroupId(): void
    {
        $adminGid = (int) ($this->roleToGroupId['ADMIN'] ?? 0);
        if ($adminGid < 1) {
            $this->row('option:access_admin_group_id', '—', 'ADMIN role unresolved', 'warn');

            return;
        }
        if ($this->apply) {
            Option::set('belveb', 'access_admin_group_id', (string) $adminGid);
        }
        $this->row('option:access_admin_group_id', '—', (string) $adminGid, $this->apply ? 'set' : 'noop');
    }

    private function stepDeptManagerSubordinates(): void
    {
        if (!class_exists(Catalog::class)) {
            fwrite(STDERR, "dept_subordinates: Catalog not available\n");

            return;
        }

        $this->persistAccessAdminGroupId();

        $globalManagerGid = $this->stringIdToId[Groups::GLOBAL_MANAGER_STRING_ID]
            ?? Groups::groupIdForString(Groups::GLOBAL_MANAGER_STRING_ID);
        if ($globalManagerGid > 0) {
            $planned = Groups::globalDeptManagerSubordinateGroupIds();
            $current = Groups::subordinateGroupIds($globalManagerGid);
            $labelMap = $this->groupIdLabelMap($current, $planned);
            $before = ManagerSubordinates::formatGroupIdList($current, $labelMap);
            $after = ManagerSubordinates::formatGroupIdList($planned, $labelMap);
            $changed = ManagerSubordinates::subordinatesNeedUpdate($current, $planned);
            $this->row('subordinate:dept_manager', $before, $after, $changed ? 'set' : 'noop');
            if ($this->apply) {
                Groups::syncGlobalDeptManagerAccess(true);
            } else {
                Groups::syncGlobalDeptManagerAccess(false);
            }
        }

        $include = ManagerSubordinates::includeStringIdsFromMatrix($this->matrix);
        foreach ($include as $stringId) {
            if (isset($this->stringIdToId[$stringId])) {
                continue;
            }
            $resolved = $this->findGroupIdByStringId($stringId);
            if ($resolved !== null && $resolved > 0) {
                $this->stringIdToId[$stringId] = $resolved;
            }
        }

        foreach (Catalog::plain(false) as $dept) {
            $deptId = (int) ($dept['id'] ?? 0);
            if ($deptId < 1) {
                continue;
            }

            $managerSid = Groups::managerStringId($deptId);
            $staffSid = Groups::staffStringId($deptId);
            $managerGid = $this->stringIdToId[$managerSid] ?? Groups::groupIdForString($managerSid);
            $staffGid = $this->stringIdToId[$staffSid] ?? Groups::groupIdForString($staffSid);
            if ($managerGid < 1 || $staffGid < 1) {
                $this->row("subordinate:{$managerSid}", '—', 'missing group', 'warn');
                continue;
            }

            $planned = ManagerSubordinates::plannedGroupIds($staffGid, $this->stringIdToId, $include);
            $current = Groups::subordinateGroupIds($managerGid);
            $labelMap = $this->groupIdLabelMap($current, $planned);
            $before = ManagerSubordinates::formatGroupIdList($current, $labelMap);
            $after = ManagerSubordinates::formatGroupIdList($planned, $labelMap);
            $changed = ManagerSubordinates::subordinatesNeedUpdate($current, $planned);

            $this->row("subordinate:{$managerSid}", $before, $after, $changed ? 'set' : 'noop');

            if ($changed && $this->apply) {
                \CGroup::SetSubordinateGroups($managerGid, $planned);
            }
        }

        $risk = Groups::employerUsersWithoutDeptStaffGroup();
        $this->row(
            'audit:employer_users_without_dept_staff',
            'count=' . $risk['count'],
            'ids=' . json_encode($risk['userIds']),
            'noop'
        );
    }

    /**
     * @param list<int> ...$lists
     * @return array<int, string>
     */
    private function groupIdLabelMap(array ...$lists): array
    {
        $map = [];
        foreach ($this->stringIdToId as $stringId => $groupId) {
            $map[(int) $groupId] = (string) $stringId;
        }

        $ids = [];
        foreach ($lists as $list) {
            foreach ($list as $id) {
                $ids[] = (int) $id;
            }
        }
        foreach (array_values(array_unique($ids)) as $groupId) {
            if ($groupId < 1 || isset($map[$groupId])) {
                continue;
            }
            $row = GroupTable::getById($groupId)->fetch();
            if (is_array($row)) {
                $sid = trim((string) ($row['STRING_ID'] ?? ''));
                $map[$groupId] = $sid !== '' ? $sid : ('G' . $groupId);
            }
        }

        return $map;
    }

    private function row(string $object, string $before, string $after, string $action): void
    {
        $this->rows[] = [
            'object' => $object,
            'before' => $before,
            'after' => $after,
            'action' => $action,
        ];
    }

    private function printTable(): void
    {
        fwrite(STDOUT, str_pad('object', 48) . " | before | after | action\n");
        fwrite(STDOUT, str_repeat('-', 80) . "\n");
        foreach ($this->rows as $row) {
            fwrite(STDOUT, sprintf(
                "%-48s | %s | %s | %s\n",
                mb_strimwidth($row['object'], 0, 48, '…'),
                mb_strimwidth($row['before'], 0, 24, '…'),
                mb_strimwidth($row['after'], 0, 24, '…'),
                $row['action']
            ));
        }

        if ($this->dumpIdsPath !== null) {
            fwrite(STDOUT, "\nWrote role and iblock ids to {$this->dumpIdsPath} (--apply not required for this file).\n");
        }

        $showDryRun = !$this->apply;
        if ($showDryRun && $this->dumpIdsPath !== null) {
            $showDryRun = false;
            foreach ($this->rows as $row) {
                if ($row['action'] === 'set' && $row['object'] !== 'dump-ids') {
                    $showDryRun = true;
                    break;
                }
            }
        }

        if ($showDryRun) {
            fwrite(STDOUT, "\nDry run: pass --apply to write changes.\n");
        }
    }
}