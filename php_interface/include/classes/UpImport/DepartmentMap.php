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
     * Reset cache (for testing).
     */
    public static function reset(): void
    {
        self::$xmlIdCache = null;
        self::$duplicateXmlIds = [];
        self::$nameCache = null;
        self::$loggedWarning = false;
    }
}
