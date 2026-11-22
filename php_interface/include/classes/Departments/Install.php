<?php

namespace Belveb\Departments;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the HEAD user property when it is missing. A second run changes nothing.
 */
final class Install
{
    /**
     * @return array{created: bool, id: int, userType: string, multiple: string}
     */
    public static function ensureHead(): array
    {
        Loc::loadMessages(__FILE__);
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $iblockId = Catalog::iblockId();
        if ($iblockId === null) {
            throw new RuntimeException('BELVEB_DEPARTMENTS_IBLOCK_ID is empty');
        }
        $iblock = \CIBlock::GetByID($iblockId)->Fetch();
        if (!is_array($iblock)) {
            throw new RuntimeException('Departments iblock was not found');
        }

        $found = self::property($iblockId);
        if ($found !== null) {
            return self::describe(false, $found);
        }

        $name = Loc::getMessage('BELVEB_DEPARTMENTS_PROP_HEAD');
        if (!is_string($name) || $name === '') {
            throw new RuntimeException('Missing phrase BELVEB_DEPARTMENTS_PROP_HEAD');
        }

        $property = new \CIBlockProperty();
        $id = (int) $property->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => $name,
            'CODE' => 'HEAD',
            'ACTIVE' => 'Y',
            'SORT' => 500,
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => self::userType(),
            'MULTIPLE' => 'Y',
            'IS_REQUIRED' => 'N',
        ]);
        if ($id < 1) {
            throw new RuntimeException('HEAD was not created. ' . (string) $property->LAST_ERROR);
        }

        Catalog::forget();
        Employees::forget();
        $created = self::property($iblockId);
        if ($created === null) {
            throw new RuntimeException('HEAD was not created');
        }

        return self::describe(true, $created);
    }

    /**
     * An existing HEAD is returned as stored. Settings and element values stay untouched.
     *
     * @return array<string, mixed>|null
     */
    private static function property(int $iblockId): ?array
    {
        $row = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'HEAD',
        ])->Fetch();

        return is_array($row) ? $row : null;
    }

    private static function userType(): string
    {
        $types = \CIBlockProperty::GetUserType();
        if (is_array($types) && isset($types['employee'])) {
            return 'employee';
        }

        return 'UserID';
    }

    /**
     * @param array<string, mixed> $row
     * @return array{created: bool, id: int, userType: string, multiple: string}
     */
    private static function describe(bool $created, array $row): array
    {
        return [
            'created' => $created,
            'id' => (int) ($row['ID'] ?? 0),
            'userType' => (string) ($row['USER_TYPE'] ?? ''),
            'multiple' => (string) ($row['MULTIPLE'] ?? ''),
        ];
    }
}
