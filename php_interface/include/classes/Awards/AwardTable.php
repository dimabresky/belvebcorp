<?php

namespace Belveb\Awards;

use Bitrix\Iblock\ElementTable;
use Bitrix\Main\Loader;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DateField;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;
use Bitrix\Main\ORM\Query\Join;
use Bitrix\Main\UserTable;

class AwardTable extends DataManager
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_UNPUBLISHED = 'unpublished';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_UNPUBLISHED,
    ];

    public const TRANSITIONS = [
        self::STATUS_DRAFT => [self::STATUS_PUBLISHED],
        self::STATUS_PUBLISHED => [self::STATUS_UNPUBLISHED],
        self::STATUS_UNPUBLISHED => [self::STATUS_PUBLISHED],
    ];

    public const ORDER = [
        'AWARDED_AT' => 'DESC',
        'SNAP_FULL_NAME' => 'ASC',
        'ID' => 'DESC',
    ];

    public static function getTableName(): string
    {
        return 'belveb_award';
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
            (new IntegerField('TYPE_ID'))
                ->configureRequired(true),
            (new IntegerField('USER_ID'))
                ->configureRequired(true),
            (new DateField('AWARDED_AT'))
                ->configureRequired(true),
            (new IntegerField('AWARD_YEAR'))
                ->configureRequired(true)
                ->configureSize(2),
            (new StringField('STATUS'))
                ->configureRequired(true)
                ->configureSize(16)
                ->configureDefaultValue(self::STATUS_DRAFT),
            (new DatetimeField('PUBLISHED_AT'))
                ->configureNullable(),
            (new IntegerField('PUBLISHED_BY'))
                ->configureNullable(),
            (new DatetimeField('UNPUBLISHED_AT'))
                ->configureNullable(),
            (new TextField('REASON'))
                ->configureNullable(),
            (new StringField('BADGE_TEXT'))
                ->configureSize(128)
                ->configureNullable(),
            (new StringField('SNAP_FULL_NAME'))
                ->configureRequired(true)
                ->configureSize(255),
            (new StringField('SNAP_POSITION'))
                ->configureSize(255)
                ->configureDefaultValue(''),
            (new StringField('SNAP_DEPARTMENT'))
                ->configureSize(255)
                ->configureDefaultValue(''),
            (new StringField('SNAP_TAB_NUMBER'))
                ->configureSize(32)
                ->configureDefaultValue(''),
            (new IntegerField('PHOTO_ID'))
                ->configureNullable(),
            (new IntegerField('SCAN_ID'))
                ->configureNullable(),
            (new StringField('BATCH_ID'))
                ->configureSize(32)
                ->configureNullable(),
            (new DatetimeField('CREATED_AT'))
                ->configureRequired(true),
            (new IntegerField('CREATED_BY'))
                ->configureNullable(),
            (new DatetimeField('UPDATED_AT'))
                ->configureNullable(),
            (new IntegerField('UPDATED_BY'))
                ->configureNullable(),
            (new Reference(
                'TYPE',
                ElementTable::class,
                Join::on('this.TYPE_ID', 'ref.ID')
            ))->configureJoinType(Join::TYPE_INNER),
            new Reference(
                'USER',
                UserTable::class,
                Join::on('this.USER_ID', 'ref.ID')
            ),
        ];
    }
}
