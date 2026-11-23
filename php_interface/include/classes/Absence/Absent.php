<?php

namespace Belveb\Absence;

use Belveb\Awards\Employee;
use Belveb\People\Employees;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

/**
 * People who are away on a given day.
 */
final class Absent
{
    /**
     * Distinct active employees whose absence of $typeXml covers $day.
     */
    public static function countOn(Date $day, string $typeXml = 'vacation'): int
    {
        $typeId = Enums::id('UF_TYPE', $typeXml);
        $list = AbsenceTable::getList([
            'filter' => [
                '=UF_TYPE' => $typeId,
                '<=UF_DATE_FROM' => $day,
                [
                    'LOGIC' => 'OR',
                    ['>=UF_DATE_TO' => $day],
                    ['=UF_DATE_TO' => null],
                ],
            ],
            'select' => ['UF_USER_ID', 'UF_SOURCE', 'UF_ACTIVE'],
        ]);

        $ids = [];
        while ($row = $list->fetch()) {
            if (!is_array($row) || !self::counts($row)) {
                continue;
            }
            $id = (int) ($row['UF_USER_ID'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if ($ids === []) {
            return 0;
        }

        $select = ['ID'];
        $dismissed = Employee::dismissField();
        if ($dismissed !== null && UserTable::getEntity()->hasField($dismissed)) {
            $select[] = $dismissed;
        }
        $count = 0;
        $people = UserTable::getList([
            'filter' => array_merge(Employees::baseFilter(), ['@ID' => array_values($ids)]),
            'select' => $select,
            'data_doubling' => false,
        ]);
        while ($person = $people->fetch()) {
            if (Person::left($person)) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    /**
     * Home counter follows the board: hr and up only, and a manual hide stays hidden.
     *
     * @param array<string, mixed> $row
     */
    private static function counts(array $row): bool
    {
        if (array_key_exists('UF_ACTIVE', $row) && $row['UF_ACTIVE'] !== null && $row['UF_ACTIVE'] !== '' && (int) $row['UF_ACTIVE'] === 0) {
            return false;
        }
        $source = Enums::xml((int) ($row['UF_SOURCE'] ?? 0));

        return $source === 'hr' || $source === 'up';
    }
}
