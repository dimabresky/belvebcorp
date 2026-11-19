<?php

namespace Belveb\Notify;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\ArrayField;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;

class MessageTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_notify_message';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new StringField('TYPE'))
                ->configureRequired(true)
                ->configureSize(32),
            (new StringField('TITLE'))
                ->configureSize(255)
                ->configureDefaultValue(''),
            new TextField('BODY'),
            (new ArrayField('PAYLOAD'))
                ->configureSerializationJson(),
            (new IntegerField('AUTHOR_ID'))
                ->configureNullable(),
            (new IntegerField('CREATED_BY'))
                ->configureNullable(),
            (new StringField('AUDIENCE'))
                ->configureRequired(true)
                ->configureSize(20),
            (new IntegerField('RECIPIENTS_TOTAL'))
                ->configureDefaultValue(0),
            (new StringField('SOURCE_TYPE'))
                ->configureSize(32)
                ->configureNullable(),
            (new StringField('SOURCE_ID'))
                ->configureSize(64)
                ->configureNullable(),
            (new StringField('DEDUP_KEY'))
                ->configureSize(191)
                ->configureNullable(),
            (new DatetimeField('CREATED_AT'))
                ->configureRequired(true),
            (new DatetimeField('EXPIRES_AT'))
                ->configureNullable(),
        ];
    }
}
