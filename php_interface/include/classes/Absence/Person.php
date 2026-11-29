<?php

namespace Belveb\Absence;

use Belveb\Awards\Employee;
use Belveb\Departments\Catalog;
use Belveb\People\Employees;
use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

/**
 * One employee card for the board and the future admin list.
 */
final class Person
{
    /**
     * @param list<int> $ids
     * @return array<int, array<string, mixed>>
     */
    public static function load(array $ids, int $size = 96): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $select = self::select();
        $rows = UserTable::getList([
            'filter' => ['@ID' => $ids],
            'select' => $select,
        ])->fetchAll();
        $departments = self::departments();
        $tabField = Employee::tabNumberField();
        $people = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $card = self::card($row, $size, $departments, $tabField);
            $people[$card['id']] = $card;
        }

        return $people;
    }

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    public static function staffIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $found = [];
        $list = UserTable::getList([
            'filter' => array_merge(Employees::baseFilter(), ['@ID' => $ids]),
            'select' => ['ID'],
            'data_doubling' => false,
        ]);
        while ($row = $list->fetch()) {
            $found[] = (int) $row['ID'];
        }

        return $found;
    }

    /**
     * Dismiss date is filled and already in the past. The same rule as awards.
     *
     * @param array<string, mixed> $user
     */
    public static function left(array $user): bool
    {
        $field = Employee::dismissField();
        if ($field === null) {
            return false;
        }
        $date = Period::fromMixed($user[$field] ?? null);
        if ($date === null) {
            return false;
        }

        return $date->format('Y-m-d') < (new Date())->format('Y-m-d');
    }

    /**
     * @param array<string, mixed> $person
     * @return array<string, mixed>
     */
    public static function publish(array $person): array
    {
        unset($person['phones'], $person['email'], $person['tabNumber'], $person['active'], $person['dismissed']);

        return $person;
    }

    /**
     * @return list<string>
     */
    private static function select(): array
    {
        $select = array_merge(Avatar::select(), [
            'ACTIVE',
            'WORK_POSITION',
            'WORK_PHONE',
            'PERSONAL_PHONE',
            'PERSONAL_MOBILE',
            'EMAIL',
        ]);
        $entity = UserTable::getEntity();
        foreach (['UF_INNER_PHONE', 'UF_DEPARTMENT'] as $name) {
            if ($entity->hasField($name)) {
                $select[] = $name;
            }
        }
        foreach ([Employee::tabNumberField(), Employee::dismissField()] as $name) {
            if ($name !== null && $entity->hasField($name) && !in_array($name, $select, true)) {
                $select[] = $name;
            }
        }

        return $select;
    }

    /**
     * @return array<int, string>
     */
    private static function departments(): array
    {
        $names = [];
        foreach (Catalog::visible() as $element) {
            $id = (int) ($element['id'] ?? 0);
            if ($id > 0) {
                $names[$id] = trim((string) ($element['name'] ?? ''));
            }
        }

        return $names;
    }

    /**
     * @param array<string, mixed> $user
     * @param array<int, string> $departments
     * @return array<string, mixed>
     */
    private static function card(
        array $user,
        int $size,
        array $departments,
        ?string $tabField,
    ): array {
        $last = trim((string) ($user['LAST_NAME'] ?? ''));
        $first = trim((string) ($user['NAME'] ?? ''));
        $second = trim((string) ($user['SECOND_NAME'] ?? ''));
        $departmentId = self::departmentId($user['UF_DEPARTMENT'] ?? null, $departments);
        $phones = self::phones($user);
        $visibility = ColleagueVisibility::viewer();

        return [
            'id' => (int) ($user['ID'] ?? 0),
            'name' => self::fullName($last, $first, $second),
            'lastName' => $last,
            'firstName' => $first,
            'secondName' => $second,
            'shortName' => self::shortName($last, $first, $second),
            'position' => trim((string) ($user['WORK_POSITION'] ?? '')),
            'department' => $departmentId > 0 ? ($departments[$departmentId] ?? '') : '',
            'departmentId' => $departmentId,
            'avatar' => Avatar::view($user, $size, $visibility),
            'phones' => $phones,
            'email' => trim((string) ($user['EMAIL'] ?? '')),
            'tabNumber' => $tabField === null ? '' : trim((string) ($user[$tabField] ?? '')),
            'active' => (string) ($user['ACTIVE'] ?? '') === 'Y',
            'dismissed' => self::left($user),
            'url' => self::url($last, $first),
        ];
    }

    /**
     * @param array<int, string> $departments
     */
    private static function departmentId(mixed $value, array $departments): int
    {
        foreach (self::ids($value) as $id) {
            if (isset($departments[$id])) {
                return $id;
            }
        }

        return 0;
    }

    /**
     * @return list<int>
     */
    private static function ids(mixed $value): array
    {
        if (is_array($value)) {
            $ids = [];
            foreach ($value as $item) {
                if (is_array($item)) {
                    $item = $item['VALUE'] ?? $item['ID'] ?? 0;
                }
                if (!is_scalar($item)) {
                    continue;
                }
                $id = (int) $item;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }

            return $ids;
        }
        if (!is_scalar($value)) {
            return [];
        }
        $id = (int) $value;

        return $id > 0 ? [$id] : [];
    }

    /**
     * @param array<string, mixed> $user
     * @return list<string>
     */
    private static function phones(array $user): array
    {
        $phones = [];
        foreach (['WORK_PHONE', 'PERSONAL_PHONE', 'PERSONAL_MOBILE', 'UF_INNER_PHONE'] as $key) {
            $value = $user[$key] ?? '';
            if (!is_scalar($value)) {
                continue;
            }
            $value = trim((string) $value);
            if ($value !== '') {
                $phones[] = $value;
            }
        }

        return $phones;
    }

    private static function fullName(string $last, string $first, string $second): string
    {
        $parts = array_values(array_filter([$last, $first, $second], static fn (string $part): bool => $part !== ''));

        return implode(' ', $parts);
    }

    private static function shortName(string $last, string $first, string $second): string
    {
        $initials = '';
        if ($first !== '') {
            $initials .= mb_strtoupper(mb_substr($first, 0, 1)) . '.';
        }
        if ($second !== '') {
            $initials .= mb_strtoupper(mb_substr($second, 0, 1)) . '.';
        }
        if ($last !== '' && $initials !== '') {
            return $last . ' ' . $initials;
        }
        if ($last !== '') {
            return $last;
        }

        return self::fullName('', $first, $second);
    }

    private static function url(string $last, string $first): string
    {
        $query = trim($last . ' ' . $first);
        if ($query === '') {
            return '';
        }

        return '/employers/?q=' . rawurlencode($query);
    }
}
