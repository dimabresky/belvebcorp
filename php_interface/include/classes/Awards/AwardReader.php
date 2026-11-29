<?php

namespace Belveb\Awards;

use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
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
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int, year: int, department: string, years: list<int>, departments: list<string>}
     */
    public static function publicPage(
        int $typeId,
        int $page,
        int $size = self::PAGE_SIZE,
        int $year = 0,
        string $department = ''
    ): array {
        $size = max(1, $size);
        $page = max(1, $page);
        $year = max(0, $year);
        $department = self::department($department);
        $cache = Cache::createInstance();
        $key = $typeId . '|' . $page . '|' . $size . '|' . $year . '|' . rawurlencode($department);
        $ttl = self::ttl();
        if ($cache->initCache($ttl, $key, self::CACHE_DIR)) {
            $cached = $cache->getVars();

            return self::pageShape($cached, true);
        }
        if (!$cache->startDataCache()) {
            return self::pageShape(self::loadPublicPage($typeId, $page, $size, $year, $department), false);
        }

        $tags = Application::getInstance()->getTaggedCache();
        $tags->startTagCache(self::CACHE_DIR);
        $tags->registerTag(self::CACHE_TAG);
        $iblockId = Categories::iblockId();
        if ($iblockId !== null) {
            $tags->registerTag('iblock_id_' . $iblockId);
        }
        $loaded = self::loadPublicPage($typeId, $page, $size, $year, $department);
        $payload = self::pageShape($loaded, false);
        $tags->endTagCache();
        $cache->endDataCache($loaded);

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
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int, year: int, department: string, years: list<int>, departments: list<string>}
     */
    private static function loadPublicPage(int $typeId, int $page, int $size, int $year, string $department): array
    {
        $options = self::publicOptions($typeId);
        if ($year > 0 && !in_array($year, $options['years'], true)) {
            $year = 0;
        }
        if ($department !== '' && !in_array($department, $options['departments'], true)) {
            $department = '';
        }
        $filter = Visibility::publicFilter($typeId);
        if ($year > 0) {
            $filter->where('AWARD_YEAR', $year);
        }
        if ($department !== '') {
            $filter->where('SNAP_DEPARTMENT', $department);
        }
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
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'year' => $year,
            'department' => $department,
            'years' => $options['years'],
            'departments' => $options['departments'],
        ];
    }

    /**
     * @return array{years: list<int>, departments: list<string>}
     */
    private static function publicOptions(int $typeId): array
    {
        $rows = AwardTable::query()
            ->where(Visibility::publicFilter($typeId))
            ->setSelect(['AWARD_YEAR', 'SNAP_DEPARTMENT'])
            ->setGroup(['AWARD_YEAR', 'SNAP_DEPARTMENT'])
            ->fetchAll();
        $years = [];
        $departments = [];
        foreach ($rows as $row) {
            $year = (int) ($row['AWARD_YEAR'] ?? 0);
            if ($year > 0) {
                $years[$year] = $year;
            }
            $department = self::department((string) ($row['SNAP_DEPARTMENT'] ?? ''));
            if ($department !== '') {
                $departments[$department] = $department;
            }
        }
        rsort($years);
        natcasesort($departments);

        return [
            'years' => array_values($years),
            'departments' => array_values($departments),
        ];
    }

    private static function department(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        return mb_substr($value, 0, 255);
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
        $visibility = ColleagueVisibility::viewer();
        $views = [];
        foreach (Avatar::viewMany($users, self::PHOTO_SIZE, $visibility) as $view) {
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
    private static function pageShape(mixed $cached, bool $fromCache): array
    {
        $empty = [
            'items' => [],
            'total' => 0,
            'page' => 1,
            'pages' => 1,
            'year' => 0,
            'department' => '',
            'years' => [],
            'departments' => [],
        ];
        if (!is_array($cached)) {
            return $empty;
        }
        $years = [];
        foreach (is_array($cached['years'] ?? null) ? $cached['years'] : [] as $year) {
            $year = (int) $year;
            if ($year > 0) {
                $years[] = $year;
            }
        }
        $departments = [];
        foreach (is_array($cached['departments'] ?? null) ? $cached['departments'] : [] as $department) {
            $department = self::department((string) $department);
            if ($department !== '') {
                $departments[] = $department;
            }
        }

        $items = [];
        if ($fromCache && is_array($cached['rows'] ?? null)) {
            $items = self::publicCards($cached['rows']);
        } elseif (!$fromCache && is_array($cached['items'] ?? null)) {
            $items = $cached['items'];
        } elseif (is_array($cached['rows'] ?? null)) {
            $items = self::publicCards($cached['rows']);
        }

        return [
            'items' => $items,
            'total' => (int) ($cached['total'] ?? 0),
            'page' => max(1, (int) ($cached['page'] ?? 1)),
            'pages' => max(1, (int) ($cached['pages'] ?? 1)),
            'year' => max(0, (int) ($cached['year'] ?? 0)),
            'department' => self::department((string) ($cached['department'] ?? '')),
            'years' => $years,
            'departments' => $departments,
        ];
    }

    private static function ttl(): int
    {
        $untilMidnight = strtotime('tomorrow') - time();

        return min(3600, max(1, $untilMidnight));
    }
}
