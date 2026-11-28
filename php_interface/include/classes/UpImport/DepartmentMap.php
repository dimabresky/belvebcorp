<?php

namespace Belveb\UpImport;

use Bitrix\Iblock\ElementTable;

final class DepartmentMap
{
    /** @var array<string, int>|null */
    private static ?array $xmlIdCache = null;

    /** @var array<string, true> */
    private static array $duplicateXmlIds = [];

    /** @var array<string, list<int>>|null */
    private static ?array $nameCache = null;

    /** @var bool */
    private static bool $loggedWarning = false;

    /** @var array<string, mixed>|null */
    private static ?array $groupMapCache = null;

    /**
     * Find department element ID by IndexZP and name.
     * Returns array with 'id' (int|null) and 'notFound' (bool).
     */
    public static function find(string $indexZp, string $name, string $tabNumber = '', bool $dryRun = false): array
    {
        $iblockId = defined('BELVEB_DEPARTMENTS_IBLOCK_ID')
            ? (int) constant('BELVEB_DEPARTMENTS_IBLOCK_ID')
            : 0;

        if ($iblockId < 1 || !class_exists(ElementTable::class)) {
            self::warnIblockMissing($dryRun);

            return ['id' => null, 'notFound' => false];
        }

        self::loadIblockCaches($iblockId);

        $indexZp = trim($indexZp);
        $normalized = self::normalize($name);

        if ($indexZp === '' && $normalized === '') {
            return ['id' => null, 'notFound' => false];
        }

        if ($indexZp !== '') {
            if (isset(self::$duplicateXmlIds[$indexZp])) {
                return ['id' => null, 'notFound' => true];
            }

            $byXmlId = self::$xmlIdCache[$indexZp] ?? null;
            if ($byXmlId !== null) {
                return ['id' => $byXmlId, 'notFound' => false];
            }
        }

        if ($normalized === '') {
            return ['id' => null, 'notFound' => true];
        }

        $byName = self::$nameCache[$normalized] ?? [];
        if (count($byName) === 1) {
            return ['id' => $byName[0], 'notFound' => false];
        }

        return ['id' => null, 'notFound' => $indexZp !== ''];
    }

    /**
     * Get group string ID for department.
     */
    public static function getGroup(string $indexZp, string $name): string
    {
        self::loadGroupMap();

        $map = self::$groupMapCache ?? [];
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

    /**
     * Load department iblock caches: XML_ID and NAME lookups.
     */
    private static function loadIblockCaches(int $iblockId): void
    {
        if (self::$xmlIdCache !== null && self::$nameCache !== null) {
            return;
        }

        self::$xmlIdCache = [];
        self::$duplicateXmlIds = [];
        self::$nameCache = [];

        $rows = ElementTable::getList([
            'filter' => [
                '=IBLOCK_ID' => $iblockId,
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID', 'XML_ID', 'NAME'],
        ])->fetchAll();

        $xmlIdTemp = [];
        foreach ($rows as $row) {
            $id = (int) $row['ID'];
            $xmlId = trim((string) ($row['XML_ID'] ?? ''));
            $name = trim((string) ($row['NAME'] ?? ''));

            if ($xmlId !== '') {
                if (!isset($xmlIdTemp[$xmlId])) {
                    $xmlIdTemp[$xmlId] = [];
                }
                $xmlIdTemp[$xmlId][] = $id;
            }

            if ($name !== '') {
                $normalized = self::normalize($name);
                if (!isset(self::$nameCache[$normalized])) {
                    self::$nameCache[$normalized] = [];
                }
                self::$nameCache[$normalized][] = $id;
            }
        }

        foreach ($xmlIdTemp as $xmlId => $ids) {
            if (count($ids) === 1) {
                self::$xmlIdCache[$xmlId] = $ids[0];
                continue;
            }

            self::$duplicateXmlIds[$xmlId] = true;
        }
    }

    /**
     * One WARN per process. Dry-run writes to the dry-run journal file.
     */
    private static function warnIblockMissing(bool $dryRun): void
    {
        if (self::$loggedWarning || !class_exists(Journal::class)) {
            return;
        }

        self::$loggedWarning = true;
        Journal::write(
            'WARN',
            'UP Import: BELVEB_DEPARTMENTS_IBLOCK_ID not set or invalid, skipping department assignment',
            '',
            $dryRun
        );
    }

    /**
     * Load group mapping from config file (for _group_* entries only).
     */
    private static function loadGroupMap(): void
    {
        if (self::$groupMapCache !== null) {
            return;
        }

        $file = __DIR__ . '/../config/up_department_map.php';
        if (!is_file($file)) {
            self::$groupMapCache = [];

            return;
        }

        $map = require $file;
        if (!is_array($map)) {
            self::$groupMapCache = [];

            return;
        }

        self::$groupMapCache = array_filter($map, static function ($key) {
            return is_string($key) && str_starts_with($key, '_group_');
        }, ARRAY_FILTER_USE_KEY);
    }

    /**
     * Reset cache (for testing).
     */
    public static function reset(): void
    {
        self::$xmlIdCache = null;
        self::$duplicateXmlIds = [];
        self::$nameCache = null;
        self::$groupMapCache = null;
        self::$loggedWarning = false;
    }
}
