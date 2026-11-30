<?php

namespace Belveb\Access;

/**
 * Pure merge helpers for Bitrix access rights (used by setup_access.php and unit tests).
 */
final class AccessMatrix
{
    /** @var array<string, int> */
    private const IBLOCK_RANK = [
        'D' => 0,
        'R' => 1,
        'U' => 2,
        'W' => 3,
        'X' => 4,
    ];

    /** @var array<string, int> */
    private const FOLDER_RANK = [
        'D' => 0,
        'R' => 1,
        'W' => 2,
        'X' => 3,
    ];

    /** @var array<string, array<string, int>> */
    private const MODULE_RANK = [
        'main' => ['D' => 0, 'P' => 1, 'R' => 2, 'T' => 3, 'V' => 4, 'W' => 5],
        'iblock' => ['D' => 0, 'R' => 1, 'W' => 2],
        'fileman' => ['D' => 0, 'F' => 1, 'W' => 2],
    ];

    /**
     * @param array<int|string, string> $current groupId => letter
     * @param array<int|string, string> $additions groupId => letter
     * @return array{merged: array<int|string, string>, changed: bool}
     */
    public static function mergeIblockPermissions(array $current, array $additions): array
    {
        $merged = $current;
        $changed = false;

        foreach ($additions as $groupId => $letter) {
            $groupKey = is_numeric($groupId) ? (int) $groupId : $groupId;
            $incoming = self::normalizeLetter($letter);
            if ($incoming === '') {
                continue;
            }

            $existing = isset($merged[$groupKey]) ? self::normalizeLetter((string) $merged[$groupKey]) : 'D';
            $max = self::maxIblock($existing, $incoming);
            if ($max !== $existing) {
                $merged[$groupKey] = $max;
                $changed = true;
            }
        }

        return ['merged' => $merged, 'changed' => $changed];
    }

    /**
     * @param array<int|string, string> $current
     * @param array<int|string, string> $additions
     * @param bool $protectAdmin Do not lower group 1 on /bitrix/admin/
     * @return array{merged: array<int|string, string>, changed: bool}
     */
    public static function mergeFolderPermissions(array $current, array $additions, bool $protectAdmin = false): array
    {
        $merged = $current;
        $changed = false;

        foreach ($additions as $groupId => $letter) {
            $groupKey = is_numeric($groupId) ? (int) $groupId : $groupId;
            $incoming = self::normalizeLetter($letter);
            if ($incoming === '') {
                continue;
            }

            $existing = isset($merged[$groupKey]) ? self::normalizeLetter((string) $merged[$groupKey]) : 'D';
            $max = self::maxFolder($existing, $incoming);

            if ($protectAdmin && (int) $groupKey === 1 && self::folderRank($max) < self::folderRank($existing)) {
                continue;
            }

            if ($max !== $existing) {
                $merged[$groupKey] = $max;
                $changed = true;
            }
        }

        return ['merged' => $merged, 'changed' => $changed];
    }

    /**
     * Folder rules from the matrix are authoritative for the groups they name: the letter is SET,
     * including D (that is how a guest is closed out). Groups the matrix does not name keep their rights.
     *
     * @param array<int|string, string> $current group id or "*" => letter (read from .access.php)
     * @param array<int|string, string> $rules group id or "*" => letter
     * @param bool $protectAdmin kept for the call signature; group 1 is never touched
     * @return array{merged: array<int|string, string>, changed: bool}
     */
    public static function applyFolderRules(array $current, array $rules, bool $protectAdmin = false): array
    {
        $merged = $current;
        $changed = false;
        foreach ($rules as $groupId => $letter) {
            $groupKey = is_numeric($groupId) ? (int) $groupId : (string) $groupId;
            $incoming = self::normalizeLetter($letter);
            if ($incoming === '') {
                continue;
            }
            if ($groupKey === 1) {
                continue; // administrators: never touched (they pass any check anyway)
            }
            $existing = isset($merged[$groupKey]) ? self::normalizeLetter((string) $merged[$groupKey]) : null;
            if ($existing !== $incoming) {
                $merged[$groupKey] = $incoming;
                $changed = true;
            }
        }

        return ['merged' => $merged, 'changed' => $changed];
    }

