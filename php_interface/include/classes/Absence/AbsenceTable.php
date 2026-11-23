<?php

namespace Belveb\Absence;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DateField;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;

/**
 * Highload belveb_absence. UF_TYPE and UF_SOURCE store enumeration ids, not XML_ID.
 * UF_NOTIFY is 0 or 1: the boolean user field stores an integer.
 */
class AbsenceTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_absence';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new IntegerField('UF_USER_ID'))
                ->configureRequired(true),
            (new IntegerField('UF_TYPE'))
                ->configureRequired(true),
            (new DateField('UF_DATE_FROM'))
                ->configureRequired(true),
            new DateField('UF_DATE_TO'),
            (new StringField('UF_NUM'))
                ->configureSize(20),
            new IntegerField('UF_SUBSTITUTE'),
            (new IntegerField('UF_NOTIFY'))
                ->configureDefaultValue(1),
            (new IntegerField('UF_SOURCE'))
                ->configureRequired(true),
            (new IntegerField('UF_CREATED_BY'))
                ->configureRequired(true),
            (new DatetimeField('UF_DATE_CREATE'))
                ->configureRequired(true),
            new IntegerField('UF_UPDATED_BY'),
            new DatetimeField('UF_DATE_UPDATE'),
            (new IntegerField('UF_ACTING'))
                ->configureDefaultValue(0),
            new IntegerField('UF_SCOPE'),
            (new StringField('UF_SCOPE_TEXT'))
                ->configureSize(255),
            (new StringField('UF_ORDER_NUM'))
                ->configureSize(50),
            new DateField('UF_ORDER_DATE'),
            (new StringField('UF_ORDER_TEXT'))
                ->configureSize(255),
            (new StringField('UF_TAB_NUMBER'))
                ->configureSize(32),
            (new StringField('UF_EXTERNAL_ID'))
                ->configureSize(64),
            (new StringField('UF_TYPE_CODE'))
                ->configureSize(64),
            (new StringField('UF_TYPE_TITLE'))
                ->configureSize(100),
            (new IntegerField('UF_ACTIVE'))
                ->configureDefaultValue(1),
        ];
    }
}
