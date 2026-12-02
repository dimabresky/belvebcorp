<?php

namespace Belveb\Resources;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

final class LandingEvents
{
    private const PROPERTY = 'LANDING';

    private static string $beforeKind = '';

    private static string $beforeCode = '';

    /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeSave(array &$fields): bool
    {
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        if (!self::isResources($iblockId)) {
            return true;
        }

        $elementId = (int) ($fields['ID'] ?? 0);
        self::$beforeKind = self::storedKind($iblockId, $elementId);
        self::$beforeCode = self::storedCode($elementId, $iblockId);

        $propertyId = self::propertyId($iblockId);
        $submitted = self::findProperty($fields, $propertyId);
        $kind = $submitted['found']
            ? LandingPage::kind(self::xmlId($submitted['value'], self::enumXml($iblockId)))
            : self::storedKind($iblockId, $elementId);
        if ($kind !== LandingPage::KIND_TEXT && $kind !== LandingPage::KIND_PAGE) {
            return true;
        }

        $code = array_key_exists('CODE', $fields)
            ? trim((string) $fields['CODE'])
            : self::storedCode($elementId, $iblockId);
        if (!LandingPage::code($code)) {
            self::reject('BELVEB_RESOURCES_LANDING_CODE');

            return false;
        }
        if ($kind === LandingPage::KIND_PAGE) {
            $root = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
            if ($root === '' || !(new LandingPage($root))->ready($code)) {
                self::reject('BELVEB_RESOURCES_LANDING_COPY');

                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterSave(array &$fields): void
    {
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        $id = (int) ($fields['ID'] ?? 0);
        if ($id <= 0 || !self::isResources($iblockId)) {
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

        $page = new LandingPage($root);
        $submitted = self::findProperty($fields, self::propertyId($iblockId));
        $kind = $submitted['found']
            ? LandingPage::kind(self::xmlId($submitted['value'], self::enumXml($iblockId)))
            : self::$beforeKind;
        $code = trim((string) ($element['CODE'] ?? ''));
        $leftPage = self::$beforeKind === LandingPage::KIND_PAGE
            && ($kind !== LandingPage::KIND_PAGE || self::$beforeCode !== $code);
        if ($leftPage && self::$beforeCode !== '' && !$page->archive(self::$beforeCode)) {
            self::reject('BELVEB_RESOURCES_LANDING_COPY');
        }
        if ($kind !== LandingPage::KIND_PAGE) {
            return;
        }
        if ($page->restore($code)) {
            return;
        }
        if ($page->create($code, trim((string) ($element['NAME'] ?? ''))) === 'rejected') {
            self::reject('BELVEB_RESOURCES_LANDING_COPY');
        }
    }

    private static function reject(string $phrase): void
    {
        Loc::loadMessages(__FILE__);
        global $APPLICATION;
        if (is_object($APPLICATION)) {
            $APPLICATION->ThrowException((string) Loc::getMessage($phrase));
        }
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

    /**
     * @return array<string, string>
     */
    private static function enumXml(int $iblockId): array
    {
        $map = [];
        $rows = \CIBlockPropertyEnum::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => self::PROPERTY,
        ]);
        while ($row = $rows->Fetch()) {
            $map[(string) $row['ID']] = (string) $row['XML_ID'];
        }

        return $map;
    }

    /**
     * @param array<string, string> $enumXml
     */
    private static function xmlId(mixed $value, array $enumXml): string
    {
        if (is_array($value)) {
            if (isset($value['VALUE_XML_ID']) && is_scalar($value['VALUE_XML_ID'])) {
                return trim((string) $value['VALUE_XML_ID']);
            }
            if (array_key_exists('VALUE', $value)) {
                return self::xmlId($value['VALUE'], $enumXml);
            }
            foreach ($value as $item) {
                $xmlId = self::xmlId($item, $enumXml);
                if ($xmlId !== '') {
                    return $xmlId;
                }
            }

            return '';
        }
        if (!is_string($value) && !is_int($value)) {
            return '';
        }
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        return $enumXml[$value] ?? $value;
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

    private static function storedKind(int $iblockId, int $elementId): string
    {
        $row = \CIBlockElement::GetProperty($iblockId, $elementId, [], ['CODE' => self::PROPERTY])->Fetch();
        if (!is_array($row)) {
            return LandingPage::KIND_EXTERNAL;
        }

        return LandingPage::kind((string) ($row['VALUE_XML_ID'] ?? ''));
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