    /**
     * "G2": "D" also closes "*" (every group without its own entry). Otherwise a signed-in user
     * whose groups are not listed would inherit R from the parent folder, and a guest would too.
     *
     * @param array<string, string> $rules
     * @return array<string, string>
     */
    public static function expandGuestDeny(array $rules): array
    {
        if (isset($rules['G2']) && strtoupper(trim((string) $rules['G2'])) === 'D' && !isset($rules['*'])) {
            $rules['*'] = 'D';
        }

        return $rules;
    }

    /**
     * @return array{level: string, changed: bool}
     */
    public static function mergeModuleLevel(string $module, string $current, string $desired): array
    {
        $module = strtolower(trim($module));
        $current = self::normalizeLetter($current);
        $desired = self::normalizeLetter($desired);
        if ($desired === '') {
            return ['level' => $current, 'changed' => false];
        }

        $max = self::maxModule($module, $current, $desired);

        return ['level' => $max, 'changed' => $max !== $current];
    }

    /**
     * Module levels from the access matrix are authoritative for named groups (not a max-merge).
     *
     * @return array{level: string, changed: bool}
     */
    public static function applyModuleLevelFromMatrix(string $current, string $desired): array
    {
        $current = self::normalizeLetter($current);
        $desired = self::normalizeLetter($desired);
        if ($desired === '') {
            return ['level' => $current, 'changed' => false];
        }

        return ['level' => $desired, 'changed' => $desired !== $current];
    }

    /**
     * Whether module letter in b_module_group and/or task level must be updated (main, fileman use tasks).
     */
    public static function modulePermissionNeedsUpdate(
        string $currentLetter,
        string $currentTaskLetter,
        string $desired,
        bool $compareTask = false,
        ?int $currentTaskId = null,
        ?int $desiredTaskId = null
    ): array {
        $currentLetter = self::normalizeLetter($currentLetter);
        $currentTaskLetter = self::normalizeLetter($currentTaskLetter);
        $desired = self::normalizeLetter($desired);
        if ($desired === '') {
            return ['level' => $currentLetter, 'changed' => false];
        }

        $usesCustomTask = $desiredTaskId !== null && $desiredTaskId > 0;

        if ($usesCustomTask) {
            $letterMismatch = $desired !== $currentLetter;
            $taskIdMismatch = $compareTask && $currentTaskId !== $desiredTaskId;

            return [
                'level' => $desired,
                'changed' => $letterMismatch || $taskIdMismatch,
            ];
        }

        $letterMismatch = $desired !== $currentLetter;
        $taskMismatch = $compareTask && $desired !== $currentTaskLetter;

        return [
            'level' => $desired,
            'changed' => $letterMismatch || $taskMismatch,
        ];
    }

    /**
     * @param list<string> $codes existing G<ID> entries (e.g. G7)
     * @param list<int> $groupIds to add
     * @return array{merged: list<string>, added: list<string>, changed: bool}
     */
    public static function mergeShowPanelForUsers(array $codes, array $groupIds): array
    {
        $set = [];
        foreach ($codes as $code) {
            $trimmed = trim((string) $code);
            if ($trimmed !== '') {
                $set[$trimmed] = true;
            }
        }

        $added = [];
        foreach ($groupIds as $groupId) {
            $groupId = (int) $groupId;
            if ($groupId <= 0) {
                continue;
            }
            $code = 'G' . $groupId;
            if (!isset($set[$code])) {
                $set[$code] = true;
                $added[] = $code;
            }
        }

        $merged = array_keys($set);
        sort($merged, SORT_STRING);

        return [
            'merged' => $merged,
            'added' => $added,
            'changed' => $added !== [],
        ];
    }

