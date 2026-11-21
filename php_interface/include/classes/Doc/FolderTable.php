<?php

namespace Belveb\Doc;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;

/**
 * Highload belveb_doc_folder. One level, owned by UF_USER_ID.
 */
class FolderTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_doc_folder';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new IntegerField('UF_USER_ID'))
                ->configureRequired(true),
            (new StringField('UF_NAME'))
                ->configureRequired(true)
                ->configureSize(255),
            new IntegerField('UF_SORT'),
            (new DatetimeField('UF_DATE'))
                ->configureRequired(true),
        ];
    }
}
