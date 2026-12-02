<?php

namespace Belveb\Access;

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Loader;

/**
 * Resolves matrix group string_id and iblock keys to numeric IDs (per-request cache).
 */
final class MatrixResolver
{
    /** @var array<string, int>|null */
    private static ?array $stringIdToGroupId = null;

    /** @var array<int, string>|null */
    private static ?array $iblockIdToKey = null;

    /** @var array<string, int|null> */
    private static array $resolveIblockIdCache = [];

    /**
     * @param array<string, mixed> $matrix
     */
    public static function bootstrapFromMatrix(array $matrix): void
    {
        if (self::$stringIdToGroupId !== null && self::$iblockIdToKey !== null) {
            return;
        }

        $groups = $matrix['groups'] ?? [];
        $iblocks = $matrix['iblocks'] ?? [];

        self::$stringIdToGroupId = self::buildStringIdToGroupId(
            is_array($groups) ? $groups : [],
            static fn (string $stringId): ?int => self::lookupGroupIdByStringId($stringId)
        );

        self::$iblockIdToKey = self::buildIblockIdToKey(is_array($iblocks) ? $iblocks : []);
    }

    public static function resetCache(): void
    {
        self::$stringIdToGroupId = null;
        self::$iblockIdToKey = null;
        self::$resolveIblockIdCache = [];
    }

    /**
     * @return array<string, int>
     */
    public static function stringIdToGroupIdMap(): array
    {
        return self::$stringIdToGroupId ?? [];
    }

    /**
     * @return array<int, string>
     */
    public static function iblockIdToKeyMap(): array
    {
        return self::$iblockIdToKey ?? [];
    }

    public static function iblockKeyForId(int $iblockId): ?string
    {
        return self::$iblockIdToKey[$iblockId] ?? null;
    }

    /**
     * @param array<string, array<string, mixed>> $groups
     * @param callable(string): ?int|null $lookup null = skip DB lookup for missing ids
     * @return array<string, int>
     */
    public static function buildStringIdToGroupId(array $groups, ?callable $lookup = null): array
    {
        $map = [];

        foreach ($groups as $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $stringId = $meta['string_id'] ?? null;
            if (!is_string($stringId) || $stringId === '') {
                continue;
            }
            if (isset($meta['id']) && is_numeric($meta['id'])) {
                $map[$stringId] = (int) $meta['id'];
                continue;
            }
            if ($lookup !== null) {
                $resolved = $lookup($stringId);
                if ($resolved !== null && $resolved > 0) {
                    $map[$stringId] = $resolved;
                }
            }
        }

        return $map;
    }

    /**
     * @param array<string, array<string, mixed>> $iblocks
     * @param callable(string, array<string, mixed>): ?int|null $lookup deprecated; always {@see resolveIblockId}
     * @return array<int, string>
     */
    public static function buildIblockIdToKey(array $iblocks, ?callable $lookup = null): array
    {
        unset($lookup);

        $map = [];

        foreach ($iblocks as $key => $meta) {
            if (!is_array($meta)) {
                continue;
            }

            $id = self::resolveIblockId((string) $key, $meta);
            if ($id !== null && $id > 0) {
                $map[$id] = (string) $key;
            }
        }

        return $map;
    }

    /**
     * Single source of truth for matrix iblock key → numeric id (setup_access and IblockAdminGuard).
     *
     * Priority: (1) key env e.g. BELVEB_DEPARTMENTS_IBLOCK_ID, (2) type+code in iblock module,
     * (3) snapshot id in matrix meta — same order as {@see resolveIblockId}.
     *
     * @param array<string, mixed> $meta
     */
    public static function resolveIblockIdForKey(string $key, array $meta, ?callable $lookup = null): ?int
    {
        if ($lookup !== null) {
            $resolved = $lookup($key, $meta);
            if ($resolved !== null && $resolved > 0) {
                return $resolved;
            }
        }

        return self::resolveIblockId($key, $meta);
    }

    /**
     * @param array<string, mixed> $meta
     */
    public static function resolveIblockId(string $key, array $meta): ?int
    {
        $cacheKey = $key . '|' . json_encode($meta['id'] ?? '') . '|' . ($meta['type'] ?? '') . '|' . ($meta['code'] ?? '');
        if (array_key_exists($cacheKey, self::$resolveIblockIdCache)) {
            return self::$resolveIblockIdCache[$cacheKey];
        }

        $resolved = self::resolveIblockIdUncached($key, $meta);
        self::$resolveIblockIdCache[$cacheKey] = $resolved;

        return $resolved;
    }

    /**
     * @param array<string, mixed> $meta
     */
    private static function resolveIblockIdUncached(string $key, array $meta): ?int
    {
        if ($key === 'departments' && defined('BELVEB_DEPARTMENTS_IBLOCK_ID')) {
            $envId = (int) constant('BELVEB_DEPARTMENTS_IBLOCK_ID');
            if ($envId > 0) {
                return $envId;
            }
        }

        $idFromDatabase = self::lookupIblockIdByTypeAndCode($meta);
        if ($idFromDatabase !== null && $idFromDatabase > 0) {
            return $idFromDatabase;
        }

        return self::snapshotIblockId($meta);
    }

    /**
     * @param array<string, mixed> $meta
     */
    private static function lookupIblockIdByTypeAndCode(array $meta): ?int
    {
        $type = (string) ($meta['type'] ?? '');
        $code = (string) ($meta['code'] ?? '');
        if (!self::codeSupportsDatabaseLookup($code)) {
            return null;
        }

        if (!class_exists(Loader::class) || !Loader::includeModule('iblock')) {
            return null;
        }

        $row = IblockTable::getList([
            'filter' => ['=IBLOCK_TYPE_ID' => $type, '=CODE' => $code],
            'select' => ['ID'],
            'limit' => 1,
            'cache' => ['ttl' => 0],
        ])->fetch();

        if (!is_array($row)) {
            return null;
        }

        $id = (int) ($row['ID'] ?? 0);

        return $id > 0 ? $id : null;
    }

    /**
     * @param array<string, mixed> $meta
     */
    private static function snapshotIblockId(array $meta): ?int
    {
        if (!isset($meta['id']) || !is_numeric($meta['id'])) {
            return null;
        }

        $id = (int) $meta['id'];

        return $id > 0 ? $id : null;
    }

    private static function codeSupportsDatabaseLookup(string $code): bool
    {
        return $code !== '' && !str_starts_with($code, '(');
    }

    private static function lookupGroupIdByStringId(string $stringId): ?int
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
}