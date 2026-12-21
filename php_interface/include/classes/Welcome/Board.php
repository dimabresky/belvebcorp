<?php

namespace Belveb\Welcome;

use Belveb\Absence\Person as AbsencePerson;
use Belveb\Awards\Employee;
use Belveb\Departments\Catalog;
use Belveb\People\Employees;
use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Belveb\User\MobPhonesDisplay;
use Belveb\User\WorkPhones;
use Belveb\User\WorkPhonesDisplay;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

/**
 * Newcomers whose start date is still inside the seven-day window.
 */
final class Board
{
    private const CACHE_TTL = 3600;

    private const CACHE_DIR = '/belveb/welcome/board/2';

    private const PAGE = 12;

    public static function forget(): void
    {
        Cache::createInstance()->cleanDir(self::CACHE_DIR);
    }

    public static function onUserChanged(mixed ...$payload): void
    {
        self::forget();
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     */
    public static function forClient(int $viewerId, array $filter): array
    {
        $query = self::query($viewerId, $filter);
        if (!Access::canView($viewerId)) {
            return self::payload($query, [], ['all' => 0, 'ungreeted' => 0, 'greeted' => 0]);
        }

        $people = self::presentPeople(self::cached($query), $query);
        $people = array_values(array_filter(
            $people,
            static fn (array $person): bool => (int) ($person['id'] ?? 0) !== $query['viewerId']
        ));

        return self::page($people, $query);
    }

    /**
     * @param array<string, mixed> $filter
     * @return array{
     *     viewerId: int,
     *     period: string,
     *     from: string,
     *     to: string,
     *     departmentId: int,
     *     city: string,
     *     tab: string,
     *     offset: int,
     *     limit: int
     * }
     */
    private static function query(int $viewerId, array $filter): array
    {
        $period = (string) ($filter['period'] ?? 'week');
        if ($period !== 'today') {
            $period = 'week';
        }
        $tab = (string) ($filter['tab'] ?? 'all');
        if ($tab !== 'greeted' && $tab !== 'ungreeted') {
            $tab = 'all';
        }
        $window = Period::window(Period::today(), $period);
        $limit = (int) ($filter['limit'] ?? self::PAGE);
        if ($limit < 1 || $limit > self::PAGE) {
            $limit = self::PAGE;
        }
        $offset = (int) ($filter['offset'] ?? 0);
        if ($offset < 0) {
            $offset = 0;
        }

        return [
            'viewerId' => $viewerId,
            'period' => $period,
            'from' => $window['from']->format('Y-m-d'),
            'to' => $window['to']->format('Y-m-d'),
            'departmentId' => max(0, (int) ($filter['departmentId'] ?? 0)),
            'city' => trim((string) ($filter['city'] ?? '')),
            'tab' => $tab,
            'offset' => $offset,
            'limit' => $limit,
        ];
    }

    /**
     * @param array{from: string, to: string, departmentId: int, city: string} $query
     * @return list<array<string, mixed>>
     */
    private static function cached(array $query): array
    {
        $key = md5($query['from'] . '|' . $query['to'] . '|' . $query['departmentId'] . '|' . mb_strtolower($query['city']));
        $cache = Cache::createInstance();
        if ($cache->initCache(self::CACHE_TTL, $key, self::CACHE_DIR)) {
            $cached = $cache->getVars();
            if (is_array($cached)) {
                return $cached;
            }
        }

        $items = self::collectBundles($query);
        if ($cache->startDataCache()) {
            $cache->endDataCache($items);
        }

        return $items;
    }

    /**
     * @param list<array{user: array<string, mixed>, department: array<string, mixed>|null, manager: array<string, mixed>|null}> $bundles
     * @param array{viewerId: int} $query
     * @return list<array<string, mixed>>
     */
    private static function presentPeople(array $bundles, array $query): array
    {
        if ($bundles === []) {
            return [];
        }
        $today = Period::today();
        $users = [];
        foreach ($bundles as $bundle) {
            if (!is_array($bundle['user'] ?? null)) {
                continue;
            }
            $users[] = $bundle['user'];
        }
        $visibility = ColleagueVisibility::viewer((int) $query['viewerId']);
        $visibility->preload(array_map(static fn (array $user): int => (int) ($user['ID'] ?? 0), $users));
        $workPhoneIds = [];
        foreach ($users as $user) {
            $id = (int) ($user['ID'] ?? 0);
            if ($id > 0 && $visibility->canSeeWorkPhone($id)) {
                $workPhoneIds[] = $id;
            }
        }
        $workPhonesByUser = WorkPhones::valuesForUsers($workPhoneIds);
        $people = [];
        foreach ($bundles as $bundle) {
            if (!is_array($bundle['user'] ?? null)) {
                continue;
            }
            $user = $bundle['user'];
            $userId = (int) ($user['ID'] ?? 0);
            $people[] = Person::card(
                $user,
                is_array($bundle['department'] ?? null) ? $bundle['department'] : null,
                is_array($bundle['manager'] ?? null) ? $bundle['manager'] : null,
                $today,
                (int) $query['viewerId'],
                $workPhonesByUser[$userId] ?? null,
            );
        }

        return $people;
    }

    /**
     * @param array{from: string, to: string, departmentId: int, city: string, viewerId: int} $query
     * @return list<array<string, mixed>>
     */
    private static function collectBundles(array $query): array
    {
        $entity = UserTable::getEntity();
        if (!$entity->hasField('UF_START_DATE')) {
            return [];
        }

        $from = new Date($query['from'], 'Y-m-d');
        $to = new Date($query['to'], 'Y-m-d');
        $rows = [];
        $list = UserTable::getList([
            'filter' => array_merge(Employees::baseFilter(), [
                '>=UF_START_DATE' => self::bound($from, false),
                '<=UF_START_DATE' => self::bound($to, true),
            ]),
            'select' => self::select(),
            'order' => [
                'UF_START_DATE' => 'DESC',
                'LAST_NAME' => 'ASC',
                'NAME' => 'ASC',
                'SECOND_NAME' => 'ASC',
                'ID' => 'ASC',
            ],
            'data_doubling' => false,
        ]);
        while ($row = $list->fetch()) {
            if (!is_array($row) || AbsencePerson::left($row)) {
                continue;
            }
            $rows[(int) $row['ID']] = $row;
        }

        return self::cards($rows, $query);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array{departmentId: int, city: string} $query
     * @return list<array<string, mixed>>
     */
    private static function cards(array $rows, array $query): array
    {
        $catalog = self::catalog();
        $managers = self::managers($rows, $catalog, $query['departmentId']);
        $bundles = [];
        foreach ($rows as $row) {
            $departmentId = Person::departmentId($row['UF_DEPARTMENT'] ?? null, $catalog, $query['departmentId']);
            if ($query['departmentId'] > 0 && $departmentId !== $query['departmentId']) {
                continue;
            }
            $department = $catalog[$departmentId] ?? null;
            $tag = $department === null ? '' : (string) ($department['tag'] ?? '');
            if ($query['city'] !== '' && $tag !== $query['city']) {
                continue;
            }
            $bossId = (int) ($row['UF_BOSS_ID'] ?? 0);
            $headId = $department === null ? 0 : (int) ($department['headIds'][0] ?? 0);
            $manager = null;
            if ($bossId > 0 && isset($managers[$bossId])) {
                $manager = $managers[$bossId];
            } elseif ($headId > 0 && isset($managers[$headId])) {
                $manager = $managers[$headId];
            }
            $bundles[] = [
                'user' => $row,
                'department' => self::departmentCard($department),
                'manager' => $manager,
            ];
        }

        return $bundles;
    }

    /**
     * @param array<string, mixed>|null $department
     * @return array{id: int, name: string, tag: string}|null
     */
    private static function departmentCard(?array $department): ?array
    {
        if ($department === null) {
            return null;
        }

        return [
            'id' => (int) $department['id'],
            'name' => (string) $department['name'],
            'tag' => (string) $department['tag'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $people
     * @param array{
     *     viewerId: int,
     *     period: string,
     *     departmentId: int,
     *     city: string,
     *     tab: string,
     *     offset: int,
     *     limit: int
     * } $query
     * @return array<string, mixed>
     */
    private static function page(array $people, array $query): array
    {
        $greeted = WelcomeService::idsGreetedBy(
            $query['viewerId'],
            self::column($people, 'id'),
            self::column($people, 'startDate')
        );
        $counts = ['all' => count($people), 'ungreeted' => 0, 'greeted' => 0];
        $matched = [];
        foreach ($people as $person) {
            $isGreeted = isset($greeted[$person['id'] . '|' . $person['startDate']]);
            if ($isGreeted) {
                $counts['greeted']++;
            } else {
                $counts['ungreeted']++;
            }
            if ($query['tab'] === 'greeted' && !$isGreeted) {
                continue;
            }
            if ($query['tab'] === 'ungreeted' && $isGreeted) {
                continue;
            }
            $person['greeted'] = $isGreeted;
            $person['canGreet'] = $query['viewerId'] !== (int) $person['id'] && !$isGreeted;
            $matched[] = $person;
        }

        return self::payload($query, $matched, $counts);
    }

    /**
     * @param list<array<string, mixed>> $matched
     * @param array{all: int, ungreeted: int, greeted: int} $counts
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    private static function payload(array $query, array $matched, array $counts): array
    {
        $options = Access::canView($query['viewerId']) ? self::options() : ['departments' => [], 'cities' => []];

        return [
            'period' => $query['period'],
            'departmentId' => $query['departmentId'],
            'city' => $query['city'],
            'tab' => $query['tab'],
            // The open tab. counts.all stays the period header.
            'total' => $counts[$query['tab']],
            'counts' => $counts,
            'items' => array_slice($matched, $query['offset'], $query['limit']),
            'offset' => $query['offset'],
            'limit' => $query['limit'],
            'departments' => $options['departments'],
            'cities' => $options['cities'],
        ];
    }

    /**
     * @return array{departments: list<array{id: int, name: string}>, cities: list<string>}
     */
    private static function options(): array
    {
        $departments = [];
        $cities = [];
        foreach (self::catalog() as $element) {
            $departments[] = ['id' => (int) $element['id'], 'name' => (string) $element['name']];
            $tag = trim((string) $element['tag']);
            if ($tag !== '') {
                $cities[$tag] = $tag;
            }
        }
        usort($departments, static fn (array $left, array $right): int => strnatcasecmp($left['name'], $right['name']));
        $cityList = array_values($cities);
        sort($cityList, SORT_STRING);

        return ['departments' => $departments, 'cities' => $cityList];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function catalog(): array
    {
        $catalog = [];
        foreach (Catalog::visible() as $element) {
            $id = (int) ($element['id'] ?? 0);
            if ($id > 0) {
                $catalog[$id] = $element;
            }
        }

        return $catalog;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<int, array<string, mixed>> $catalog
     * @return array<int, array{id: int, name: string, href: string}>
     */
    private static function managers(array $rows, array $catalog, int $preferred): array
    {
        $ids = [];
        foreach ($rows as $row) {
            $bossId = (int) ($row['UF_BOSS_ID'] ?? 0);
            if ($bossId > 0) {
                $ids[] = $bossId;
            }
            $departmentId = Person::departmentId($row['UF_DEPARTMENT'] ?? null, $catalog, $preferred);
            $headId = (int) ($catalog[$departmentId]['headIds'][0] ?? 0);
            if ($headId > 0) {
                $ids[] = $headId;
            }
        }
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $managers = [];
        $list = UserTable::getList([
            'filter' => array_merge(Employees::baseFilter(), ['@ID' => $ids]),
            'select' => Avatar::select(),
            'data_doubling' => false,
        ]);
        while ($row = $list->fetch()) {
            if (!is_array($row)) {
                continue;
            }
            $manager = Person::manager($row);
            if ($manager !== null) {
                $managers[$manager['id']] = $manager;
            }
        }

        return $managers;
    }

    /**
     * @return list<string>
     */
    private static function select(): array
    {
        $select = array_merge(Avatar::select(), [
            'WORK_POSITION',
            'WORK_PHONE',
            'PERSONAL_MOBILE',
            'PERSONAL_PHONE',
            'EMAIL',
        ]);
        $entity = UserTable::getEntity();
        foreach (['UF_START_DATE', 'UF_DUTIES', 'UF_ADDRESS', 'UF_INNER_PHONE', 'UF_DEPARTMENT', 'UF_BOSS_ID'] as $name) {
            if ($entity->hasField($name)) {
                $select[] = $name;
            }
        }
        $dismiss = Employee::dismissField();
        if ($dismiss !== null && $entity->hasField($dismiss) && !in_array($dismiss, $select, true)) {
            $select[] = $dismiss;
        }

        return WorkPhonesDisplay::appendSelect(MobPhonesDisplay::appendSelect(array_values(array_unique($select))));
    }

    private static function bound(Date $day, bool $end): Date|DateTime
    {
        $field = UserTable::getEntity()->getField('UF_START_DATE');
        if (!$field instanceof DatetimeField) {
            return $day;
        }
        $time = $end ? ' 23:59:59' : ' 00:00:00';

        return new DateTime($day->format('Y-m-d') . $time, 'Y-m-d H:i:s');
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<int|string>
     */
    private static function column(array $rows, string $key): array
    {
        $values = [];
        foreach ($rows as $row) {
            $values[] = $row[$key];
        }

        return $values;
    }
}
