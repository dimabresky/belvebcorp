<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;

/**
 * Filters, sorts and pages the published vacancy list.
 */
final class VacancyReader
{
    public const PAGE_SIZE = 8;

    public const CACHE_TAG = 'belveb_vacancies_settings';

    private const CACHE_TTL = 3600;

    private const CACHE_DIR = '/belveb/vacancies/reader/3';

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     total: int,
     *     page: int,
     *     pages: int,
     *     options: array{cities: list<string>, departments: list<array{id: int, name: string}>},
     *     counts: array{central: int, service: int},
     *     filter: array<string, mixed>
     * }
     */
    public static function page(VacancyFilter $filter): array
    {
        $index = self::index();
        $matched = self::matched($index, $filter);
        $total = count($matched['rows']);
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($filter->page, $pages);
        $slice = array_slice($matched['rows'], ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE);
        $responsibleIds = [];
        foreach ($slice as $row) {
            $responsibleId = (int) ($row['responsibleId'] ?? 0);
            if ($responsibleId > 0) {
                $responsibleIds[] = $responsibleId;
            }
        }
        $contacts = Applicant::contactMany($responsibleIds);
        $items = [];
        foreach ($slice as $row) {
            $responsibleId = (int) ($row['responsibleId'] ?? 0);
            if ($responsibleId > 0) {
                $row['contact'] = $contacts[$responsibleId] ?? null;
            }
            $items[] = VacancyCard::public($row);
        }
        $actual = new VacancyFilter(
            $filter->tab,
            $filter->q,
            $matched['city'],
            $matched['departmentId'],
            $filter->sort,
            $filter->managerial,
            $page,
        );

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'options' => $matched['options'],
            'counts' => self::counts($index),
            'filter' => [
                'tab' => $actual->tab,
                'q' => $actual->q,
                'city' => $actual->city,
                'dept' => $actual->departmentId,
                'sort' => $actual->sort,
                'manager' => $actual->managerial ? 1 : 0,
                'page' => $actual->page,
            ],
        ];
    }

    public static function locate(VacancyFilter $filter, int $id): ?int
    {
        if ($id < 1) {
            return null;
        }
        $matched = self::matched(self::index(), $filter);
        foreach ($matched['rows'] as $index => $row) {
            if ((int) ($row['id'] ?? 0) === $id) {
                return (int) floor($index / self::PAGE_SIZE) + 1;
            }
        }

        return null;
    }

    /**
     * Resolve a vacancy id to the filter (tab + page) that contains it.
     * Email links are /employers/career/#vacancy-<ID> with no tab.
     */
    public static function locateCard(VacancyFilter $filter, int $id): ?VacancyFilter
    {
        foreach (self::locateTries($filter) as $try) {
            $page = self::locate($try, $id);
            if ($page !== null) {
                return $try->withPage($page);
            }
        }

        return null;
    }

    /**
     * @return list<VacancyFilter>
     */
    private static function locateTries(VacancyFilter $filter): array
    {
        $other = $filter->tab === Iblocks::SECTION_SERVICE
            ? Iblocks::SECTION_CENTRAL
            : Iblocks::SECTION_SERVICE;

        return [
            $filter,
            new VacancyFilter(
                $other,
                $filter->q,
                $filter->city,
                $filter->departmentId,
                $filter->sort,
                $filter->managerial,
                1,
            ),
            new VacancyFilter(Iblocks::SECTION_CENTRAL, '', '', 0, VacancyFilter::SORT_NEW, false, 1),
            new VacancyFilter(Iblocks::SECTION_SERVICE, '', '', 0, VacancyFilter::SORT_NEW, false, 1),
        ];
    }

    public static function clearCache(): void
    {
        Application::getInstance()->getTaggedCache()->clearByTag(self::CACHE_TAG);
        VacancyCatalog::clearCache();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function index(): array
    {
        $iblockId = Iblocks::vacanciesId();
        if ($iblockId === null) {
            return [];
        }
        $cache = Cache::createInstance();
        if ($cache->initCache(self::CACHE_TTL, (string) $iblockId, self::CACHE_DIR)) {
            $cached = $cache->getVars();

            return is_array($cached) ? $cached : [];
        }
        if (!$cache->startDataCache()) {
            return self::prepare(VacancyCatalog::published());
        }
        $tags = Application::getInstance()->getTaggedCache();
        $tags->startTagCache(self::CACHE_DIR);
        $tags->registerTag('iblock_id_' . $iblockId);
        $tags->registerTag(self::CACHE_TAG);
        try {
            $rows = self::prepare(VacancyCatalog::published());
        } catch (\Throwable $exception) {
            $cache->abortDataCache();
            throw $exception;
        }
        $tags->endTagCache();
        $cache->endDataCache($rows);

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function prepare(array $rows): array
    {
        $prepared = [];
        foreach ($rows as $row) {
            $blocks = [];
            $search = [(string) ($row['name'] ?? '')];
            foreach (['tasks', 'requirements', 'competencies', 'offer'] as $code) {
                $html = self::sanitize((string) ($row[$code] ?? ''));
                if ($html === '') {
                    continue;
                }
                $blocks[] = [
                    'code' => $code,
                    'title' => '',
                    'html' => $html,
                ];
                $search[] = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            $iso = (string) ($row['date'] ?? '');
            $city = (string) ($row['city'] ?? '');
            $location = (string) ($row['location'] ?? '');
            $prepared[] = [
                'id' => (int) ($row['id'] ?? 0),
                'responsibleId' => (int) ($row['responsibleId'] ?? 0),
                'name' => (string) ($row['name'] ?? ''),
                'office' => (string) ($row['office'] ?? ''),
                'departmentId' => (int) ($row['departmentId'] ?? 0),
                'department' => (string) ($row['departmentName'] ?? ''),
                'city' => $city,
                'location' => $location,
                'place' => VacancyCard::place($city, $location),
                'date' => VacancyCard::formatDate($iso),
                'dateIso' => $iso,
                'managerial' => (bool) ($row['managerial'] ?? false),
                'blocks' => $blocks,
                'documents' => VacancyCard::documents($row['documents'] ?? []),
                'searchText' => implode("\n", $search),
            ];
        }

        return $prepared;
    }

    /**
     * @param list<array<string, mixed>> $index
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     options: array{cities: list<string>, departments: list<array{id: int, name: string}>},
     *     city: string,
     *     departmentId: int
     * }
     */
    private static function matched(array $index, VacancyFilter $filter): array
    {
        $tabRows = array_values(array_filter(
            $index,
            static fn (array $row): bool => $row['office'] === $filter->tab
        ));
        $options = self::options($tabRows);
        $city = $filter->city;
        if ($city !== '' && !in_array($city, $options['cities'], true)) {
            $city = '';
        }
        $departmentId = $filter->departmentId;
        $known = [];
        foreach ($options['departments'] as $department) {
            $known[$department['id']] = true;
        }
        if ($departmentId > 0 && !isset($known[$departmentId])) {
            $departmentId = 0;
        }
        $rows = $tabRows;
        if ($city !== '') {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => $row['city'] === $city
            ));
        }
        if ($departmentId > 0) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => $row['departmentId'] === $departmentId
            ));
        }
        if ($filter->managerial) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => $row['managerial'] === true
            ));
        }
        if ($filter->q !== '') {
            $needle = $filter->q;
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => mb_stripos((string) $row['searchText'], $needle) !== false
            ));
        }
        self::sort($rows, $filter->sort);

        return [
            'rows' => $rows,
            'options' => $options,
            'city' => $city,
            'departmentId' => $departmentId,
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{cities: list<string>, departments: list<array{id: int, name: string}>}
     */
    private static function options(array $rows): array
    {
        $cities = [];
        $used = [];
        foreach ($rows as $row) {
            $city = trim((string) ($row['city'] ?? ''));
            if ($city !== '') {
                $cities[$city] = $city;
            }
            $departmentId = (int) ($row['departmentId'] ?? 0);
            if ($departmentId > 0) {
                $used[$departmentId] = true;
            }
        }
        $cityList = array_values($cities);
        sort($cityList, SORT_STRING);
        $departments = [];
        foreach (Departments::all() as $department) {
            if (!isset($used[$department['id']])) {
                continue;
            }
            $departments[] = [
                'id' => $department['id'],
                'name' => $department['name'],
            ];
        }

        return ['cities' => $cityList, 'departments' => $departments];
    }

    /**
     * @param list<array<string, mixed>> $index
     * @return array{central: int, service: int}
     */
    private static function counts(array $index): array
    {
        $counts = [Iblocks::SECTION_CENTRAL => 0, Iblocks::SECTION_SERVICE => 0];
        foreach ($index as $row) {
            $office = (string) ($row['office'] ?? '');
            if (isset($counts[$office])) {
                $counts[$office]++;
            }
        }

        return $counts;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private static function sort(array &$rows, string $sort): void
    {
        if ($sort === VacancyFilter::SORT_NAME) {
            $collator = class_exists(\Collator::class) ? new \Collator('ru_RU') : null;
            usort($rows, static function (array $left, array $right) use ($collator): int {
                $a = (string) ($left['name'] ?? '');
                $b = (string) ($right['name'] ?? '');
                if ($collator instanceof \Collator) {
                    $compare = $collator->compare($a, $b);

                    return is_int($compare) ? $compare : 0;
                }

                return strcmp(mb_strtolower($a), mb_strtolower($b));
            });

            return;
        }
        $dir = $sort === VacancyFilter::SORT_OLD ? 1 : -1;
        usort($rows, static function (array $left, array $right) use ($dir): int {
            $byDate = strcmp((string) ($left['dateIso'] ?? ''), (string) ($right['dateIso'] ?? ''));
            if ($byDate !== 0) {
                return $byDate * $dir;
            }

            return ((int) ($left['id'] ?? 0) <=> (int) ($right['id'] ?? 0)) * $dir;
        });
    }

    private static function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $sanitizer = new \CBXSanitizer();
        $sanitizer->SetLevel(\CBXSanitizer::SECURE_LEVEL_MIDDLE);
        $sanitizer->ApplyDoubleEncode(false);

        return trim($sanitizer->SanitizeHtml($html));
    }
}
