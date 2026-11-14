<?php

namespace Belveb\News;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DateField;
use Bitrix\Main\ORM\Fields\IntegerField;

/**
 * Daily view totals for news elements. One row is one element on one day.
 */
class ViewTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_news_view';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new IntegerField('ELEMENT_ID'))
                ->configureRequired(true),
            (new DateField('VIEW_DATE'))
                ->configureRequired(true),
            (new IntegerField('CNT'))
                ->configureRequired(true)
                ->configureDefaultValue(0),
        ];
    }
}
