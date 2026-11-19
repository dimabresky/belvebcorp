<?php

namespace Belveb\Awards;

use Bitrix\Main\ORM\Query\Filter\ConditionTree;
use Bitrix\Main\ORM\Query\Query;
use Bitrix\Main\Type\Date;

final class Visibility
{
    /**
     * Public page: published, active category, employee still at work.
     */
    public static function publicFilter(?int $typeId = null): ConditionTree
    {
        $iblockId = Categories::iblockId();
        if ($iblockId === null) {
            return Query::filter()->where('ID', 0);
        }

        $filter = Query::filter()
            ->where('STATUS', AwardTable::STATUS_PUBLISHED)
            ->where('TYPE.IBLOCK_ID', $iblockId)
            ->where('TYPE.ACTIVE', 'Y')
            ->where('USER.ACTIVE', 'Y');
        if ($typeId !== null) {
            $filter->where('TYPE_ID', $typeId);
        }

        $field = Employee::dismissField();
        if ($field !== null) {
            $filter->where(
                Query::filter()
                    ->logic('or')
                    ->whereNull('USER.' . $field)
                    ->where('USER.' . $field, '')
                    ->where('USER.' . $field, '>=', new Date())
            );
        }

        return $filter;
    }

    /**
     * Profile: this user's published awards in active categories. Dismissal is not checked.
     */
    public static function ownFilter(int $userId, ?int $year = null): ConditionTree
    {
        $iblockId = Categories::iblockId();
        if ($iblockId === null) {
            return Query::filter()->where('ID', 0);
        }

        $filter = Query::filter()
            ->where('USER_ID', $userId)
            ->where('STATUS', AwardTable::STATUS_PUBLISHED)
            ->where('TYPE.IBLOCK_ID', $iblockId)
            ->where('TYPE.ACTIVE', 'Y');
        if ($year !== null) {
            $filter->where('AWARD_YEAR', $year);
        }

        return $filter;
    }
}
