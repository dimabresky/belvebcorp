<?php

namespace Belveb\Notify;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\ArrayField;
use Bitrix\Main\ORM\Fields\BooleanField;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;

class MessageTable extends DataManager
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENDING = 'sending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_QUEUED,
        self::STATUS_SENDING,
        self::STATUS_SENT,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
    ];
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
            (new StringField('STATUS'))
                ->configureRequired(true)
                ->configureSize(16)
                ->configureDefaultValue(self::STATUS_SENT),
            (new TextField('AUDIENCE_USERS'))
                ->configureNullable(),
            (new IntegerField('RECIPIENTS_EXPECTED'))
                ->configureDefaultValue(0),
            (new IntegerField('DISPATCH_CURSOR'))
                ->configureDefaultValue(0),
            (new IntegerField('ATTEMPTS'))
                ->configureDefaultValue(0),
            (new StringField('LOCK_TOKEN'))
                ->configureSize(32)
                ->configureNullable(),
            (new DatetimeField('LOCKED_UNTIL'))
                ->configureNullable(),
            (new DatetimeField('SENT_AT'))
                ->configureNullable(),
            (new TextField('ERROR'))
                ->configureNullable(),
            (new BooleanField('NOTIFY_AUTHOR'))
                ->configureValues('N', 'Y')
                ->configureDefaultValue('N'),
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
