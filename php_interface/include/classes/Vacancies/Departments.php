<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;

final class Departments
{
    private const CACHE_TTL = 3600;

    private const CACHE_DIR = '/belveb/vacancies/departments';

    /**
     * @return list<array{id: int, name: string, sort: int, active: bool}>
     */
    public static function all(bool $activeOnly = true): array
    {
        $rows = self::cached();
        if (!$activeOnly) {
            return $rows;
        }

        return array_values(array_filter(
            $rows,
            static fn (array $row): bool => $row['active'] === true
        ));
    }

    /**
     * @return array{id: int, name: string, sort: int, active: bool}|null
     */
    public static function byId(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }
        foreach (self::cached() as $row) {
            if ($row['id'] === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return list<array{id: int, name: string, sort: int, active: bool}>
     */
    private static function cached(): array
    {
        $iblockId = Iblocks::departmentsId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            return [];
        }

        $cache = Cache::createInstance();
        if ($cache->initCache(self::CACHE_TTL, (string) $iblockId, self::CACHE_DIR)) {
            $cached = $cache->getVars();

            return is_array($cached) ? $cached : [];
        }
        if (!$cache->startDataCache()) {
            return self::load($iblockId);
        }

        $tags = Application::getInstance()->getTaggedCache();
        $tags->startTagCache(self::CACHE_DIR);
        $tags->registerTag('iblock_id_' . $iblockId);
        $rows = self::load($iblockId);
        $tags->endTagCache();
        $cache->endDataCache($rows);

        return $rows;
    }

    /**
     * @return list<array{id: int, name: string, sort: int, active: bool}>
     */
    private static function load(int $iblockId): array
    {
        $rows = [];
        $result = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'NAME', 'SORT', 'ACTIVE']
        );
        while ($row = $result->Fetch()) {
            $rows[] = [
                'id' => (int) $row['ID'],
                'name' => trim((string) ($row['NAME'] ?? '')),
                'sort' => (int) ($row['SORT'] ?? 0),
                'active' => (string) ($row['ACTIVE'] ?? 'N') === 'Y',
            ];
        }

        return $rows;
    }
}
