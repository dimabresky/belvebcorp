<?php

namespace Belveb\Media;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * Read-only number property for FILES_COUNT_PHOTO and FILES_SIZE. Only AlbumCounters writes them.
 * The hidden input echoes the stored value, so saving the element form cannot change it.
 */
final class CounterPropertyType
{
    /**
     * @return array<string, mixed>
     */
    public static function getUserTypeDescription(): array
    {
        return [
            'PROPERTY_TYPE' => 'N',
            'USER_TYPE' => 'belveb_media_counter',
            'DESCRIPTION' => (string) Loc::getMessage('BELVEB_MEDIA_COUNTER_DESCRIPTION'),
            'GetPropertyFieldHtml' => [self::class, 'getPropertyFieldHtml'],
            'GetAdminListViewHTML' => [self::class, 'getAdminListViewHtml'],
        ];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     * @param array<string, mixed> $controlName
     */
    public static function getPropertyFieldHtml(array $property, array $value, array $controlName): string
    {
        $number = (string) (int) ($value['VALUE'] ?? 0);

        return '<span>' . $number . '</span>'
            . '<input type="hidden" name="' . htmlspecialcharsbx((string) ($controlName['VALUE'] ?? '')) . '" value="' . $number . '">';
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     */
    public static function getAdminListViewHtml(array $property, array $value): string
    {
        return (string) (int) ($value['VALUE'] ?? 0);
    }
}
