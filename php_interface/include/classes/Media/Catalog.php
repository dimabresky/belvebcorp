<?php

namespace Belveb\Media;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;

/**
 * Read model of the media list: folders (iblock sections) and albums (iblock elements).
 *
 * Every entry of the iblock is read once per user-group set and cached under the iblock tag;
 * filtering, sorting and paging are done in memory. Photos (HL) are never touched here.
 *
 * shortcut: the whole iblock is held in one cache entry, move to per-page selects when it passes a few thousand albums.
 */
final class Catalog
{
    public const LATEST = 3;
    public const HOME_MAX = 20;
    private const CACHE_DIR = '/belveb/media';
    private const CACHE_TTL = 3600;
    private const RESERVED_CODE = 'album';

    /**
     * @return array{latest: list<array<string, mixed>>, items: list<array<string, mixed>>, total: int, page: int, pages: int}
     */
    public static function page(Query $query): array
    {
        $entries = array_values(array_filter(self::scope($query), static fn (array $entry): bool => self::matches($entry, $query)));
        usort($entries, [self::class, 'compare']);

        $total = count($entries);
        $pages = max(1, (int) ceil($total / Query::PAGE_SIZE));
        $page = min($query->page, $pages);
        $latest = $query->folder === '' && !$query->isFiltered() ? array_slice($entries, 0, self::LATEST) : [];

        return [
            'latest' => array_map([Card::class, 'build'], $latest),
            'items' => array_map([Card::class, 'build'], array_slice($entries, ($page - 1) * Query::PAGE_SIZE, Query::PAGE_SIZE)),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * Albums for the home block: latest N, or the period capped at HOME_MAX.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function galleries(Query $query, int $limit): array
    {
        $limit = max(1, min(12, $limit));
        $albums = array_values(array_filter(
            self::entries(),
            static fn (array $entry): bool => $entry['kind'] === 'album' && self::matches($entry, $query)
        ));
        usort($albums, [self::class, 'compare']);
        $total = count($albums);
        // shortcut: cap the home period at 20, add a pager if the block must list the rest
        $slice = $query->from !== ''
            ? array_slice($albums, 0, self::HOME_MAX)
            : array_slice($albums, 0, $limit);

        return [
            'items' => array_map([Card::class, 'build'], $slice),
            'total' => $query->from !== '' ? count($slice) : $total,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function folder(string $code): ?array
    {
        return self::find('folder', $code);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function album(string $code): ?array
    {
        return self::find('album', $code);
    }

    /**
     * The album by id for the album actions. Null for an inactive, hidden or unreadable album.
     *
     * @return array<string, mixed>|null
     */
    public static function albumById(int $id): ?array
    {
        foreach (self::entries() as $entry) {
            if ($entry['kind'] === 'album' && $entry['id'] === $id) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Every visible entry. Keys: kind, id, name, code, sort, date (Y-m-d or ''), location, typeKey,
     * typeLabel, photos, cover (b_file id), folderId, folderCode; folders also have empty.
     *
     * @return list<array<string, mixed>>
     */
    public static function entries(): array
    {
        if (!self::isAvailable()) {
            return [];
        }
        $iblockId = MediaIblock::id();

        $cache = Cache::createInstance();
        if ($cache->initCache(self::CACHE_TTL, 'entries_' . self::groupsKey(), self::CACHE_DIR)) {
            $cached = $cache->getVars();

            return is_array($cached) ? $cached : [];
        }

        $cache->startDataCache();
        $tags = Application::getInstance()->getTaggedCache();
        $tags->startTagCache(self::CACHE_DIR);
        $tags->registerTag('iblock_id_' . $iblockId);
        $entries = self::load($iblockId);
        $tags->endTagCache();
        $cache->endDataCache($entries);

        return $entries;
    }

    /**
     * False when the iblock is not configured or switched off: the list shows its error state.
     */
    public static function isAvailable(): bool
    {
        $iblockId = MediaIblock::id();
        if ($iblockId <= 0 || !Loader::includeModule('iblock')) {
            return false;
        }
        $info = \CIBlock::GetArrayByID($iblockId);

        return is_array($info) && ($info['ACTIVE'] ?? 'N') === 'Y';
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function find(string $kind, string $code): ?array
    {
        if ($code === '') {
            return null;
        }
        foreach (self::entries() as $entry) {
            if ($entry['kind'] === $kind && $entry['code'] === $code) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * The level of the list: root without filters, the folder, or everything for a search from the root.
     *
     * @return list<array<string, mixed>>
     */
    private static function scope(Query $query): array
    {
        // A folder without visible albums stays reachable by its address but is not listed.
        $entries = array_values(array_filter(self::entries(), static fn (array $e): bool => empty($e['empty'])));
        if ($query->folder !== '') {
            return array_values(array_filter($entries, static fn (array $e): bool => $e['kind'] === 'album' && $e['folderCode'] === $query->folder));
        }
        if ($query->isFiltered()) {
            return $entries;
        }

        return array_values(array_filter($entries, static fn (array $e): bool => $e['kind'] === 'folder' || $e['folderId'] === 0));
    }

    /**
     * @param array<string, mixed> $entry
     */
    private static function matches(array $entry, Query $query): bool
    {
        if ($query->search !== '' && mb_stripos($entry['name'], $query->search) === false && mb_stripos($entry['location'], $query->search) === false) {
            return false;
        }
        if ($query->type !== '' && $entry['typeKey'] !== $query->type) {
            return false;
        }
        if ($query->from !== '' && ($entry['date'] === '' || $entry['date'] < $query->from || $entry['date'] > $query->to)) {
            return false;
        }

        return true;
    }

    /**
     * Event date descending, then SORT, then NAME. Entries without a date go last.
     *
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     */
    private static function compare(array $a, array $b): int
    {
        if (($a['date'] === '') !== ($b['date'] === '')) {
            return $a['date'] === '' ? 1 : -1;
        }

        return [$b['date'], $a['sort'], mb_strtolower($a['name'])] <=> [$a['date'], $b['sort'], mb_strtolower($b['name'])];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function load(int $iblockId): array
    {
        $folders = self::folders($iblockId);
        $albums = self::albums($iblockId, $folders);

        $entries = $albums;
        foreach ($folders as $folderId => $folder) {
            $children = array_filter($albums, static fn (array $a): bool => $a['folderId'] === $folderId);
            $folder['empty'] = $children === [];
            if ($children !== []) {
                usort($children, [self::class, 'compare']);
                $first = $children[array_key_first($children)];
                $folder['date'] = $folder['date'] !== '' ? $folder['date'] : (string) max(array_column($children, 'date'));
                $folder['cover'] = $folder['cover'] > 0 ? $folder['cover'] : (int) $first['cover'];
            }
            $entries[] = $folder;
        }

        return $entries;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function folders(int $iblockId): array
    {
        $folders = [];
        $rows = \CIBlockSection::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y', 'DEPTH_LEVEL' => 1, 'CHECK_PERMISSIONS' => 'Y'],
            false,
            ['ID', 'NAME', 'CODE', 'SORT', 'PICTURE', 'UF_DATE', 'UF_LOCATION', 'UF_EVENT_TYPE']
        );
        while ($row = $rows->Fetch()) {
            $code = (string) $row['CODE'];
            if ($code === '' || $code === self::RESERVED_CODE) {
                continue;
            }
            $type = EventTypes::forSection((int) ($row['UF_EVENT_TYPE'] ?? 0));
            $folders[(int) $row['ID']] = [
                'kind' => 'folder',
                'id' => (int) $row['ID'],
                'name' => (string) $row['NAME'],
                'code' => $code,
                'sort' => (int) $row['SORT'],
                'date' => self::day((string) ($row['UF_DATE'] ?? '')),
                'location' => (string) ($row['UF_LOCATION'] ?? ''),
                'typeKey' => $type['key'] ?? '',
                'typeLabel' => $type['label'] ?? '',
                'photos' => 0,
                'cover' => (int) $row['PICTURE'],
                'folderId' => 0,
                'folderCode' => '',
                'empty' => true,
            ];
        }

        return $folders;
    }

    /**
     * @param array<int, array<string, mixed>> $folders
     * @return list<array<string, mixed>>
     */
    private static function albums(int $iblockId, array $folders): array
    {
        $albums = [];
        $seen = [];
        $rows = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', 'CHECK_PERMISSIONS' => 'Y'],
            false,
            false,
            [
                'ID', 'NAME', 'CODE', 'SORT', 'IBLOCK_SECTION_ID', 'PREVIEW_PICTURE',
                'PROPERTY_DATE', 'PROPERTY_LOCATION', 'PROPERTY_EVENT_TYPE', 'PROPERTY_FILES_COUNT_PHOTO',
            ]
        );
        while ($row = $rows->Fetch()) {
            $id = (int) $row['ID'];
            $code = (string) $row['CODE'];
            $folderId = (int) $row['IBLOCK_SECTION_ID'];
            if ($code === '' || isset($seen[$id]) || ($folderId > 0 && !isset($folders[$folderId]))) {
                continue;
            }
            $seen[$id] = true;
            $type = EventTypes::forProperty((int) ($row['PROPERTY_EVENT_TYPE_ENUM_ID'] ?? 0));
            $albums[] = [
                'kind' => 'album',
                'id' => $id,
                'name' => (string) $row['NAME'],
                'code' => $code,
                'sort' => (int) $row['SORT'],
                'date' => self::day((string) ($row['PROPERTY_DATE_VALUE'] ?? '')),
                'location' => (string) ($row['PROPERTY_LOCATION_VALUE'] ?? ''),
                'typeKey' => $type['key'] ?? '',
                'typeLabel' => $type['label'] ?? '',
                'photos' => (int) ($row['PROPERTY_FILES_COUNT_PHOTO_VALUE'] ?? 0),
                'cover' => (int) $row['PREVIEW_PICTURE'],
                'folderId' => $folderId,
                'folderCode' => $folderId > 0 ? (string) $folders[$folderId]['code'] : '',
            ];
        }

        return $albums;
    }

    /**
     * Site-format date to Y-m-d; empty when it cannot be read.
     */
    private static function day(string $value): string
    {
        $stamp = $value === '' ? false : MakeTimeStamp($value);

        return $stamp === false || $stamp === null ? '' : date('Y-m-d', $stamp);
    }

    private static function groupsKey(): string
    {
        global $USER;
        $groups = is_object($USER) ? array_map('intval', $USER->GetUserGroupArray()) : [2];
        sort($groups);

        return implode('_', $groups);
    }
}
