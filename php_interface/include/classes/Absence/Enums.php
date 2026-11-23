<?php

namespace Belveb\Absence;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__DIR__ . '/AbsenceService.php');

/**
 * Enumeration ids for belveb_absence. UF_TYPE, UF_SOURCE and UF_SCOPE store ids, not XML_ID.
 * UF_SCOPE is optional until the installer has added it, so the profile keeps working.
 */
final class Enums
{
    /** @var array{byXml: array<string, array<string, int>>, byId: array<int, array{xml: string, value: string}>}|null */
    private static ?array $enums = null;

    public static function id(string $field, string $xml): int
    {
        $id = self::map()['byXml'][$field][$xml] ?? 0;
        if ($id < 1) {
            throw self::missing();
        }

        return $id;
    }

    public static function xml(int $id): string
    {
        return self::map()['byId'][$id]['xml'] ?? '';
    }

    public static function label(int $id): string
    {
        $label = self::map()['byId'][$id]['value'] ?? '';

        return $label !== '' ? $label : (string) Loc::getMessage('BELVEB_ABSENCE_ERR_STORAGE');
    }

    /**
     * @return array{byXml: array<string, array<string, int>>, byId: array<int, array{xml: string, value: string}>}
     */
    private static function map(): array
    {
        if (self::$enums !== null) {
            return self::$enums;
        }

        if (!Loader::includeModule('highloadblock')) {
            throw self::missing();
        }

        $block = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => AbsenceTable::getTableName()],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        $blockId = is_array($block) ? (int) $block['ID'] : 0;
        if ($blockId < 1) {
            throw self::missing();
        }

        $byXml = [];
        $byId = [];
        $userField = new \CUserTypeEntity();
        foreach (['UF_TYPE', 'UF_SOURCE', 'UF_SCOPE'] as $name) {
            $field = $userField->GetList([], [
                'ENTITY_ID' => 'HLBLOCK_' . $blockId,
                'FIELD_NAME' => $name,
            ])->Fetch();
            if (!is_array($field)) {
                if ($name === 'UF_SCOPE') {
                    continue;
                }
                throw self::missing();
            }
            $list = \CUserFieldEnum::GetList([], ['USER_FIELD_ID' => (int) $field['ID']]);
            while ($row = $list->Fetch()) {
                $xml = (string) $row['XML_ID'];
                $id = (int) $row['ID'];
                $byXml[$name][$xml] = $id;
                $byId[$id] = ['xml' => $xml, 'value' => (string) $row['VALUE']];
            }
        }

        self::$enums = ['byXml' => $byXml, 'byId' => $byId];

        return self::$enums;
    }

    private static function missing(): AbsenceException
    {
        $message = Loc::getMessage('BELVEB_ABSENCE_ERR_STORAGE');

        return new AbsenceException(is_string($message) && $message !== '' ? $message : 'BELVEB_ABSENCE_ERR_STORAGE', true);
    }
}
