<?php

namespace Belveb\Departments;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

/**
 * Departments iblock: groups, tree and the landing list.
 * Id comes only from BELVEB_DEPARTMENTS_IBLOCK_ID.
 */
final class Catalog
{
    private const CACHE_TTL = 3600;

    private const CACHE_DIR = '/belveb/departments';

    /** @var list<string> */
    private const GROUP_ORDER = ['leadership', 'departments', 'offices', 'freelance'];

    /** @var array<string, string> */
    private const SECTION_GROUP = [
        'apparat-pravleniya' => 'leadership',
        'podrazdeleniya-banka' => 'departments',
        'servisnye-ofisy' => 'offices',
        'rabotniki-vne-strukturnykh-podrazdeleniy-banka' => 'freelance',
    ];

    private const HIDDEN_SECTION = 'rukovodstvo-banka';

    private static bool $resolved = false;

    private static ?int $iblockId = null;

    /** @var array{sections: list<array<string, mixed>>, elements: list<array<string, mixed>>}|null */
    private static ?array $data = null;

    public static function iblockId(): ?int
    {
        if (self::$resolved) {
            return self::$iblockId;
        }
        self::$resolved = true;
        if (!defined('BELVEB_DEPARTMENTS_IBLOCK_ID')) {
            return null;
        }
        $id = (int) constant('BELVEB_DEPARTMENTS_IBLOCK_ID');
        self::$iblockId = $id > 0 ? $id : null;

        return self::$iblockId;
    }

    public static function forget(): void
    {
        self::$data = null;
        Cache::createInstance()->cleanDir(self::CACHE_DIR);
    }

