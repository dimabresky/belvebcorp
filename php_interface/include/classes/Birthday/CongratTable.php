<?php

namespace Belveb\Birthday;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DateField;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;

/**
 * Highload belveb_birthday_congrat. One row is one author, one person, one celebration day.
 */
class CongratTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_birthday_congrat';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new IntegerField('UF_FROM_USER'))
                ->configureRequired(true),
            (new IntegerField('UF_TO_USER'))
                ->configureRequired(true),
            (new DateField('UF_CELEBRATED'))
                ->configureRequired(true),
            (new TextField('UF_MESSAGE'))
                ->configureRequired(true),
            (new StringField('UF_STICKER'))
                ->configureSize(32)
                ->configureRequired(true),
            (new StringField('UF_PRESET'))
                ->configureSize(32),
            (new DatetimeField('UF_CREATED'))
                ->configureRequired(true),
            (new StringField('UF_NOTIFY_STATUS'))
                ->configureSize(16)
                ->configureRequired(true)
                ->configureDefaultValue('pending'),
            new DatetimeField('UF_NOTIFIED_AT'),
        ];
    }
}
