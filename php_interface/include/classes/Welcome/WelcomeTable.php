<?php

namespace Belveb\Welcome;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DateField;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\TextField;

/**
 * Highload belveb_welcome. One row is one author, one newcomer, one start date.
 */
class WelcomeTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_welcome';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new IntegerField('UF_FROM'))
                ->configureRequired(true),
            (new IntegerField('UF_TO'))
                ->configureRequired(true),
            (new DateField('UF_START_DATE'))
                ->configureRequired(true),
            (new TextField('UF_MESSAGE'))
                ->configureRequired(true),
            (new DatetimeField('UF_CREATED'))
                ->configureRequired(true),
        ];
    }
}
