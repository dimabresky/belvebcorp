<?php

namespace Belveb\News;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\TextField;

/**
 * A news comment. PARENT_ID is 0 for a root comment and the root id for a reply.
 */
class CommentTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_news_comment';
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
            (new IntegerField('PARENT_ID'))
                ->configureRequired(true)
                ->configureDefaultValue(0),
            (new TextField('MESSAGE'))
                ->configureRequired(true),
            (new DatetimeField('CREATED_AT'))
                ->configureRequired(true),
        ];
    }
}
