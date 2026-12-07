<?php

namespace Belveb\News;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;

/**
 * One row is one user's like on one news element.
 */
class LikeTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_news_like';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new IntegerField('ELEMENT_ID'))
                ->configureRequired(true),
            (new IntegerField('USER_ID'))
                ->configureRequired(true),
            (new DatetimeField('CREATED_AT'))
                ->configureRequired(true),
        ];
    }
}
