<?php

namespace Belveb\Media;

use Bitrix\Main\FileTable;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Query\Join;

/**
 * Highload b_hl_belveb_media_file. Rows are written by MediaFileRepository.
 * b_file rows are removed only by MediaStorage::deleteItem(), which then deletes the row.
 */
class MediaFileTable extends DataManager
{
    public const STATUS_PROCESSING = 'processing';

    public const STATUS_READY = 'ready';

    public const STATUS_ERROR = 'error';

    public static function getTableName(): string
    {
        return 'b_hl_belveb_media_file';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new IntegerField('UF_ALBUM_ID'))
                ->configureRequired(true),
            (new IntegerField('UF_FILE_ID'))
                ->configureRequired(true),
            (new StringField('UF_STATUS'))
                ->configureRequired(true)
                ->configureSize(16)
                ->configureDefaultValue(self::STATUS_PROCESSING),
            (new StringField('UF_ERROR'))
                ->configureSize(64),
            (new IntegerField('UF_SORT'))
                ->configureRequired(true),
            (new StringField('UF_TITLE'))
                ->configureRequired(true)
                ->configureSize(255),
            (new StringField('UF_ORIGINAL_NAME'))
                ->configureRequired(true)
                ->configureSize(255),
            (new StringField('UF_MIME'))
                ->configureRequired(true)
                ->configureSize(64),
            (new IntegerField('UF_SIZE'))
                ->configureRequired(true),
            (new IntegerField('UF_WIDTH'))
                ->configureRequired(true),
            (new IntegerField('UF_HEIGHT'))
                ->configureRequired(true),
            new IntegerField('UF_ORIG_WIDTH'),
            new IntegerField('UF_ORIG_HEIGHT'),
            new IntegerField('UF_PREVIEW_ID'),
            new IntegerField('UF_LARGE_ID'),
            (new StringField('UF_HASH'))
                ->configureRequired(true)
                ->configureSize(40),
            (new StringField('UF_JOB_ID'))
                ->configureSize(32),
            (new DatetimeField('UF_CREATED_AT'))
                ->configureRequired(true),
            new DatetimeField('UF_UPDATED_AT'),
            new IntegerField('UF_CREATED_BY'),
            (new Reference('FILE', FileTable::class, Join::on('this.UF_FILE_ID', 'ref.ID')))
                ->configureJoinType(Join::TYPE_LEFT),
            (new Reference('PREVIEW', FileTable::class, Join::on('this.UF_PREVIEW_ID', 'ref.ID')))
                ->configureJoinType(Join::TYPE_LEFT),
            (new Reference('LARGE', FileTable::class, Join::on('this.UF_LARGE_ID', 'ref.ID')))
                ->configureJoinType(Join::TYPE_LEFT),
        ];
    }
}
