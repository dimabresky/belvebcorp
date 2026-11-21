<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;

/**
 * The only reader of the vacancies iblock ids.
 */
final class Iblocks
{
    public const TYPE_ID = 'belveb_career';

    public const VACANCIES_CODE = 'belveb_vacancies';

    public const DEPARTMENTS_CODE = 'belveb_vacancy_departments';

    public const SECTION_CENTRAL = 'central';

    public const SECTION_SERVICE = 'service';

    /** @var list<string> */
    public const SECTIONS = [self::SECTION_CENTRAL, self::SECTION_SERVICE];

    private const CACHE_TTL = 3600;

    private const CACHE_DIR = '/belveb/vacancies/sections';

    private static bool $vacanciesResolved = false;

    private static ?int $vacanciesId = null;

    private static bool $departmentsResolved = false;

    private static ?int $departmentsId = null;

    public static function vacanciesId(): ?int
    {
        if (self::$vacanciesResolved) {
            return self::$vacanciesId;
        }
        self::$vacanciesResolved = true;
        self::$vacanciesId = self::idFromConstant('BELVEB_VACANCIES_IBLOCK_ID');

        return self::$vacanciesId;
    }

    public static function departmentsId(): ?int
    {
        if (self::$departmentsResolved) {
            return self::$departmentsId;
        }
        self::$departmentsResolved = true;
        self::$departmentsId = self::idFromConstant('BELVEB_VACANCY_DEPARTMENTS_IBLOCK_ID');

        return self::$departmentsId;
    }

    public static function isOurs(int $iblockId): bool
    {
        if ($iblockId < 1) {
            return false;
        }

        return $iblockId === self::vacanciesId() || $iblockId === self::departmentsId();
    }

    /**
     * @return list<array{id: int, code: string, name: string, sort: int}>
     */
    public static function sections(): array
    {
        $iblockId = self::vacanciesId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            return [];
        }

        $cache = Cache::createInstance();
        if ($cache->initCache(self::CACHE_TTL, (string) $iblockId, self::CACHE_DIR)) {
            $cached = $cache->getVars();

            return is_array($cached) ? $cached : [];
        }
        if (!$cache->startDataCache()) {
            return self::loadSections($iblockId);
        }

        $tags = Application::getInstance()->getTaggedCache();
        $tags->startTagCache(self::CACHE_DIR);
        $tags->registerTag('iblock_id_' . $iblockId);
        $rows = self::loadSections($iblockId);
        $tags->endTagCache();
        $cache->endDataCache($rows);

        return $rows;
    }

    public static function sectionId(string $code): ?int
    {
        if ($code === '') {
            return null;
        }
        foreach (self::sections() as $section) {
            if ($section['code'] === $code) {
                return $section['id'];
            }
        }

        return null;
    }

    private static function idFromConstant(string $name): ?int
    {
        if (!defined($name)) {
            return null;
        }
        $id = (int) constant($name);

        return $id > 0 ? $id : null;
    }

    /**
     * @return list<array{id: int, code: string, name: string, sort: int}>
     */
    private static function loadSections(int $iblockId): array
    {
        $rows = [];
        $result = \CIBlockSection::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            ['ID', 'CODE', 'NAME', 'SORT']
        );
        while ($row = $result->Fetch()) {
            $rows[] = [
                'id' => (int) $row['ID'],
                'code' => (string) ($row['CODE'] ?? ''),
                'name' => (string) ($row['NAME'] ?? ''),
                'sort' => (int) ($row['SORT'] ?? 0),
            ];
        }

        return $rows;
    }
}
