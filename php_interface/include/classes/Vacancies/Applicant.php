<?php

namespace Belveb\Vacancies;

use Bitrix\Main\UserTable;

final class Applicant
{
    /** @var list<string> */
    public const PHONE_FIELDS = ['WORK_PHONE', 'PERSONAL_MOBILE', 'PERSONAL_PHONE'];

    /**
     * @return array{SNAP_FULL_NAME: string, SNAP_PHONE: string, SNAP_EMAIL: string, SNAP_POSITION: string, SNAP_DEPARTMENT: string}
     */
    public static function snapshot(int $userId): array
    {
        $row = self::row($userId, [
            'ID',
            'LOGIN',
            'NAME',
            'LAST_NAME',
            'SECOND_NAME',
            'EMAIL',
            'WORK_PHONE',
            'PERSONAL_MOBILE',
            'PERSONAL_PHONE',
            'WORK_POSITION',
            'WORK_DEPARTMENT',
        ]);
        $name = self::fullName($row);
        if ($name === '') {
            $name = trim((string) ($row['LOGIN'] ?? ''));
        }

        return [
            'SNAP_FULL_NAME' => self::cut($name, 255),
            'SNAP_PHONE' => self::cut(self::phone($row), 64),
            'SNAP_EMAIL' => self::cut(trim((string) ($row['EMAIL'] ?? '')), 255),
            'SNAP_POSITION' => self::cut(trim((string) ($row['WORK_POSITION'] ?? '')), 255),
            'SNAP_DEPARTMENT' => self::cut(trim((string) ($row['WORK_DEPARTMENT'] ?? '')), 255),
        ];
    }

    /**
     * @param array<string, mixed> $userRow
     */
    public static function phone(array $userRow): string
    {
        foreach (self::PHONE_FIELDS as $field) {
            $value = trim((string) ($userRow[$field] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $userRow
     */
    public static function fullName(array $userRow): string
    {
        $parts = array_filter([
            trim((string) ($userRow['LAST_NAME'] ?? '')),
            trim((string) ($userRow['NAME'] ?? '')),
            trim((string) ($userRow['SECOND_NAME'] ?? '')),
        ], static fn (string $part): bool => $part !== '');
        $name = trim(implode(' ', $parts));
        $collapsed = preg_replace('/\s+/u', ' ', $name);

        return is_string($collapsed) ? $collapsed : $name;
    }

    /**
     * @return array{name: string, phone: string, email: string}|null
     */
    public static function contact(int $userId): ?array
    {
        $contacts = self::contactMany([$userId]);

        return $contacts[$userId] ?? null;
    }

    /**
     * @param list<int> $userIds
     * @return array<int, array{name: string, phone: string, email: string}>
     */
    public static function contactMany(array $userIds): array
    {
        $ids = [];
        foreach ($userIds as $userId) {
            $id = (int) $userId;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if ($ids === []) {
            return [];
        }

        $result = UserTable::getList([
            'filter' => ['@ID' => array_values($ids), '=ACTIVE' => 'Y'],
            'select' => [
                'ID',
                'LOGIN',
                'NAME',
                'LAST_NAME',
                'SECOND_NAME',
                'EMAIL',
                'WORK_PHONE',
                'PERSONAL_MOBILE',
                'PERSONAL_PHONE',
            ],
        ]);
        $found = [];
        while ($row = $result->fetch()) {
            $name = self::fullName($row);
            if ($name === '') {
                $name = trim((string) ($row['LOGIN'] ?? ''));
            }
            $found[(int) $row['ID']] = [
                'name' => $name,
                'phone' => self::phone($row),
                'email' => trim((string) ($row['EMAIL'] ?? '')),
            ];
        }

        return $found;
    }

    /**
     * @param list<string> $select
     * @return array<string, mixed>
     */
    private static function row(int $userId, array $select): array
    {
        if ($userId < 1) {
            throw new VacanciesException('user_not_found');
        }
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => $select,
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            throw new VacanciesException('user_not_found');
        }

        return $row;
    }

    private static function cut(string $value, int $length): string
    {
        if (mb_strlen($value) <= $length) {
            return $value;
        }

        return mb_substr($value, 0, $length);
    }
}
