<?php

namespace Belveb\Booking;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;

/**
 * Highload dictionary belveb_booking_amenity.
 */
class AmenityTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'belveb_booking_amenity';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),
            (new StringField('UF_NAME'))
                ->configureRequired(true),
            (new StringField('UF_XML_ID'))
                ->configureRequired(true),
            new IntegerField('UF_ICON'),
            new IntegerField('UF_SORT'),
        ];
    }
}
