<?php

namespace Belveb\Access;

use Bitrix\Iblock\IblockTable;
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

            $iblockId = $this->resolveIblockId($key, $meta);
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
            $before = AccessMatrix::formatPermissions($current);
            $after = AccessMatrix::formatPermissions($merged['merged']);
            $action = $merged['changed'] ? 'set' : 'noop';
            $this->row("iblock:{$key}", $before, $after, $action);

            if ($merged['changed'] && $this->apply) {
                CIBlock::SetGroupPermissions($iblockId, $merged['merged']);
            }
        }
    }

    private function resolveIblockId(string $key, array $meta): ?int
    {
        if (isset($meta['id']) && is_numeric($meta['id'])) {
            return (int) $meta['id'];
        }

        $type = (string) ($meta['type'] ?? '');
        $code = (string) ($meta['code'] ?? '');
        if ($code === '' || str_starts_with($code, '(')) {
            return null;
        }

        $row = IblockTable::getList([
            'filter' => ['=IBLOCK_TYPE_ID' => $type, '=CODE' => $code],
            'select' => ['ID'],
            'limit' => 1,
            'cache' => ['ttl' => 0],
        ])->fetch();

        return $row ? (int) $row['ID'] : null;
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

        $this->row('extended', '—', '—', 'skip');
        fwrite(STDOUT, "extended: skipped: no dept groups\n");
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

            $current = $APPLICATION->GetFileAccessPermission([$siteId, $path], [], true);
            if (!is_array($current)) {
                $current = [];
            }

            $additions = AccessMatrix::expandFolderRules($rules, $this->stringIdToId, $authGroups);
            $protect = $path === '/bitrix/admin/';
            $merged = AccessMatrix::mergeFolderPermissions($current, $additions, $protect);

            $before = AccessMatrix::formatPermissions($current);
            $after = AccessMatrix::formatPermissions($merged['merged']);
            $action = $merged['changed'] ? 'set' : 'noop';
            $this->row("folder:{$path}", $before, $after, $action);

            if ($merged['changed'] && $this->apply) {
                $this->backupAccessFile($path);
                $APPLICATION->SetFileAccessPermission([$siteId, $path], $merged['merged']);
            }
        }
    }

    private function backupAccessFile(string $publicPath): void
    {
        $docRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        if ($docRoot === '') {
            return;
        }

        $trimmed = trim($publicPath, '/');
        $accessPath = $trimmed === ''
            ? $docRoot . '/.access.php'
            : $docRoot . '/' . $trimmed . '/.access.php';

        if (!is_file($accessPath)) {
            return;
        }

        $date = date('Y-m-d_His');
        $backupDir = $docRoot . '/upload/belveb_access_backup/' . $date;
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $dest = $backupDir . '/.access.php';
        @copy($accessPath, $dest);
    }

    private function stepModules(): void
    {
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
                if ($groupId === null) {
                    continue;
                }

                $current = (string) $main->GetGroupRight($moduleId, [$groupId], 'N', 'N');
                $merge = AccessMatrix::mergeModuleLevel((string) $moduleId, $current, (string) $desired);
                $action = $merge['changed'] ? 'set' : 'noop';
                $this->row(
                    "module:{$moduleId}:{$stringId}",
                    $current === '' ? 'D' : $current,
                    $merge['level'],
                    $action
                );

                if ($merge['changed'] && $this->apply) {
                    $main->SetGroupRight($moduleId, $groupId, $merge['level']);
                }
            }
        }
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
            $id = $this->resolveIblockId($key, $meta);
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

        $dir = dirname($this->dumpIdsPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(
            $this->dumpIdsPath,
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n"
        );

        $this->row('dump-ids', '—', $this->dumpIdsPath, $this->apply ? 'set' : 'noop');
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

        if (!$this->apply) {
            fwrite(STDOUT, "\nDry run: pass --apply to write changes.\n");
        }
    }
}