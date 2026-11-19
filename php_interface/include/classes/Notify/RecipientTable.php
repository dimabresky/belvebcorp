<?php

namespace Belveb\Notify;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\BooleanField;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Query\Join;

class RecipientTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_notify_recipient';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true)
                ->configureSize(8),
            (new IntegerField('MESSAGE_ID'))
                ->configureRequired(true),
            (new IntegerField('USER_ID'))
                ->configureRequired(true),
            (new BooleanField('IS_READ'))
                ->configureValues('N', 'Y')
                ->configureDefaultValue('N'),
            (new DatetimeField('READ_AT'))
                ->configureNullable(),
            (new BooleanField('IS_HIDDEN'))
                ->configureValues('N', 'Y')
                ->configureDefaultValue('N'),
            (new DatetimeField('HIDDEN_AT'))
                ->configureNullable(),
            (new DatetimeField('CREATED_AT'))
                ->configureRequired(true),
            (new Reference('MESSAGE', MessageTable::class, Join::on('this.MESSAGE_ID', 'ref.ID')))
                ->configureJoinType(Join::TYPE_INNER),
        ];
    }
}
