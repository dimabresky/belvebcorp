<?php

namespace Belveb\Profile;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;

/**
 * Highload belveb_profile_cover_theme. UF_TYPE stores an enumeration id, not XML_ID.
 * UF_ACTIVE is 0 or 1. UF_IMAGE is a file id.
 */
class CoverThemeTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_profile_cover_theme';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new StringField('UF_NAME'))
                ->configureRequired(true)
                ->configureSize(60),
            (new StringField('UF_CODE'))
                ->configureRequired(true)
                ->configureSize(30),
            (new IntegerField('UF_TYPE'))
                ->configureRequired(true),
            (new StringField('UF_CSS'))
                ->configureSize(255),
            new IntegerField('UF_IMAGE'),
            (new IntegerField('UF_SORT'))
                ->configureDefaultValue(500),
            (new IntegerField('UF_ACTIVE'))
                ->configureDefaultValue(1),
        ];
    }
}
