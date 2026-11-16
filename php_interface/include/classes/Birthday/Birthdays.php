<?php

namespace Belveb\Birthday;

use Belveb\People\Employees;
use Belveb\User\Avatar;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

/**
 * Employees whose celebration falls inside a date range.
 * The birth year stays in this class.
 */
final class Birthdays
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function between(Date $from, Date $to): array
    {
        if (Calendar::compare($from, $to) > 0) {
            return [];
        }

        $years = [];
        $cursor = Calendar::copy($from);
        while (Calendar::compare($cursor, $to) <= 0) {
            $years[$cursor->format('m-d')] = (int) $cursor->format('Y');
            $cursor = Calendar::shift($cursor, 1);
        }
        if ($years === []) {
            return [];
        }

        $filter = Employees::baseFilter();
        $filter['@BDAY_MD'] = array_keys($years);
        $list = UserTable::getList([
            'filter' => $filter,
            'select' => array_values(array_unique(array_merge(
                ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'WORK_POSITION', 'WORK_DEPARTMENT', 'PERSONAL_BIRTHDAY'],
                Avatar::select()
            ))),
            'runtime' => [
                new ExpressionField('BDAY_MD', "DATE_FORMAT(%s, '%%m-%%d')", ['PERSONAL_BIRTHDAY']),
            ],
            'data_doubling' => false,
        ]);

        $rows = [];
        while ($row = $list->fetch()) {
            $birthday = $row['PERSONAL_BIRTHDAY'] ?? null;
            if (!$birthday instanceof Date) {
                continue;
            }
            $key = $birthday->format('m-d');
            if (!isset($years[$key])) {
                continue;
            }
            $occurrence = Calendar::occurrence($birthday, $years[$key]);
            if ($occurrence === null) {
                continue;
            }
            $row['CELEBRATED'] = $occurrence;
            $rows[] = $row;
        }

        usort($rows, static function (array $left, array $right): int {
            $byDate = Calendar::compare($left['CELEBRATED'], $right['CELEBRATED']);
            if ($byDate !== 0) {
                return $byDate;
            }
            $byName = strcmp((string) ($left['LAST_NAME'] ?? ''), (string) ($right['LAST_NAME'] ?? ''));
            if ($byName !== 0) {
                return $byName;
            }
            $byFirst = strcmp((string) ($left['NAME'] ?? ''), (string) ($right['NAME'] ?? ''));
            if ($byFirst !== 0) {
                return $byFirst;
            }

            return ((int) ($left['ID'] ?? 0)) <=> ((int) ($right['ID'] ?? 0));
        });

        return $rows;
    }
}
