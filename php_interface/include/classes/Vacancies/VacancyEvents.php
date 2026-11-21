<?php

namespace Belveb\Vacancies;

use Belveb\VacanciesInstaller;
use Bitrix\Iblock\ElementTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);

final class VacancyEvents
{
    /** @var array<int, array<string, int>> */
    private static array $propertyIds = [];

    /**
     * @param array<string, mixed> $arFields
     */
    public static function onBeforeSave(array &$arFields): bool
    {
        $iblockId = (int) ($arFields['IBLOCK_ID'] ?? 0);
        $vacanciesId = Iblocks::vacanciesId();
        if ($vacanciesId === null || $iblockId !== $vacanciesId) {
            return true;
        }

        $elementId = (int) ($arFields['ID'] ?? 0);
        $documents = self::findProperty($arFields, 'DOCUMENTS', self::propertyId($iblockId, 'DOCUMENTS'));
        if ($documents['found']) {
            $plan = self::documentPlan($documents['value']);
            if ($plan['kept'] + count($plan['fresh']) > Files::DOCUMENTS_MAX) {
                return self::reject((new VacanciesException('documents_max'))->getMessage());
            }
            foreach ($plan['fresh'] as $file) {
                try {
                    Files::checkDocument($file);
                } catch (VacanciesException $exception) {
                    return self::reject($exception->getMessage());
                }
            }
        }

        $responsibleId = self::propertyId($iblockId, 'RESPONSIBLE');
        $responsible = self::findProperty($arFields, 'RESPONSIBLE', $responsibleId);
        $responsibleUser = $responsible['found']
            ? (int) self::scalarValue($responsible['value'])
            : ($elementId > 0 ? (int) self::storedProperty($iblockId, $elementId, 'RESPONSIBLE') : 0);
        $scope = Access::scopeUserId();
        if ($scope !== null && $elementId < 1) {
            self::forceResponsible($arFields, 'RESPONSIBLE', $responsibleId, (string) $scope);
            $responsibleUser = $scope;
        }
        if (!self::activeUser($responsibleUser)) {
            return self::reject((new VacanciesException('responsible_invalid'))->getMessage());
        }

        $cityId = self::propertyId($iblockId, 'CITY');
        $city = self::findProperty($arFields, 'CITY', $cityId);
        if ($city['found']) {
            self::putScalar($arFields, 'CITY', $cityId, self::collapse(self::scalarValue($city['value'])));
        }

        $publishing = self::publishing($arFields, $elementId);
        if ($publishing) {
            $emailId = self::propertyId($iblockId, 'RESPONSE_EMAIL');
            $email = self::findProperty($arFields, 'RESPONSE_EMAIL', $emailId);
            $address = $email['found']
                ? self::collapse(self::scalarValue($email['value']))
                : ($elementId > 0 ? self::storedProperty($iblockId, $elementId, 'RESPONSE_EMAIL') : '');
            if ($email['found']) {
                self::putScalar($arFields, 'RESPONSE_EMAIL', $emailId, $address);
            }
            if ($address === '' || !check_email($address)) {
                return self::reject((new VacanciesException('response_email_invalid'))->getMessage());
            }
            if (!self::sectionAllowed($arFields, $elementId, true)) {
                return self::reject((new VacanciesException('section_required'))->getMessage());
            }
        } elseif (!self::sectionAllowed($arFields, $elementId, false)) {
            return self::reject((new VacanciesException('section_required'))->getMessage());
        }

        if ($scope !== null && $elementId > 0) {
            $current = (int) self::storedProperty($iblockId, $elementId, 'RESPONSIBLE');
            if ($current !== $scope) {
                return self::reject((new VacanciesException('access_denied'))->getMessage());
            }
        }

        return true;
    }

    public static function onBeforeDelete(int|string $id): bool
    {
        $elementId = (int) $id;
        if ($elementId < 1 || !Loader::includeModule('iblock')) {
            return true;
        }
        $element = ElementTable::getById($elementId)->fetch();
        if (!is_array($element)) {
            return true;
        }
        $iblockId = (int) ($element['IBLOCK_ID'] ?? 0);
        if (!Iblocks::isOurs($iblockId)) {
            return true;
        }

        $vacanciesId = Iblocks::vacanciesId();
        if ($vacanciesId !== null && $iblockId === $vacanciesId) {
            $scope = Access::scopeUserId();
            if ($scope !== null) {
                $current = (int) self::storedProperty($iblockId, $elementId, 'RESPONSIBLE');
                if ($current !== $scope) {
                    return self::reject((new VacanciesException('access_denied'))->getMessage());
                }
            }
            if (VacanciesInstaller::tableReady()) {
                $application = ApplicationTable::getList([
                    'filter' => ['=VACANCY_ID' => $elementId],
                    'select' => ['ID'],
                    'limit' => 1,
                ])->fetch();
                if (is_array($application)) {
                    return self::reject((new VacanciesException('vacancy_has_applications'))->getMessage());
                }
            }

            return true;
        }

        if ($vacanciesId === null) {
            return true;
        }
        $linked = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $vacanciesId,
            'PROPERTY_DEPARTMENT' => $elementId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (is_array($linked)) {
            return self::reject((new VacanciesException('department_has_vacancies'))->getMessage());
        }

        return true;
    }