    /**
     * Same shape as Vacancies\Departments::all(), every element of this iblock.
     *
     * @return list<array{id: int, name: string, sort: int, active: bool}>
     */
    public static function plain(bool $activeOnly = true): array
    {
        $rows = [];
        foreach (self::cached()['elements'] as $element) {
            if ($activeOnly && $element['active'] !== true) {
                continue;
            }
            $rows[] = [
                'id' => $element['id'],
                'name' => $element['name'],
                'sort' => $element['sort'],
                'active' => $element['active'],
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{code: string, sectionId: int, sectionCode: string, chip: string, title: string, count: int}>
     */
    public static function groups(): array
    {
        $data = self::cached();
        $rows = [];
        foreach (self::GROUP_ORDER as $code) {
            $section = self::sectionByGroup($data['sections'], $code);
            if ($section === null) {
                continue;
            }
            $rows[] = self::groupRow($section, $code, self::countGroup($data['elements'], $code));
        }
        $hidden = self::sectionByCode($data['sections'], self::HIDDEN_SECTION);
        if ($hidden !== null) {
            $count = self::countGroup($data['elements'], 'rukovodstvo');
            if ($count > 0) {
                $rows[] = self::groupRow($hidden, 'rukovodstvo', $count);
            }
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function tree(?string $query): array
    {
        $needle = self::fold((string) $query);
        $rows = [];
        foreach (self::groups() as $group) {
            $items = [];
            foreach (self::cached()['elements'] as $element) {
                if (!self::shown($element) || $element['group'] !== $group['code']) {
                    continue;
                }
                if ($needle !== '' && !str_contains(self::fold($element['name']), $needle)) {
                    continue;
                }
                $items[] = [
                    'id' => $element['id'],
                    'name' => $element['name'],
                    'code' => $element['code'],
                    'url' => self::url($element),
                    'tag' => $element['tag'],
                ];
            }
            if ($items === [] && ($needle !== '' || $group['code'] !== 'freelance')) {
                continue;
            }
            $group['items'] = $items;
            $rows[] = $group;
        }

        return $rows;
    }

    /**
     * @return list<array{id: int, name: string, url: string, group: string, head: string, employeeCount: int, tag: string}>
     */
    public static function list(?string $group, ?string $query): array
    {
        $group = trim((string) $group);
        if ($group === 'all') {
            $group = '';
        }
        $needle = self::fold((string) $query);
        $rows = [];
        foreach (self::cached()['elements'] as $element) {
            if (!self::shown($element)) {
                continue;
            }
            if ($group !== '' && $element['group'] !== $group) {
                continue;
            }
            if ($needle !== '' && !str_contains(self::fold($element['name']), $needle)) {
                continue;
            }
            $rows[] = [
                'id' => $element['id'],
                'name' => $element['name'],
                'url' => self::url($element),
                'group' => $element['group'],
                'head' => Employees::label($element['id']),
                'employeeCount' => Employees::count($element['id']),
                'tag' => $element['tag'],
            ];
        }

        return $rows;
    }

    /**
     * Active element of a visible group, by id (digits) or by symbolic code.
     *
     * @return array<string, mixed>|null
     */
    public static function find(string $key): ?array
    {
        $key = trim($key);
        if ($key === '') {
            return null;
        }
        $elements = self::cached()['elements'];
        if (ctype_digit($key)) {
            $id = (int) $key;
            if ($id > 0) {
                foreach ($elements as $element) {
                    if ($element['id'] === $id && self::shown($element)) {
                        return $element;
                    }
                }
            }
        }
        foreach ($elements as $element) {
            if ($element['code'] !== '' && $element['code'] === $key && self::shown($element)) {
                return $element;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function visible(): array
    {
        $rows = [];
        foreach (self::cached()['elements'] as $element) {
            if (self::shown($element)) {
                $rows[] = $element;
            }
        }

        return $rows;
    }

    public static function hasFile(int $fileId): bool
    {
        if ($fileId < 1) {
            return false;
        }
        foreach (self::cached()['elements'] as $element) {
            if (!self::shown($element)) {
                continue;
            }
            if (in_array($fileId, $element['fileIds'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $element
     */
    public static function url(array $element): string
    {
        $section = $element['sectionCode'] !== '' ? $element['sectionCode'] : 's' . (int) $element['sectionId'];
        $code = $element['code'] !== '' ? $element['code'] : (string) $element['id'];

        return '/departments/' . rawurlencode($section) . '/' . rawurlencode($code) . '/';
    }

    /**
     * @return array{sections: list<array<string, mixed>>, elements: list<array<string, mixed>>}
     */
    private static function cached(): array
    {
        if (self::$data !== null) {
            return self::$data;
        }

        $iblockId = self::iblockId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            self::$data = ['sections' => [], 'elements' => []];

            return self::$data;
        }

        $cache = Cache::createInstance();
        if ($cache->initCache(self::CACHE_TTL, 'catalog-2', self::CACHE_DIR)) {
            $cached = $cache->getVars();
            self::$data = is_array($cached) ? $cached : ['sections' => [], 'elements' => []];

            return self::$data;
        }
        if (!$cache->startDataCache()) {
            self::$data = self::load($iblockId);

            return self::$data;
        }

        $tags = Application::getInstance()->getTaggedCache();
        $tags->startTagCache(self::CACHE_DIR);
        $tags->registerTag('iblock_id_' . $iblockId);
        $loaded = self::load($iblockId);
        $tags->endTagCache();
        $cache->endDataCache($loaded);
        self::$data = $loaded;

        return self::$data;
    }

    /**
     * @return array{sections: list<array<string, mixed>>, elements: list<array<string, mixed>>}
     */
    private static function load(int $iblockId): array
    {
        $sections = [];
        $sectionResult = \CIBlockSection::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            ['ID', 'NAME', 'CODE', 'ACTIVE']
        );
        while ($row = $sectionResult->Fetch()) {
            $sections[] = [
                'id' => (int) $row['ID'],
                'name' => trim((string) ($row['NAME'] ?? '')),
                'code' => trim((string) ($row['CODE'] ?? '')),
                'active' => (string) ($row['ACTIVE'] ?? 'N') === 'Y',
            ];
        }

        $elements = [];
        $elementResult = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC', 'ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'NAME', 'CODE', 'SORT', 'ACTIVE', 'IBLOCK_SECTION_ID', 'DETAIL_TEXT', 'DETAIL_TEXT_TYPE', 'PREVIEW_TEXT', 'PREVIEW_TEXT_TYPE']
        );
        while ($row = $elementResult->Fetch()) {
            $elements[] = self::element($iblockId, $row, $sections);
        }

        $counts = [];
        foreach ($elements as $element) {
            if ($element['active'] !== true || $element['sectionActive'] !== true) {
                continue;
            }
            $counts[$element['sectionId']] = ($counts[$element['sectionId']] ?? 0) + 1;
        }
        foreach ($elements as $index => $element) {
            $elements[$index]['group'] = self::groupCode(
                $element['sectionCode'],
                $element['sectionActive'] === true,
                $counts[$element['sectionId']] ?? 0
            );
        }

        return ['sections' => $sections, 'elements' => $elements];
    }

    /**
     * @param array<string, mixed> $row
     * @param list<array<string, mixed>> $sections
     * @return array<string, mixed>
     */
    private static function element(int $iblockId, array $row, array $sections): array
    {
        $sectionId = (int) ($row['IBLOCK_SECTION_ID'] ?? 0);
        $section = null;
        foreach ($sections as $item) {
            if ($item['id'] === $sectionId) {
                $section = $item;
                break;
            }
        }
        $props = self::properties($iblockId, (int) $row['ID']);

        return [
            'id' => (int) $row['ID'],
            'code' => trim((string) ($row['CODE'] ?? '')),
            'name' => trim((string) ($row['NAME'] ?? '')),
            'sort' => (int) ($row['SORT'] ?? 0),
            'active' => (string) ($row['ACTIVE'] ?? 'N') === 'Y',
            'sectionId' => $sectionId,
            'sectionCode' => $section['code'] ?? '',
            'sectionActive' => $section !== null && $section['active'] === true,
            'group' => '',
            'tag' => $props['tag'],
            'location' => $props['location'],
            'headIds' => $props['headIds'],
            'fileIds' => $props['fileIds'],
            'descriptionHtml' => Reader::html(
                (string) ($row['DETAIL_TEXT'] ?? ''),
                (string) ($row['DETAIL_TEXT_TYPE'] ?? ''),
                (string) ($row['PREVIEW_TEXT'] ?? ''),
                (string) ($row['PREVIEW_TEXT_TYPE'] ?? '')
            ),
        ];
    }

    /**
     * @return array{tag: string, location: string, headIds: list<int>, fileIds: list<int>}
     */
    private static function properties(int $iblockId, int $elementId): array
    {
        $tag = '';
        $location = '';
        $heads = [];
        $fileIds = [];
        $result = \CIBlockElement::GetProperty($iblockId, $elementId);
        while ($row = $result->Fetch()) {
            $code = (string) ($row['CODE'] ?? '');
            $value = $row['VALUE'] ?? null;
            if (is_array($value)) {
                $value = $value['VALUE'] ?? $value['ID'] ?? null;
            }
            if ($value === null || $value === false || $value === '' || is_array($value)) {
                continue;
            }
            if ($code === 'TAG' && $tag === '') {
                $tag = trim((string) ($row['VALUE_ENUM'] ?? ''));
                if ($tag === '' && (int) $value > 0) {
                    $enum = \CIBlockPropertyEnum::GetByID((int) $value);
                    $tag = is_array($enum) ? trim((string) ($enum['VALUE'] ?? '')) : '';
                }
            } elseif ($code === 'LOCATION' && $location === '') {
                $location = trim((string) $value);
            } elseif ($code === 'HEAD') {
                $userId = (int) $value;
                if ($userId > 0) {
                    $heads[] = ['id' => (int) ($row['PROPERTY_VALUE_ID'] ?? 0), 'user' => $userId];
                }
            } elseif ($code === 'DOCUMENTS') {
                $fileId = (int) $value;
                if ($fileId > 0) {
                    $fileIds[] = $fileId;
                }
            }
        }
        usort($heads, static fn (array $left, array $right): int => $left['id'] <=> $right['id']);
        $headIds = [];
        foreach ($heads as $head) {
            if (!in_array($head['user'], $headIds, true)) {
                $headIds[] = $head['user'];
            }
        }

        return [
            'tag' => $tag,
            'location' => $location,
            'headIds' => $headIds,
            'fileIds' => array_values(array_unique($fileIds)),
        ];
    }

    private static function groupCode(string $sectionCode, bool $sectionActive, int $activeInSection): string
    {
        if (!$sectionActive) {
            return '';
        }
        if (isset(self::SECTION_GROUP[$sectionCode])) {
            return self::SECTION_GROUP[$sectionCode];
        }
        if ($sectionCode === self::HIDDEN_SECTION && $activeInSection > 0) {
            return 'rukovodstvo';
        }

        return '';
    }

    /**
     * @param list<array<string, mixed>> $sections
     * @return array<string, mixed>|null
     */
    private static function sectionByGroup(array $sections, string $group): ?array
    {
        foreach ($sections as $section) {
            if ($section['active'] === true && (self::SECTION_GROUP[$section['code']] ?? '') === $group) {
                return $section;
            }
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $sections
     * @return array<string, mixed>|null
     */
    private static function sectionByCode(array $sections, string $code): ?array
    {
        foreach ($sections as $section) {
            if ($section['active'] === true && $section['code'] === $code) {
                return $section;
            }
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $elements
     */
    private static function countGroup(array $elements, string $group): int
    {
        $count = 0;
        foreach ($elements as $element) {
            if ($element['group'] === $group && self::shown($element)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param array<string, mixed> $section
     * @return array{code: string, sectionId: int, sectionCode: string, chip: string, title: string, count: int}
     */
    private static function groupRow(array $section, string $code, int $count): array
    {
        $chip = $code === 'rukovodstvo' ? $section['name'] : self::chip($code);
        $title = in_array($code, ['leadership', 'departments'], true) ? $section['name'] : $chip;

        return [
            'code' => $code,
            'sectionId' => $section['id'],
            'sectionCode' => $section['code'],
            'chip' => $chip,
            'title' => $title,
            'count' => $count,
        ];
    }

    private static function chip(string $group): string
    {
        Loc::loadMessages(__FILE__);
        $message = Loc::getMessage('BELVEB_DEPARTMENTS_GROUP_' . strtoupper($group));
        if (!is_string($message) || $message === '') {
            return $group;
        }

        return $message;
    }

    /**
     * @param array<string, mixed> $element
     */
    private static function shown(array $element): bool
    {
        return $element['active'] === true
            && $element['sectionActive'] === true
            && $element['group'] !== '';
    }

    private static function fold(string $value): string
    {
        return str_replace('ё', 'е', mb_strtolower(trim($value)));
    }
}
