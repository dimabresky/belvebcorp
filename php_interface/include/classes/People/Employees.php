<?php

namespace Belveb\People;

use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

/**
 * Employees shown in the directory and on the birthday page.
 */
final class Employees
{
    /**
     * Active colleagues with a name. Search criteria stay with the caller.
     *
     * @return array<int|string, mixed>
     */
    public static function baseFilter(): array
    {
        return [
            '=ACTIVE' => 'Y',
            '@GROUPS.GROUP.STRING_ID' => ['employer', 'boss'],
            [
                'LOGIC' => 'OR',
                '!=NAME' => '',
                '!=LAST_NAME' => '',
            ],
        ];
    }

    /**
     * Active employees whose UF_START_DATE falls in [$from, $to], inclusive.
     */
    public static function countStartedBetween(Date $from, Date $to): int
    {
        $entity = UserTable::getEntity();
        if (!$entity->hasField('UF_START_DATE')) {
            throw new \RuntimeException('User field UF_START_DATE is missing');
        }

        $fromValue = $from;
        $toValue = $to;
        if ($entity->getField('UF_START_DATE') instanceof DatetimeField) {
            $fromValue = new DateTime($from->format('Y-m-d') . ' 00:00:00', 'Y-m-d H:i:s');
            $toValue = new DateTime($to->format('Y-m-d') . ' 23:59:59', 'Y-m-d H:i:s');
        }

        $count = 0;
        $list = UserTable::getList([
            'filter' => array_merge(self::baseFilter(), [
                '>=UF_START_DATE' => $fromValue,
                '<=UF_START_DATE' => $toValue,
            ]),
            'select' => ['ID'],
            'data_doubling' => false,
        ]);
        while ($list->fetch()) {
            $count++;
        }

        return $count;
    }
}