    /**
     * Expand @auth and G2 tokens to numeric group IDs.
     *
     * @param array<string, string> $rules
     * @param array<string, int> $stringIdToId
     * @param list<string> $authStringIds
     * @return array<int, string>
     */
    public static function expandFolderRules(array $rules, array $stringIdToId, array $authStringIds): array
    {
        $expanded = [];

        foreach ($rules as $key => $letter) {
            if (str_starts_with($key, '_')) {
                continue;
            }

            $normalized = self::normalizeLetter($letter);
            if ($normalized === '') {
                continue;
            }

            if ($key === '*') {
                $expanded['*'] = $normalized;
                continue;
            }

            if ($key === 'G2') {
                $expanded[2] = $normalized;
                continue;
            }

            if ($key === '@auth') {
                foreach ($authStringIds as $stringId) {
                    $groupId = $stringIdToId[$stringId] ?? null;
                    if ($groupId === null) {
                        continue;
                    }
                    $expanded[$groupId] = self::maxFolder($expanded[$groupId] ?? 'D', $normalized);
                }
                continue;
            }

            if (ctype_digit((string) $key)) {
                $groupId = (int) $key;
                $expanded[$groupId] = self::maxFolder($expanded[$groupId] ?? 'D', $normalized);
                continue;
            }

            $groupId = $stringIdToId[$key] ?? null;
            if ($groupId !== null) {
                $expanded[$groupId] = self::maxFolder($expanded[$groupId] ?? 'D', $normalized);
            }
        }

        return $expanded;
    }

    /**
     * @param array<string, string> $iblockRights matrix key => string_id => letter
     * @param array<string, int> $stringIdToId
     * @return array<int, string>
     */
    public static function iblockRightsForKey(array $iblockRights, array $stringIdToId): array
    {
        $add = [];
        foreach ($iblockRights as $stringId => $letter) {
            if (str_starts_with($stringId, '_')) {
                continue;
            }
            $groupId = $stringIdToId[$stringId] ?? null;
            if ($groupId === null) {
                continue;
            }
            $add[$groupId] = self::normalizeLetter($letter);
        }

        return $add;
    }

    /**
     * Where Bitrix stores the rights of a folder or file: in the PARENT directory's .access.php,
     * under the basename key ("/" for the site root). Same rule as CMain::SetFileAccessPermission.
     *
     * @return array{file: string, key: string}
     */
    public static function accessLocation(string $documentRoot, string $publicPath): array
    {
        $docRoot = rtrim($documentRoot, '/');
        $path = '/' . trim($publicPath, '/');
        if ($path === '/') {
            return ['file' => $docRoot . '/.access.php', 'key' => '/'];
        }
        $pos = (int) strrpos($path, '/');

        return [
            'file' => $docRoot . substr($path, 0, $pos) . '/.access.php',
            'key' => substr($path, $pos + 1),
        ];
    }

    /**
     * Dry-run placeholder group ids (negative) are shown as "new:<string_id>".
     *
     * @param array<int|string, string> $permissions
     * @param array<int, string> $labels
     * @return array<int|string, string>
     */
    public static function labelPlaceholders(array $permissions, array $labels): array
    {
        $named = [];
        foreach ($permissions as $group => $letter) {
            $named[is_int($group) && isset($labels[$group]) ? $labels[$group] : $group] = $letter;
        }

        return $named;
    }

    public static function formatPermissions(array $permissions): string
    {
        if ($permissions === []) {
            return '{}';
        }

        ksort($permissions, SORT_NUMERIC);
        $parts = [];
        foreach ($permissions as $groupId => $letter) {
            $parts[] = $groupId . '=' . $letter;
        }

        return implode(',', $parts);
    }

    private static function normalizeLetter(string $letter): string
    {
        return strtoupper(trim($letter));
    }

    private static function maxIblock(string $a, string $b): string
    {
        return self::iblockRank($a) >= self::iblockRank($b) ? $a : $b;
    }

    private static function maxFolder(string $a, string $b): string
    {
        return self::folderRank($a) >= self::folderRank($b) ? $a : $b;
    }

    private static function maxModule(string $module, string $a, string $b): string
    {
        $rankA = self::moduleRank($module, $a);
        $rankB = self::moduleRank($module, $b);

        return $rankA >= $rankB ? $a : $b;
    }

    private static function iblockRank(string $letter): int
    {
        return self::IBLOCK_RANK[$letter] ?? 0;
    }

    private static function folderRank(string $letter): int
    {
        return self::FOLDER_RANK[$letter] ?? 0;
    }

    private static function moduleRank(string $module, string $letter): int
    {
        $map = self::MODULE_RANK[$module] ?? ['D' => 0, $letter => 1];

        return $map[$letter] ?? 0;
    }
}