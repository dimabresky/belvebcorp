<?php

namespace Belveb\Doc;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;

/**
 * Highload belveb_doc_file. UF_FAVORITE is 0 or 1: the boolean user field stores an integer.
 */
class FileTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_doc_file';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new IntegerField('UF_USER_ID'))
                ->configureRequired(true),
            (new IntegerField('UF_FOLDER_ID'))
                ->configureDefaultValue(0),
            (new StringField('UF_NAME'))
                ->configureRequired(true)
                ->configureSize(255),
            (new StringField('UF_SOURCE'))
                ->configureRequired(true)
                ->configureSize(20),
            (new IntegerField('UF_FILE_ID'))
                ->configureRequired(true),
            new IntegerField('UF_SRC_IBLOCK_ID'),
            new IntegerField('UF_SRC_ELEMENT_ID'),
            (new IntegerField('UF_FAVORITE'))
                ->configureDefaultValue(1),
            new IntegerField('UF_SORT'),
            (new DatetimeField('UF_DATE'))
                ->configureRequired(true),
        ];
    }
}