    /**
     * HR sees only vacancies where he is RESPONSIBLE. The standard list page has no filter event, so the own list calls this.
     *
     * @param array<string, mixed> $filter
     */
    public static function restrictAdminList(array &$filter): void
    {
        $scope = Access::scopeUserId();
        if ($scope === null) {
            return;
        }
        $vacanciesId = Iblocks::vacanciesId();
        if ($vacanciesId === null || (int) ($filter['IBLOCK_ID'] ?? 0) !== $vacanciesId) {
            return;
        }
        $filter['PROPERTY_RESPONSIBLE'] = $scope;
    }

    public static function responsibleUserId(int $elementId): int
    {
        $iblockId = Iblocks::vacanciesId();
        if ($iblockId === null || $elementId < 1 || !Loader::includeModule('iblock')) {
            return 0;
        }

        return (int) self::storedProperty($iblockId, $elementId, 'RESPONSIBLE');
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function publishing(array $fields, int $elementId): bool
    {
        if (array_key_exists('ACTIVE', $fields)) {
            return (string) $fields['ACTIVE'] !== 'N';
        }
        if ($elementId < 1) {
            return true;
        }
        $row = ElementTable::getById($elementId)->fetch();

        return is_array($row) && (string) ($row['ACTIVE'] ?? 'N') === 'Y';
    }

    /**
     * An empty section is allowed only while the vacancy stays a draft.
     * A section that is present must be central or service.
     *
     * @param array<string, mixed> $fields
     */
    private static function sectionAllowed(array $fields, int $elementId, bool $required): bool
    {
        $ids = self::sectionIds($fields);
        if ($ids === null) {
            if (!$required) {
                return true;
            }
            $ids = $elementId > 0 ? self::storedSections($elementId) : [];
        }
        if ($ids === []) {
            return !$required;
        }
        $allowed = [];
        foreach (Iblocks::sections() as $section) {
            if (in_array($section['code'], Iblocks::SECTIONS, true)) {
                $allowed[$section['id']] = true;
            }
        }

        return count($ids) === 1 && isset($allowed[$ids[0]]);
    }

    /**
     * @param array<string, mixed> $fields
     * @return list<int>|null
     */
    private static function sectionIds(array $fields): ?array
    {
        if (array_key_exists('IBLOCK_SECTION', $fields)) {
            return self::ids($fields['IBLOCK_SECTION']);
        }
        if (array_key_exists('IBLOCK_SECTION_ID', $fields)) {
            return self::ids($fields['IBLOCK_SECTION_ID']);
        }

        return null;
    }

    /**
     * @return list<int>
     */
    private static function storedSections(int $elementId): array
    {
        $ids = [];
        $result = \CIBlockElement::GetElementGroups($elementId, true, ['ID']);
        while ($row = $result->Fetch()) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        if ($ids !== []) {
            return $ids;
        }
        $element = ElementTable::getById($elementId)->fetch();
        $sectionId = is_array($element) ? (int) ($element['IBLOCK_SECTION_ID'] ?? 0) : 0;

        return $sectionId > 0 ? [$sectionId] : [];
    }

    /**
     * @return list<int>
     */
    private static function ids(mixed $raw): array
    {
        $values = is_array($raw) ? $raw : [$raw];
        $ids = [];
        foreach ($values as $value) {
            $id = (int) $value;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private static function activeUser(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId, '=ACTIVE' => 'Y'],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    private static function propertyId(int $iblockId, string $code): int
    {
        if (!isset(self::$propertyIds[$iblockId])) {
            self::$propertyIds[$iblockId] = [];
            $rows = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId]);
            while ($row = $rows->Fetch()) {
                $propertyCode = (string) ($row['CODE'] ?? '');
                if ($propertyCode !== '') {
                    self::$propertyIds[$iblockId][$propertyCode] = (int) $row['ID'];
                }
            }
        }

        return self::$propertyIds[$iblockId][$code] ?? 0;
    }

    /**
     * @param array<string, mixed> $fields
     * @return array{found: bool, value: mixed}
     */
    private static function findProperty(array $fields, string $code, int $propId): array
    {
        $values = $fields['PROPERTY_VALUES'] ?? null;
        if (!is_array($values)) {
            return ['found' => false, 'value' => null];
        }
        if (array_key_exists($code, $values)) {
            return ['found' => true, 'value' => $values[$code]];
        }
        if ($propId > 0 && array_key_exists($propId, $values)) {
            return ['found' => true, 'value' => $values[$propId]];
        }
        if ($propId > 0 && array_key_exists((string) $propId, $values)) {
            return ['found' => true, 'value' => $values[(string) $propId]];
        }

        return ['found' => false, 'value' => null];
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function forceResponsible(array &$fields, string $code, int $propId, string $value): void
    {
        if (!is_array($fields['PROPERTY_VALUES'] ?? null)) {
            $fields['PROPERTY_VALUES'] = [];
        }
        $keys = [$code];
        if ($propId > 0) {
            $keys[] = $propId;
            $keys[] = (string) $propId;
        }
        $written = false;
        foreach ($keys as $key) {
            if (!array_key_exists($key, $fields['PROPERTY_VALUES'])) {
                continue;
            }
            $fields['PROPERTY_VALUES'][$key] = self::replaceScalar($fields['PROPERTY_VALUES'][$key], $value);
            $written = true;
        }
        if (!$written) {
            $fields['PROPERTY_VALUES'][$code] = $value;
        }
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function putScalar(array &$fields, string $code, int $propId, string $value): void
    {
        if (!is_array($fields['PROPERTY_VALUES'] ?? null)) {
            return;
        }
        $keys = [$code];
        if ($propId > 0) {
            $keys[] = $propId;
            $keys[] = (string) $propId;
        }
        foreach ($keys as $key) {
            if (!array_key_exists($key, $fields['PROPERTY_VALUES'])) {
                continue;
            }
            $fields['PROPERTY_VALUES'][$key] = self::replaceScalar($fields['PROPERTY_VALUES'][$key], $value);

            return;
        }
    }

    private static function replaceScalar(mixed $current, string $value): mixed
    {
        if (!is_array($current)) {
            return $value;
        }
        if (array_key_exists('VALUE', $current) && !is_array($current['VALUE'])) {
            $current['VALUE'] = $value;

            return $current;
        }
        foreach ($current as $key => $item) {
            if (is_array($item) && array_key_exists('VALUE', $item) && !is_array($item['VALUE'])) {
                $item['VALUE'] = $value;
                $current[$key] = $item;

                return $current;
            }
        }

        return $value;
    }

    private static function scalarValue(mixed $raw): string
    {
        if (is_array($raw)) {
            if (array_key_exists('VALUE', $raw)) {
                $raw = $raw['VALUE'];
            } else {
                $first = reset($raw);
                if (is_array($first) && array_key_exists('VALUE', $first)) {
                    $raw = $first['VALUE'];
                } elseif (!is_array($first)) {
                    $raw = $first;
                }
            }
            if (is_array($raw)) {
                return trim((string) ($raw['TEXT'] ?? ''));
            }
        }

        return trim((string) $raw);
    }

    private static function collapse(string $value): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($value));

        return is_string($collapsed) ? $collapsed : trim($value);
    }

    /**
     * @return array{kept: int, fresh: list<array<string, mixed>>}
     */
    private static function documentPlan(mixed $raw): array
    {
        $kept = 0;
        $fresh = [];
        foreach (self::propertyEntries($raw) as $entry) {
            $deleted = (string) ($entry['del'] ?? $entry['DEL'] ?? '');
            if ($deleted === 'Y' || $deleted === '1') {
                continue;
            }
            $value = array_key_exists('VALUE', $entry) ? $entry['VALUE'] : $entry;
            if (is_array($value) && trim((string) ($value['tmp_name'] ?? '')) !== '') {
                $fresh[] = $value;
                continue;
            }
            $fileId = is_array($value) ? (int) ($value['ID'] ?? 0) : (int) $value;
            if ($fileId > 0) {
                $kept++;
            }
        }

        return ['kept' => $kept, 'fresh' => $fresh];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function propertyEntries(mixed $raw): array
    {
        if (!is_array($raw)) {
            return ($raw === null || $raw === '') ? [] : [['VALUE' => $raw]];
        }
        if (array_key_exists('tmp_name', $raw) || array_key_exists('VALUE', $raw) || array_key_exists('del', $raw)) {
            return [$raw];
        }
        $entries = [];
        foreach ($raw as $item) {
            $entries[] = is_array($item) ? $item : ['VALUE' => $item];
        }

        return $entries;
    }

    private static function storedProperty(int $iblockId, int $elementId, string $code): string
    {
        $row = \CIBlockElement::GetProperty($iblockId, $elementId, 'sort', 'asc', ['CODE' => $code])->Fetch();
        if (!is_array($row)) {
            return '';
        }
        $value = $row['VALUE'] ?? '';
        if (is_array($value)) {
            return trim((string) ($value['TEXT'] ?? ''));
        }

        return trim((string) $value);
    }

    private static function reject(string $message): bool
    {
        global $APPLICATION;
        $APPLICATION->ThrowException($message);

        return false;
    }
}
