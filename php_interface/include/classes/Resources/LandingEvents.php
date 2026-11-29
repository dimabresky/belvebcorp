<?php

namespace Belveb\Resources;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

final class LandingEvents
{
    private const PROPERTY = 'LANDING';

    /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeSave(array &$fields): bool
    {
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        if (!self::isResources($iblockId)) {
            return true;
        }

        $propertyId = self::propertyId($iblockId);
        $submitted = self::findProperty($fields, $propertyId);
        if (!$submitted['found'] || !self::checked($submitted['value'], self::yesId($iblockId))) {
            return true;
        }

        $code = array_key_exists('CODE', $fields)
            ? trim((string) $fields['CODE'])
            : self::storedCode((int) ($fields['ID'] ?? 0), $iblockId);
        if (LandingPage::code($code)) {
            return true;
        }

        Loc::loadMessages(__FILE__);
        global $APPLICATION;
        if (is_object($APPLICATION)) {
            $APPLICATION->ThrowException((string) Loc::getMessage('BELVEB_RESOURCES_LANDING_CODE'));
        }

        return false;
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterSave(array &$fields): void
    {
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        $id = (int) ($fields['ID'] ?? 0);
        if ($id <= 0 || !self::isResources($iblockId) || !self::storedChecked($iblockId, $id)) {
            return;
        }

        $element = \CIBlockElement::GetList(
            [],
            ['ID' => $id, 'IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'NAME', 'CODE']
        )->Fetch();
        if (!is_array($element)) {
            return;
        }

        $root = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($root === '') {
            return;
        }

        (new LandingPage($root))->create(
            trim((string) ($element['CODE'] ?? '')),
            trim((string) ($element['NAME'] ?? ''))
        );
    }

    private static function isResources(int $iblockId): bool
    {
        if ($iblockId <= 0 || !Loader::includeModule('iblock')) {
            return false;
        }

        $row = \CIBlock::GetList([], [
            'ID' => $iblockId,
            'CODE' => 'belveb_resources',
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($row);
    }

    private static function propertyId(int $iblockId): int
    {
        $row = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => self::PROPERTY,
        ])->Fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    private static function yesId(int $iblockId): int
    {
        $row = \CIBlockPropertyEnum::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => self::PROPERTY,
            'XML_ID' => 'Y',
        ])->Fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    /**
     * @param array<string, mixed> $fields
     * @return array{found: bool, value: mixed}
     */
    private static function findProperty(array $fields, int $propertyId): array
    {
        $values = $fields['PROPERTY_VALUES'] ?? null;
        if (!is_array($values)) {
            return ['found' => false, 'value' => null];
        }
        foreach ([self::PROPERTY, $propertyId, (string) $propertyId] as $key) {
            if ($key !== '' && $key !== 0 && array_key_exists($key, $values)) {
                return ['found' => true, 'value' => $values[$key]];
            }
        }

        return ['found' => false, 'value' => null];
    }

    private static function checked(mixed $value, int $yesId): bool
    {
        if (is_array($value)) {
            if (array_key_exists('VALUE', $value)) {
                return self::isYes($value['VALUE'], $yesId) || self::isYes($value['VALUE_XML_ID'] ?? '', $yesId);
            }
            foreach ($value as $item) {
                if (self::checked($item, $yesId)) {
                    return true;
                }
            }

            return false;
        }

        return self::isYes($value, $yesId);
    }

    private static function isYes(mixed $value, int $yesId): bool
    {
        if (is_array($value)) {
            return self::checked($value, $yesId);
        }
        if (!is_string($value) && !is_int($value)) {
            return false;
        }
        $value = trim((string) $value);

        return $value === 'Y' || ($yesId > 0 && $value === (string) $yesId);
    }

    private static function storedChecked(int $iblockId, int $elementId): bool
    {
        $row = \CIBlockElement::GetProperty($iblockId, $elementId, [], ['CODE' => self::PROPERTY])->Fetch();
        if (!is_array($row)) {
            return false;
        }

        return (string) ($row['VALUE_XML_ID'] ?? '') === 'Y';
    }

    private static function storedCode(int $elementId, int $iblockId): string
    {
        if ($elementId <= 0) {
            return '';
        }
        $row = \CIBlockElement::GetList(
            [],
            ['ID' => $elementId, 'IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'CODE']
        )->Fetch();

        return is_array($row) ? trim((string) ($row['CODE'] ?? '')) : '';
    }
}
