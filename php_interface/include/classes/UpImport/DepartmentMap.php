<?php

namespace Belveb\UpImport;

use Bitrix\Iblock\ElementTable;

final class DepartmentMap
{
    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /**
     * Find department element ID by IndexZP and name.
     * Returns null if not found or multiple matches.
     * Logs a warning if department is not found.
     */
    public static function find(string $indexZp, string $name, string $tabNumber = ''): ?int
    {
        self::load();

        $normalized = self::normalize($name);
        if ($normalized === '') {
            return null;
        }

        $map = self::$cache ?? [];
        $key = $indexZp . '|' . $normalized;
        if (isset($map[$key])) {
            return (int) $map[$key];
        }

        $byName = $map['_name_' . $normalized] ?? null;
        if ($byName !== null) {
            return (int) $byName;
        }

        $byIndex = $map['_index_' . $indexZp] ?? null;
        if ($byIndex !== null) {
            return (int) $byIndex;
        }

        $iblockId = defined('BELVEB_DEPARTMENTS_IBLOCK_ID')
            ? (int) constant('BELVEB_DEPARTMENTS_IBLOCK_ID')
            : 0;

        if ($iblockId < 1) {
            return null;
        }

        $rows = ElementTable::getList([
            'filter' => [
                '=IBLOCK_ID' => $iblockId,
                '=ACTIVE' => 'Y',
                '=NAME' => $name,
            ],
            'select' => ['ID'],
        ])->fetchAll();

        if (count($rows) === 1) {
            return (int) $rows[0]['ID'];
        }

        // Department not found - log warning
        if ($tabNumber !== '' && $indexZp !== '') {
            Journal::write(
                'WARN',
                sprintf('Unknown department: TabNum: %s | IndexZP: %s', $tabNumber, $indexZp),
                '',
                false
            );
        }

        return null;
    }

    /**
     * Get group string ID for department.
     */
    public static function getGroup(string $indexZp, string $name): string
    {
        self::load();

        $map = self::$cache ?? [];
        $normalized = self::normalize($name);
        $key = $indexZp . '|' . $normalized;

        $group = $map['_group_' . $key] ?? null;
        if ($group !== null) {
            return (string) $group;
        }

        $group = $map['_group__name_' . $normalized] ?? null;
        if ($group !== null) {
            return (string) $group;
        }

        $group = $map['_group__index_' . $indexZp] ?? null;
        if ($group !== null) {
            return (string) $group;
        }

        return 'employer';
    }

    /**
     * Normalize name: trim, collapse spaces, lowercase.
     */
    public static function normalize(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/\s+/', ' ', $name) ?? $name;

        return mb_strtolower($name);
    }

    private static function load(): void
    {
        if (self::$cache !== null) {
            return;
        }

        $file = __DIR__ . '/../config/up_department_map.php';
        if (!is_file($file)) {
            self::$cache = [];

            return;
        }

        $map = require $file;
        if (!is_array($map)) {
            self::$cache = [];

            return;
        }

        self::$cache = $map;
    }

    /**
     * Reset cache (for testing).
     */
    public static function reset(): void
    {
        self::$cache = null;
    }
}
