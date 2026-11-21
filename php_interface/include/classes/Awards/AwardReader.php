<?php

namespace Belveb\Awards;

use Belveb\User\Avatar;
use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\UserTable;

final class AwardReader
{
    public const PAGE_SIZE = 12;

    public const OWN_LIMIT = 100;

    public const CACHE_TAG = 'belveb_awards';

    public const PHOTO_SIZE = 240;

    private const CACHE_DIR = '/belveb/awards/public';

    /**
     * @return list<array<string, mixed>>
     */
    public static function tabs(): array
    {
        return Categories::all(true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function resolveTab(?string $code): ?array
    {
        $tabs = self::tabs();
        if ($tabs === []) {
            return null;
        }
        $code = trim((string) $code);
        if ($code !== '') {
            foreach ($tabs as $tab) {
                if ((string) ($tab['code'] ?? '') === $code) {
                    return $tab;
                }
            }
        }

        return $tabs[0];
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int}
     */
    public static function publicPage(int $typeId, int $page, int $size = self::PAGE_SIZE): array
    {
        $size = max(1, $size);
        $page = max(1, $page);
        $cache = Cache::createInstance();
        $key = $typeId . '|' . $page . '|' . $size;
        $ttl = self::ttl();
        if ($cache->initCache($ttl, $key, self::CACHE_DIR)) {
            $cached = $cache->getVars();

            return self::pageShape($cached);
        }
        if (!$cache->startDataCache()) {
            return self::loadPublicPage($typeId, $page, $size);
        }

        $tags = Application::getInstance()->getTaggedCache();
        $tags->startTagCache(self::CACHE_DIR);
        $tags->registerTag(self::CACHE_TAG);
        $iblockId = Categories::iblockId();
        if ($iblockId !== null) {
            $tags->registerTag('iblock_id_' . $iblockId);
        }
        $payload = self::loadPublicPage($typeId, $page, $size);
        $tags->endTagCache();
        $cache->endDataCache($payload);

        return $payload;
    }

    /**
     * @return list<int>
     */
    public static function ownYears(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }
        $rows = AwardTable::query()
            ->where(Visibility::ownFilter($userId))
            ->setSelect(['AWARD_YEAR'])
            ->setGroup(['AWARD_YEAR'])
            ->setOrder(['AWARD_YEAR' => 'DESC'])
            ->fetchAll();
        $years = [];
        foreach ($rows as $row) {
            $year = (int) ($row['AWARD_YEAR'] ?? 0);
            if ($year > 0) {
                $years[] = $year;
            }
        }

        return $years;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function ownList(int $userId, ?int $year): array
    {
        if ($userId < 1) {
            return [];
        }
        $rows = AwardTable::query()
            ->where(Visibility::ownFilter($userId, $year))
            ->setSelect(['ID', 'TYPE_ID', 'AWARDED_AT', 'AWARD_YEAR', 'BADGE_TEXT', 'REASON', 'SCAN_ID'])
            ->setOrder(AwardTable::ORDER)
            ->setLimit(self::OWN_LIMIT)
            ->fetchAll();

        return self::ownCards($rows);
    }

    public static function ownScan(int $userId, int $awardId): ?int
    {
        if ($userId < 1 || $awardId < 1) {
            return null;
        }
        $row = AwardTable::query()
            ->where(Visibility::ownFilter($userId))
            ->where('ID', $awardId)
            ->where('SCAN_ID', '>', 0)
            ->setSelect(['SCAN_ID'])
            ->setLimit(1)
            ->fetch();

        return self::scanId($row);
    }

    public static function anyScan(int $awardId): ?int
    {
        if ($awardId < 1) {
            return null;
        }
        $row = AwardTable::query()
            ->where('ID', $awardId)
            ->where('SCAN_ID', '>', 0)
            ->setSelect(['SCAN_ID'])
            ->setLimit(1)
            ->fetch();

        return self::scanId($row);
    }

    public static function clearCache(): void
    {
        Application::getInstance()->getTaggedCache()->clearByTag(self::CACHE_TAG);
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int}
     */
    private static function loadPublicPage(int $typeId, int $page, int $size): array
    {
        $filter = Visibility::publicFilter($typeId);
        $counter = AwardTable::query()
            ->where($filter)
            ->setSelect(['ID'])
            ->countTotal(true)
            ->setLimit(1);
        $total = (int) $counter->exec()->getCount();
        $pages = max(1, (int) ceil($total / $size));
        $page = min($page, $pages);
        $rows = [];
        if ($total > 0) {
            $rows = AwardTable::query()
                ->where($filter)
                ->setSelect([
                    'ID',
                    'TYPE_ID',
                    'USER_ID',
                    'BADGE_TEXT',
                    'SNAP_FULL_NAME',
                    'SNAP_POSITION',
                    'SNAP_DEPARTMENT',
                    'PHOTO_ID',
                ])
                ->setOrder(AwardTable::ORDER)
                ->setOffset(($page - 1) * $size)
                ->setLimit($size)
                ->fetchAll();
        }

        return [
            'items' => self::publicCards($rows),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function publicCards(array $rows): array
    {
        $avatars = self::avatars($rows);
        $items = [];
        foreach ($rows as $row) {
            $category = Categories::byId((int) ($row['TYPE_ID'] ?? 0));
            if ($category === null) {
                continue;
            }
            $userId = (int) ($row['USER_ID'] ?? 0);
            $avatar = $avatars[$userId] ?? Avatar::unnamed(
                $userId,
                (string) ($row['SNAP_FULL_NAME'] ?? ''),
                self::PHOTO_SIZE
            );
            $items[] = AwardCard::public($row, $category, $avatar);
        }

        return $items;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function ownCards(array $rows): array
    {
        $items = [];
        foreach ($rows as $row) {
            $category = Categories::byId((int) ($row['TYPE_ID'] ?? 0));
            if ($category === null) {
                continue;
            }
            $items[] = AwardCard::own($row, $category);
        }

        return $items;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private static function avatars(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            $id = (int) ($row['USER_ID'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if ($ids === []) {
            return [];
        }
        $users = [];
        $result = UserTable::getList([
            'filter' => ['@ID' => array_values($ids)],
            'select' => Avatar::select(),
        ]);
        while ($user = $result->fetch()) {
            $users[] = $user;
        }
        $views = [];
        foreach (Avatar::viewMany($users, self::PHOTO_SIZE) as $view) {
            $views[(int) $view['id']] = $view;
        }

        return $views;
    }

    /**
     * @param array<string, mixed>|false|null $row
     */
    private static function scanId(mixed $row): ?int
    {
        if (!is_array($row)) {
            return null;
        }
        $id = (int) ($row['SCAN_ID'] ?? 0);

        return $id > 0 ? $id : null;
    }

    /**
     * @param mixed $cached
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int}
     */
    private static function pageShape(mixed $cached): array
    {
        if (!is_array($cached)) {
            return ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
        }

        return [
            'items' => is_array($cached['items'] ?? null) ? $cached['items'] : [],
            'total' => (int) ($cached['total'] ?? 0),
            'page' => max(1, (int) ($cached['page'] ?? 1)),
            'pages' => max(1, (int) ($cached['pages'] ?? 1)),
        ];
    }

    private static function ttl(): int
    {
        $untilMidnight = strtotime('tomorrow') - time();

        return min(3600, max(1, $untilMidnight));
    }
}
