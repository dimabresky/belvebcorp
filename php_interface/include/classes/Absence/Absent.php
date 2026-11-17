<?php

namespace Belveb\Absence;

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
            'select' => ['UF_USER_ID'],
        ]);

        $ids = [];
        while ($row = $list->fetch()) {
            $id = (int) ($row['UF_USER_ID'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if ($ids === []) {
            return 0;
        }

        $count = 0;
        $people = UserTable::getList([
            'filter' => array_merge(Employees::baseFilter(), ['@ID' => array_values($ids)]),
            'select' => ['ID'],
            'data_doubling' => false,
        ]);
        while ($people->fetch()) {
            $count++;
        }

        return $count;
    }
}
