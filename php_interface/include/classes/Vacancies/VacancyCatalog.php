<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;

/**
 * The only reader of vacancy elements.
 */
final class VacancyCatalog
{
    public const PUBLISHED_MAX = 500;

    private const CACHE_TTL = 3600;

    private const PUBLISHED_DIR = '/belveb/vacancies/published/2';

    private const NAMES_DIR = '/belveb/vacancies/names';

    /**
     * @return list<array<string, mixed>>
     */
    public static function published(): array
    {
        $iblockId = Iblocks::vacanciesId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            return [];
        }

        return self::withDepartments(self::cached(
            self::PUBLISHED_DIR,
            $iblockId,
            static fn (): array => self::readPublished($iblockId)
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
        $iblockId = Iblocks::vacanciesId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            return null;
        }
        $rows = self::withDepartments(self::read($iblockId, [
            'ID' => $id,
            'IBLOCK_ID' => $iblockId,
            'CHECK_PERMISSIONS' => 'N',
        ]));

        return $rows[0] ?? null;
    }

    public static function isPublished(int $id): bool
    {
        if ($id < 1) {
            return false;
        }
        $iblockId = Iblocks::vacanciesId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            return false;
        }
        $row = \CIBlockElement::GetList([], [
            'ID' => $id,
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'ACTIVE_DATE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'IBLOCK_SECTION_ID'])->Fetch();
        if (!is_array($row)) {
            return false;
        }
        $sectionId = (int) ($row['IBLOCK_SECTION_ID'] ?? 0);
        foreach (Iblocks::sections() as $section) {
            if ($section['id'] === $sectionId && in_array($section['code'], Iblocks::SECTIONS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public static function names(): array
    {
        $iblockId = Iblocks::vacanciesId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            return [];
        }

        /** @var array<int, string> $names */
        $names = self::cached(
            self::NAMES_DIR,
            $iblockId,
            static fn (): array => self::readNames($iblockId)
        );

        return $names;
    }

    /**
     * Every vacancy, including unpublished ones, for the admin filter.
     *
     * @return list<array{id: int, name: string, active: bool, responsibleId: int, departmentId: int}>
     */
    public static function adminRows(): array
    {
        $iblockId = Iblocks::vacanciesId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            return [];
        }
        $rows = [];
        $result = \CIBlockElement::GetList(
            ['ID' => 'DESC'],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'NAME', 'ACTIVE', 'PROPERTY_RESPONSIBLE', 'PROPERTY_DEPARTMENT']
        );
        while ($row = $result->Fetch()) {
            $rows[] = [
                'id' => (int) ($row['ID'] ?? 0),
                'name' => trim((string) ($row['NAME'] ?? '')),
                'active' => (string) ($row['ACTIVE'] ?? 'N') === 'Y',
                'responsibleId' => (int) ($row['PROPERTY_RESPONSIBLE_VALUE'] ?? 0),
                'departmentId' => (int) ($row['PROPERTY_DEPARTMENT_VALUE'] ?? 0),
            ];
        }

        return $rows;
    }

    public static function clearCache(): void
    {
        $iblockId = Iblocks::vacanciesId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            return;
        }
        \CIBlock::clearIblockTagCache($iblockId);
    }

    /**
     * @param callable(): array $loader
     * @return array<int|string, mixed>
     */
    private static function cached(string $directory, int $iblockId, callable $loader): array
    {
        $cache = Cache::createInstance();
        if ($cache->initCache(self::CACHE_TTL, (string) $iblockId, $directory)) {
            $cached = $cache->getVars();

            return is_array($cached) ? $cached : [];
        }
        if (!$cache->startDataCache()) {
            return $loader();
        }

        $tags = Application::getInstance()->getTaggedCache();
        $tags->startTagCache($directory);
        $tags->registerTag('iblock_id_' . $iblockId);
        try {
            $rows = $loader();
        } catch (\Throwable $exception) {
            $cache->abortDataCache();
            throw $exception;
        }
        $tags->endTagCache();
        $cache->endDataCache($rows);

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function readPublished(int $iblockId): array
    {
        $rows = [];
        foreach (self::read($iblockId, [
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'ACTIVE_DATE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ]) as $row) {
            if (in_array($row['office'], Iblocks::SECTIONS, true)) {
                $rows[] = $row;
            }
        }
        usort($rows, static function (array $left, array $right): int {
            $byDate = strcmp((string) $right['date'], (string) $left['date']);

            return $byDate !== 0 ? $byDate : ((int) $right['id'] <=> (int) $left['id']);
        });
        if (count($rows) > self::PUBLISHED_MAX) {
            $rows = array_slice($rows, 0, self::PUBLISHED_MAX);
            AddMessage2Log(
                'belveb vacancies: published list truncated to ' . self::PUBLISHED_MAX,
                'belveb.vacancies'
            );
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     */
    private static function read(int $iblockId, array $filter): array
    {
        $offices = [];
        foreach (Iblocks::sections() as $section) {
            $offices[$section['id']] = $section['code'];
        }
        $result = \CIBlockElement::GetList(
            ['ID' => 'DESC'],
            $filter,
            false,
            false,
            // IBLOCK_ID is required: without it GetNextElement()->GetProperties() is empty.
            ['ID', 'IBLOCK_ID', 'NAME', 'ACTIVE', 'IBLOCK_SECTION_ID', 'DATE_CREATE']
        );
        $rows = [];
        $responsibleIds = [];
        while ($element = $result->GetNextElement()) {
            $fields = $element->GetFields();
            $props = $element->GetProperties();
            $row = self::normalize($fields, is_array($props) ? $props : [], $offices);
            $rows[] = $row;
            if ($row['responsibleId'] > 0) {
                $responsibleIds[] = $row['responsibleId'];
            }
        }
        $contacts = Applicant::contactMany($responsibleIds);
        foreach ($rows as $index => $row) {
            $rows[$index]['contact'] = $contacts[$row['responsibleId']] ?? null;
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, array<string, mixed>> $props
     * @param array<int, string> $offices
     * @return array<string, mixed>
     */
    private static function normalize(array $fields, array $props, array $offices): array
    {
        $sectionId = (int) ($fields['IBLOCK_SECTION_ID'] ?? 0);
        $office = $offices[$sectionId] ?? '';
        $departmentId = self::intValue($props['DEPARTMENT']['VALUE'] ?? 0);
        $created = (string) ($fields['~DATE_CREATE'] ?? $fields['DATE_CREATE'] ?? '');

        return [
            'id' => (int) ($fields['ID'] ?? 0),
            'name' => trim((string) ($fields['~NAME'] ?? $fields['NAME'] ?? '')),
            'active' => (string) ($fields['ACTIVE'] ?? 'N') === 'Y',
            'sectionId' => $sectionId,
            'office' => in_array($office, Iblocks::SECTIONS, true) ? $office : '',
            'departmentId' => $departmentId,
            'departmentName' => '',
            'city' => self::plain($props['CITY']['VALUE'] ?? ''),
            'location' => self::plain($props['LOCATION']['VALUE'] ?? ''),
            'date' => self::day(self::plain($props['DATE']['VALUE'] ?? ''), $created),
            'managerial' => self::managerial($props['IS_MANAGERIAL'] ?? []),
            'responsibleId' => self::intValue($props['RESPONSIBLE']['VALUE'] ?? 0),
            'responseEmail' => self::plain($props['RESPONSE_EMAIL']['VALUE'] ?? ''),
            'tasks' => self::html($props['TASKS']['~VALUE'] ?? $props['TASKS']['VALUE'] ?? ''),
            'requirements' => self::html($props['REQUIREMENTS']['~VALUE'] ?? $props['REQUIREMENTS']['VALUE'] ?? ''),
            'competencies' => self::html($props['COMPETENCIES']['~VALUE'] ?? $props['COMPETENCIES']['VALUE'] ?? ''),
            'offer' => self::html($props['OFFER']['~VALUE'] ?? $props['OFFER']['VALUE'] ?? ''),
            'documents' => self::documents($props['DOCUMENTS'] ?? []),
            'contact' => null,
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function withDepartments(array $rows): array
    {
        foreach ($rows as $index => $row) {
            $department = Departments::byId((int) ($row['departmentId'] ?? 0));
            $rows[$index]['departmentName'] = is_array($department) ? $department['name'] : '';
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private static function readNames(int $iblockId): array
    {
        $names = [];
        $result = \CIBlockElement::GetList(
            ['ID' => 'DESC'],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'NAME']
        );
        while ($row = $result->Fetch()) {
            $names[(int) $row['ID']] = trim((string) ($row['NAME'] ?? ''));
        }

        return $names;
    }

    /**
     * @param array<string, mixed> $prop
     */
    private static function managerial(array $prop): bool
    {
        $xml = $prop['VALUE_XML_ID'] ?? '';
        if (is_array($xml)) {
            return in_array('Y', $xml, true);
        }
        if ((string) $xml === 'Y') {
            return true;
        }
        $enumId = $prop['VALUE_ENUM_ID'] ?? null;
        if (is_numeric($enumId) && (int) $enumId > 0) {
            return true;
        }
        $value = $prop['VALUE'] ?? '';
        if (is_array($value)) {
            $value = $value['VALUE'] ?? '';
        }
        $text = trim((string) $value);

        return $text === 'Y' || $text === 'Да';
    }

    /**
     * @param array<string, mixed> $prop
     * @return list<array{id: int, name: string, ext: string, size: int, sizeText: string, src: string}>
     */
    private static function documents(array $prop): array
    {
        $values = $prop['VALUE'] ?? [];
        $descriptions = $prop['DESCRIPTION'] ?? [];
        if (!is_array($values)) {
            $values = ($values === null || $values === '' || $values === false) ? [] : [$values];
        }
        if (!is_array($descriptions)) {
            $descriptions = [$descriptions];
        }
        $documents = [];
        foreach (array_values($values) as $index => $value) {
            $fileId = (int) $value;
            if ($fileId < 1) {
                continue;
            }
            $described = Files::describe($fileId, trim((string) ($descriptions[$index] ?? '')));
            if ($described !== null) {
                $documents[] = $described;
            }
        }

        return $documents;
    }

    private static function html(mixed $value): string
    {
        if (is_array($value)) {
            $value = $value['TEXT'] ?? $value['VALUE'] ?? '';
            if (is_array($value)) {
                $value = $value['TEXT'] ?? '';
            }
        }
        $text = trim((string) $value);
        // GetProperties VALUE is htmlspecialchars'd; v-html needs real tags.
        $text = htmlspecialchars_decode($text, ENT_QUOTES | ENT_HTML5);
        if ($text !== '' && ($text[0] === '{')) {
            $decoded = json_decode($text, true);
            if (is_array($decoded) && isset($decoded['TEXT'])) {
                $text = htmlspecialchars_decode((string) $decoded['TEXT'], ENT_QUOTES | ENT_HTML5);
            }
        }

        return $text;
    }

    private static function plain(mixed $value): string
    {
        if (is_array($value)) {
            $value = $value['TEXT'] ?? $value['VALUE'] ?? '';
        }
        $text = trim((string) $value);
        $collapsed = preg_replace('/\s+/u', ' ', $text);

        return is_string($collapsed) ? $collapsed : $text;
    }

    private static function day(string $value, string $fallback): string
    {
        $raw = trim($value !== '' ? $value : $fallback);
        if ($raw === '') {
            return '';
        }
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'd.m.Y H:i:s', 'd.m.Y H:i', 'Y-m-d', 'd.m.Y'] as $format) {
            $parsed = \DateTime::createFromFormat($format, $raw);
            $errors = \DateTime::getLastErrors();
            $clean = $errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);
            if ($parsed instanceof \DateTime && $clean) {
                return $parsed->format('Y-m-d');
            }
        }
        $timestamp = strtotime($raw);
        if ($timestamp === false) {
            return '';
        }

        return date('Y-m-d', $timestamp);
    }

    private static function intValue(mixed $value): int
    {
        if (is_array($value)) {
            $value = $value['VALUE'] ?? reset($value);
        }

        return (int) $value;
    }
}
