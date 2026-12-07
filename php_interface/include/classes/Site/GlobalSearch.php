<?php

namespace Belveb\Site;

use Belveb\People\DirectorySearch;
use Belveb\People\Employees;
use Belveb\User\ProfilePage;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

/**
 * Suggests pages via the Bitrix search module (b_search_index, CSearch).
 */
final class GlobalSearch
{
    public const MIN_QUERY_LENGTH_DEFAULT = 2;

    public const DEBOUNCE_MS_DEFAULT = 300;

    public const RESULT_LIMIT_DEFAULT = 8;

    /** Keep in sync with {@see Employees::DIRECTORY_SUGGEST_LIMIT}. */
    public const EMPLOYEE_SUGGEST_LIMIT = 6;

    /** How many CSearch rows to read before re-ranking (iblock hits otherwise crowd out main). */
    private const SEARCH_BUFFER_SIZE = 32;

    private const QUERY_MAX_LENGTH = 100;

    private const PRIORITY_MAIN_TITLE_MATCH = 1_000_000;

    private const PRIORITY_MAIN = 500_000;

    /** @var array<int, string|null> */
    private static array $iblockNames = [];

    public static function minQueryLength(): int
    {
        if (defined('BELVEB_GLOBAL_SEARCH_MIN_LENGTH') && BELVEB_GLOBAL_SEARCH_MIN_LENGTH !== '') {
            $value = (int) BELVEB_GLOBAL_SEARCH_MIN_LENGTH;

            return max(1, min(10, $value));
        }

        return self::MIN_QUERY_LENGTH_DEFAULT;
    }

    public static function normalize(string $query): string
    {
        $query = str_replace(['%', '_'], '', trim($query));
        if ($query === '') {
            return '';
        }
        if (mb_strlen($query) > self::QUERY_MAX_LENGTH) {
            $query = mb_substr($query, 0, self::QUERY_MAX_LENGTH);
        }

        return $query;
    }

    public static function isValidQuery(string $query, int $minLength): bool
    {
        return mb_strlen(self::normalize($query)) >= max(1, $minLength);
    }

    /**
     * @return list<array{title: string, url: string, context: string, type: string}>
     */
    public static function find(string $query, int $limit = self::RESULT_LIMIT_DEFAULT, int $minLength = 0): array
    {
        if ($minLength < 1) {
            $minLength = self::minQueryLength();
        }
        $query = self::normalize($query);
        if ($query === '' || mb_strlen($query) < $minLength) {
            return [];
        }

        $limit = max(1, min(20, $limit));

        $employeeCap = min(self::EMPLOYEE_SUGGEST_LIMIT, $limit);
        $employeeItems = self::findEmployeeItems($query, $employeeCap);
        $siteLimit = max(0, $limit - count($employeeItems));

        if (!Loader::includeModule('search') || $siteLimit < 1) {
            return self::mergeSuggestItems($employeeItems, [], $limit);
        }

        $obSearch = new \CSearch();
        $obSearch->SetOptions([
            'ERROR_ON_EMPTY_STEM' => false,
        ]);
        $obSearch->Search([
            'QUERY' => $query,
            'SITE_ID' => SITE_ID,
        ], [], ['STEMMING' => false]);

        $buffer = [];
        while ($row = $obSearch->GetNext()) {
            if (!is_array($row)) {
                continue;
            }
            $url = self::normalizeResultUrl(self::rawField($row, 'URL'), self::siteServerName());
            if ($url === '') {
                continue;
            }
            $title = trim(strip_tags(self::rawField($row, 'TITLE')));
            if ($title === '') {
                continue;
            }
            $buffer[] = $row;
            if (count($buffer) >= self::SEARCH_BUFFER_SIZE) {
                break;
            }
        }

        usort(
            $buffer,
            static fn (array $left, array $right): int => self::searchResultPriority($right, $query)
                <=> self::searchResultPriority($left, $query)
        );

        $siteItems = [];
        foreach ($buffer as $row) {
            $siteItems[] = [
                'title' => trim(strip_tags(self::rawField($row, 'TITLE'))),
                'url' => self::normalizeResultUrl(self::rawField($row, 'URL'), self::siteServerName()),
                'context' => self::formatContext($row),
                'type' => self::formatType($row),
            ];
            if (count($siteItems) >= $siteLimit) {
                break;
            }
        }

        return self::mergeSuggestItems($employeeItems, $siteItems, $limit);
    }

    /**
     * @param list<array{title: string, url: string, context: string, type: string}> $employees
     * @param list<array{title: string, url: string, context: string, type: string}> $site
     *
     * @return list<array{title: string, url: string, context: string, type: string}>
     */
    public static function mergeSuggestItems(array $employees, array $site, int $limit): array
    {
        $limit = max(1, min(20, $limit));
        $employeeCap = min(self::EMPLOYEE_SUGGEST_LIMIT, $limit);
        $employees = array_slice($employees, 0, $employeeCap);
        $remaining = max(0, $limit - count($employees));
        $site = array_slice($site, 0, $remaining);

        return array_merge($employees, $site);
    }

