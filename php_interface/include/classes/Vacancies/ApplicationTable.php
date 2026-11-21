<?php

namespace Belveb\Vacancies;

use Bitrix\Iblock\ElementTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;
use Bitrix\Main\ORM\Query\Join;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);

class ApplicationTable extends DataManager
{
    public const STATUS_NEW = 'new';

    public const STATUS_VIEWED = 'viewed';

    public const STATUS_INVITED = 'invited';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_NEW,
        self::STATUS_VIEWED,
        self::STATUS_INVITED,
        self::STATUS_REJECTED,
    ];

    public const TRANSITIONS = [
        self::STATUS_NEW => [self::STATUS_VIEWED, self::STATUS_INVITED, self::STATUS_REJECTED],
        self::STATUS_VIEWED => [self::STATUS_INVITED, self::STATUS_REJECTED],
        self::STATUS_INVITED => [self::STATUS_VIEWED, self::STATUS_REJECTED],
        self::STATUS_REJECTED => [self::STATUS_VIEWED, self::STATUS_INVITED],
    ];

    public const MAIL_PENDING = 'pending';

    public const MAIL_QUEUED = 'queued';

    public const MAIL_FAILED = 'failed';

    public const MAIL_SKIPPED = 'skipped';

    public const COMMENT_MAX = 2000;

    public const CONSENT_VERSION = '2026-11';

    public const ORDER = [
        'CREATED_AT' => 'DESC',
        'ID' => 'DESC',
    ];

    public static function getTableName(): string
    {
        return 'belveb_vacancy_application';
    }

    public static function getMap(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new \RuntimeException('Module iblock is required');
        }

        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new IntegerField('VACANCY_ID'))
                ->configureRequired(true),
            (new IntegerField('USER_ID'))
                ->configureRequired(true),
            (new IntegerField('RESPONSIBLE_ID'))
                ->configureNullable(),
            (new StringField('STATUS'))
                ->configureRequired(true)
                ->configureSize(16)
                ->configureDefaultValue(self::STATUS_NEW),
            (new StringField('SNAP_VACANCY_NAME'))
                ->configureRequired(true)
                ->configureSize(255),
            (new StringField('SNAP_FULL_NAME'))
                ->configureRequired(true)
                ->configureSize(255),
            (new StringField('SNAP_PHONE'))
                ->configureSize(64)
                ->configureDefaultValue(''),
            (new StringField('SNAP_EMAIL'))
                ->configureSize(255)
                ->configureDefaultValue(''),
            (new StringField('SNAP_POSITION'))
                ->configureSize(255)
                ->configureDefaultValue(''),
            (new StringField('SNAP_DEPARTMENT'))
                ->configureSize(255)
                ->configureDefaultValue(''),
            (new TextField('COMMENT'))
                ->configureNullable(),
            (new IntegerField('RESUME_FILE_ID'))
                ->configureNullable(),
            (new DatetimeField('CONSENT_AT'))
                ->configureRequired(true),
            (new StringField('CONSENT_VERSION'))
                ->configureSize(32)
                ->configureDefaultValue(''),
            (new StringField('MAIL_STATUS'))
                ->configureSize(16)
                ->configureDefaultValue(self::MAIL_PENDING),
            (new TextField('HR_NOTE'))
                ->configureNullable(),
            (new DatetimeField('VIEWED_AT'))
                ->configureNullable(),
            (new DatetimeField('CREATED_AT'))
                ->configureRequired(true),
            (new DatetimeField('UPDATED_AT'))
                ->configureNullable(),
            (new IntegerField('UPDATED_BY'))
                ->configureNullable(),
            new Reference(
                'VACANCY',
                ElementTable::class,
                Join::on('this.VACANCY_ID', 'ref.ID')
            ),
            new Reference(
                'USER',
                UserTable::class,
                Join::on('this.USER_ID', 'ref.ID')
            ),
        ];
    }
}
