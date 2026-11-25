<?php

namespace Belveb\Awards;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;

/**
 * The only reader of BELVEB_AWARDS_IBLOCK_ID.
 */
final class Categories
{
    public const IBLOCK_CODE = 'belveb_award_categories';

    private const CACHE_TTL = 3600;

    private const CACHE_DIR = '/belveb/awards/categories';

    private static bool $resolved = false;

    private static ?int $iblockId = null;

    public static function iblockId(): ?int
    {
        if (self::$resolved) {
            return self::$iblockId;
        }
        self::$resolved = true;
        if (!defined('BELVEB_AWARDS_IBLOCK_ID')) {
            return null;
        }
        $id = (int) BELVEB_AWARDS_IBLOCK_ID;
        self::$iblockId = $id > 0 ? $id : null;

        return self::$iblockId;
    }

    /**
     * @return list<array<string, mixed>>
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
     * @return array<string, mixed>|null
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
     * @return array<string, mixed>|null
     */
    public static function byCode(string $code): ?array
    {
        if ($code === '') {
            return null;
        }
        foreach (self::all(true) as $row) {
            if ($row['code'] === $code) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $category
     */
    public static function badge(array $category, ?string $override): string
    {
        $override = trim((string) $override);
        if ($override !== '') {
            return $override;
        }

        return trim((string) ($category['labelTitle'] ?? ''));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function cached(): array
    {
        $iblockId = self::iblockId();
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
     * @return list<array<string, mixed>>
     */
    private static function load(int $iblockId): array
    {
        $rows = [];
        $result = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            [
                'ID',
                'CODE',
                'NAME',
                'SORT',
                'ACTIVE',
                'PREVIEW_TEXT',
                'DETAIL_TEXT',
                'DETAIL_TEXT_TYPE',
                'PROPERTY_LABEL_TITLE',
                'PROPERTY_LABEL_IMG',
                'PROPERTY_BANNER_IMG',
                'PROPERTY_CARD_IMG',
                'PROPERTY_BANNER_TITLE',
                'PROPERTY_BANNER_TIZER',
            ]
        );
        while ($row = $result->Fetch()) {
            $name = trim((string) ($row['NAME'] ?? ''));
            $bannerTitle = trim((string) ($row['PROPERTY_BANNER_TITLE_VALUE'] ?? ''));
            $rows[] = [
                'id' => (int) $row['ID'],
                'code' => (string) ($row['CODE'] ?? ''),
                'name' => $name,
                'sort' => (int) ($row['SORT'] ?? 0),
                'active' => (string) ($row['ACTIVE'] ?? 'N') === 'Y',
                'labelTitle' => trim((string) ($row['PROPERTY_LABEL_TITLE_VALUE'] ?? '')),
                'labelImg' => self::fileSrc($row['PROPERTY_LABEL_IMG_VALUE'] ?? null),
                'bannerTitle' => $bannerTitle !== '' ? $bannerTitle : $name,
                'bannerTizer' => trim((string) ($row['PROPERTY_BANNER_TIZER_VALUE'] ?? '')),
                'bannerImg' => self::fileSrc($row['PROPERTY_BANNER_IMG_VALUE'] ?? null),
                'cardImg' => self::fileSrc($row['PROPERTY_CARD_IMG_VALUE'] ?? null),
                'bannerText' => trim((string) ($row['DETAIL_TEXT'] ?? '')),
                'bannerTextType' => strtolower((string) ($row['DETAIL_TEXT_TYPE'] ?? 'text')),
                'criteria' => trim((string) ($row['PREVIEW_TEXT'] ?? '')),
            ];
        }

        return $rows;
    }

    private static function fileSrc(mixed $value): string
    {
        if (is_array($value)) {
            $value = $value['VALUE'] ?? $value['ID'] ?? 0;
        }
        $id = (int) $value;
        if ($id < 1) {
            return '';
        }
        $path = \CFile::GetPath($id);

        return is_string($path) ? $path : '';
    }
}