    /**
     * @return list<array{title: string, url: string, context: string, type: string}>
     */
    private static function findEmployeeItems(string $query, int $maxEmployees): array
    {
        if ($maxEmployees < 1 || (int) CurrentUser::get()->getId() < 1) {
            return [];
        }
        if (mb_strlen(DirectorySearch::normalize($query)) < DirectorySearch::MIN_QUERY_LENGTH) {
            return [];
        }

        $typeLabel = (string) Loc::getMessage('BELVEB_GLOBAL_SEARCH_TYPE_EMPLOYEES');
        if ($typeLabel === '' || $typeLabel === 'BELVEB_GLOBAL_SEARCH_TYPE_EMPLOYEES') {
            $typeLabel = 'Сотрудники';
        }

        $items = [];
        foreach (Employees::findByDirectoryQuery($query, $maxEmployees) as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $title = trim((string) ($row['name'] ?? ''));
            if ($title === '') {
                continue;
            }
            $items[] = [
                'title' => $title,
                'url' => ProfilePage::url($id),
                'context' => trim((string) ($row['position'] ?? '')),
                'type' => $typeLabel,
            ];
        }

        return $items;
    }

    /**
     * Higher value should appear earlier in suggest (CSearch rank plus module/title boosts).
     *
     * @param array<string, mixed> $row
     */
    public static function searchResultPriority(array $row, string $query): int
    {
        $rank = (int) ($row['RANK'] ?? 0);
        $moduleId = (string) ($row['MODULE_ID'] ?? '');
        if ($moduleId !== 'main') {
            return $rank;
        }

        $title = mb_strtolower(trim(strip_tags(self::rawField($row, 'TITLE'))));
        $needle = mb_strtolower(self::normalize($query));
        if ($title !== '' && $needle !== '' && mb_strpos($title, $needle) !== false) {
            return self::PRIORITY_MAIN_TITLE_MATCH + $rank;
        }

        return self::PRIORITY_MAIN + $rank;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function rawField(array $row, string $field): string
    {
        $rawKey = '~' . $field;
        if (isset($row[$rawKey]) && is_string($row[$rawKey]) && $row[$rawKey] !== '') {
            return $row[$rawKey];
        }

        return (string) ($row[$field] ?? '');
    }

    /**
     * Maps a search index URL to a same-site path safe for navigation.
     * Main-module static files are often stored without a leading slash.
     */
    public static function normalizeResultUrl(string $url, ?string $serverName = null): string
    {
        $url = trim($url);
        if ($url === '' || preg_match('/^\s*javascript:/i', $url) === 1) {
            return '';
        }
        if (str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? '' : $url;
        }
        if (preg_match('#^https?://#i', $url)) {
            $parts = parse_url($url);
            if ($parts === false) {
                return '';
            }
            $host = (string) ($parts['host'] ?? '');
            if ($host === '') {
                return '';
            }
            if ($serverName !== null && $serverName !== '' && strcasecmp($host, $serverName) !== 0) {
                return '';
            }

            $path = (string) ($parts['path'] ?? '');
            if ($path === '') {
                $path = '/';
            }
            $query = (string) ($parts['query'] ?? '');
            if ($query !== '') {
                return $path . '?' . $query;
            }

            return $path;
        }
        if (str_starts_with($url, '//')) {
            return '';
        }

        return '/' . ltrim(str_replace('\\', '/', $url), '/');
    }

    private static function siteServerName(): ?string
    {
        $site = \CSite::GetByID(SITE_ID)->Fetch();
        $serverName = is_array($site) ? (string) ($site['SERVER_NAME'] ?? '') : '';
        if ($serverName === '') {
            $serverName = (string) ($_SERVER['SERVER_NAME'] ?? '');
        }

        return $serverName !== '' ? $serverName : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function formatContext(array $row): string
    {
        $source = self::rawField($row, 'BODY_FORMATED');
        if ($source === '') {
            $source = self::rawField($row, 'BODY');
        }
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($source)) ?? '');
        if ($text === '') {
            return '';
        }
        if (mb_strlen($text) > 140) {
            $text = mb_substr($text, 0, 137) . '…';
        }

        return $text;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function formatType(array $row): string
    {
        $moduleId = (string) ($row['MODULE_ID'] ?? '');
        if ($moduleId === 'iblock') {
            $iblockId = (int) ($row['PARAM2'] ?? 0);
            $name = self::iblockName($iblockId);
            if ($name !== '') {
                return $name;
            }

            return (string) Loc::getMessage('BELVEB_GLOBAL_SEARCH_TYPE_IBLOCK');
        }
        if ($moduleId === 'main') {
            return (string) Loc::getMessage('BELVEB_GLOBAL_SEARCH_TYPE_MAIN');
        }
        if ($moduleId !== '') {
            return (string) Loc::getMessage('BELVEB_GLOBAL_SEARCH_TYPE_MODULE');
        }

        return '';
    }

    private static function iblockName(int $iblockId): string
    {
        if ($iblockId < 1) {
            return '';
        }
        if (array_key_exists($iblockId, self::$iblockNames)) {
            return (string) self::$iblockNames[$iblockId];
        }
        self::$iblockNames[$iblockId] = null;

        if (!Loader::includeModule('iblock')) {
            return '';
        }

        $row = IblockTable::getList([
            'filter' => ['=ID' => $iblockId],
            'select' => ['NAME'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return '';
        }

        $name = trim((string) ($row['NAME'] ?? ''));
        self::$iblockNames[$iblockId] = $name;

        return $name;
    }
}