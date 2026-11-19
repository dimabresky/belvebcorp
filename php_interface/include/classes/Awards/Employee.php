<?php

namespace Belveb\Awards;

use Bitrix\Main\UserTable;

final class Employee
{
    private const TAB_DEFAULT = 'UF_TAB_NUMBER';

    private const DISMISS_DEFAULT = 'UF_DTEOUT';

    /** @var array<string, bool> */
    private static array $exists = [];

    /**
     * @return array{SNAP_FULL_NAME: string, SNAP_POSITION: string, SNAP_DEPARTMENT: string, SNAP_TAB_NUMBER: string}
     */
    public static function snapshot(int $userId): array
    {
        if ($userId < 1) {
            throw new AwardsException('user');
        }

        $select = ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'WORK_POSITION', 'WORK_DEPARTMENT'];
        $tab = self::tabNumberField();
        if ($tab !== null) {
            $select[] = $tab;
        }
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => $select,
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            throw new AwardsException('user');
        }

        $name = self::fullName($row);
        if ($name === '') {
            $name = trim((string) ($row['LOGIN'] ?? ''));
        }

        return [
            'SNAP_FULL_NAME' => self::cut($name, 255),
            'SNAP_POSITION' => self::cut(trim((string) ($row['WORK_POSITION'] ?? '')), 255),
            'SNAP_DEPARTMENT' => self::cut(trim((string) ($row['WORK_DEPARTMENT'] ?? '')), 255),
            'SNAP_TAB_NUMBER' => self::cut($tab === null ? '' : trim((string) ($row[$tab] ?? '')), 32),
        ];
    }

    public static function tabNumberField(): ?string
    {
        return self::userField(self::code('BELVEB_AWARDS_TAB_FIELD', self::TAB_DEFAULT));
    }

    public static function dismissField(): ?string
    {
        return self::userField(self::code('BELVEB_AWARDS_DISMISS_FIELD', self::DISMISS_DEFAULT));
    }

    private static function code(string $constant, string $default): string
    {
        $value = defined($constant) ? trim((string) constant($constant)) : '';
        if ($value !== '' && preg_match('/^UF_[A-Z0-9_]+$/', $value) === 1) {
            return $value;
        }

        return $default;
    }

    private static function userField(string $code): ?string
    {
        if (array_key_exists($code, self::$exists)) {
            return self::$exists[$code] ? $code : null;
        }

        $row = \CUserTypeEntity::GetList([], [
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => $code,
        ])->Fetch();
        self::$exists[$code] = is_array($row);

        return self::$exists[$code] ? $code : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function fullName(array $row): string
    {
        $parts = array_filter([
            trim((string) ($row['LAST_NAME'] ?? '')),
            trim((string) ($row['NAME'] ?? '')),
            trim((string) ($row['SECOND_NAME'] ?? '')),
        ], static fn (string $part): bool => $part !== '');
        $name = trim(implode(' ', $parts));
        $collapsed = preg_replace('/\s+/u', ' ', $name);

        return is_string($collapsed) ? $collapsed : $name;
    }

    private static function cut(string $value, int $length): string
    {
        if (mb_strlen($value) <= $length) {
            return $value;
        }

        return mb_substr($value, 0, $length);
    }
}
