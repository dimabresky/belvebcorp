<?php

namespace Belveb\Media;

use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * Iblock property that opens the gallery uploader. The stored value is media/<element id>.
 */
final class GalleryPropertyType
{
    private static bool $included = false;

    /**
     * @return array<string, mixed>
     */
    public static function getUserTypeDescription(): array
    {
        return [
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'belveb_media_gallery',
            'DESCRIPTION' => (string) Loc::getMessage('BELVEB_MEDIA_PROP_DESCRIPTION'),
            'GetPropertyFieldHtml' => [self::class, 'getPropertyFieldHtml'],
            'GetPublicEditHTML' => [self::class, 'getPropertyFieldHtml'],
            'GetAdminListViewHTML' => [self::class, 'getAdminListViewHtml'],
            'GetPublicViewHTML' => [self::class, 'getAdminListViewHtml'],
            'ConvertToDB' => [self::class, 'convertToDb'],
            'GetSettingsHTML' => [self::class, 'getSettingsHtml'],
        ];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     * @param array<string, mixed> $controlName
     */
    public static function getPropertyFieldHtml(array $property, array $value, array $controlName): string
    {
        if ((int) ($property['IBLOCK_ID'] ?? 0) !== MediaIblock::id()) {
            return (string) Loc::getMessage('BELVEB_MEDIA_PROP_WRONG_IBLOCK');
        }

        $request = Application::getInstance()->getContext()->getRequest();
        $elementId = (string) $request->get('action') === 'copy' ? 0 : (int) $request->get('ID');
        if ($elementId <= 0) {
            return '<button type="button" class="adm-btn" disabled="disabled">'
                . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_MEDIA_PROP_EDIT'))
                . '</button> <span>'
                . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_MEDIA_PROP_SAVE_FIRST'))
                . '</span>';
        }

        $counts = self::counters($elementId);
        $summary = htmlspecialcharsbx(self::summary($counts[0], $counts[1]));
        if (!MediaAccess::canEdit($elementId)) {
            return '<span>' . $summary . '</span>';
        }

        $name = (string) ($controlName['VALUE'] ?? '');
        $html = '<span>' . $summary . '</span> '
            . '<button type="button" class="adm-btn" onclick="BX.BelvebMediaUploader&amp;&amp;BX.BelvebMediaUploader.open()">'
            . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_MEDIA_PROP_EDIT'))
            . '</button>'
            . '<input type="hidden" name="' . htmlspecialcharsbx($name) . '" value="media/' . $elementId . '">';
        if (!self::$included) {
            self::$included = true;
            global $APPLICATION;
            ob_start();
            $APPLICATION->IncludeComponent('belveb:media.uploader', '', [
                'ELEMENT_ID' => $elementId,
            ]);
            $html .= ob_get_clean();
        }

        return $html;
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     */
    public static function getAdminListViewHtml(array $property, array $value): string
    {
        $raw = (string) ($value['VALUE'] ?? '');
        if (preg_match('/^media\/(\d+)$/', $raw, $match) !== 1) {
            return '';
        }
        $counts = self::counters((int) $match[1]);

        return htmlspecialcharsbx((string) Loc::getMessage('BELVEB_MEDIA_PROP_PHOTOS', [
            '#COUNT#' => $counts[0],
        ]));
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     * @return array{VALUE: string, DESCRIPTION: string}
     */
    public static function convertToDb(array $property, array $value): array
    {
        $raw = (string) ($value['VALUE'] ?? '');
        if (preg_match('/^media\/(\d+)$/', $raw) !== 1) {
            $raw = '';
        }

        return ['VALUE' => $raw, 'DESCRIPTION' => ''];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $controlName
     * @param array<string, mixed> $propertyFields
     */
    public static function getSettingsHtml(array $property, array $controlName, array &$propertyFields): string
    {
        $propertyFields = [
            'HIDE' => ['ROW_COUNT', 'COL_COUNT', 'MULTIPLE', 'MULTIPLE_CNT', 'WITH_DESCRIPTION', 'DEFAULT_VALUE', 'FILTRABLE', 'SEARCHABLE'],
            'SET' => ['MULTIPLE' => 'N'],
        ];

        return '';
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function counters(int $elementId): array
    {
        $photos = 0;
        $bytes = 0;
        $photo = \CIBlockElement::GetProperty(MediaIblock::id(), $elementId, [], ['CODE' => 'FILES_COUNT_PHOTO'])->Fetch();
        $size = \CIBlockElement::GetProperty(MediaIblock::id(), $elementId, [], ['CODE' => 'FILES_SIZE'])->Fetch();
        if (is_array($photo)) {
            $photos = (int) $photo['VALUE'];
        }
        if (is_array($size)) {
            $bytes = (int) $size['VALUE'];
        }

        return [$photos, $bytes];
    }

    private static function summary(int $photos, int $bytes): string
    {
        return (string) Loc::getMessage('BELVEB_MEDIA_PROP_SUMMARY', [
            '#COUNT#' => $photos,
            '#SIZE#' => self::size($bytes),
        ]);
    }

    private static function size(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' ' . (string) Loc::getMessage('BELVEB_MEDIA_PROP_BYTES');
        }
        $units = [
            (string) Loc::getMessage('BELVEB_MEDIA_PROP_KB'),
            (string) Loc::getMessage('BELVEB_MEDIA_PROP_MB'),
            (string) Loc::getMessage('BELVEB_MEDIA_PROP_GB'),
        ];
        $value = $bytes / 1024;
        $unit = $units[0];
        foreach ($units as $name) {
            $unit = $name;
            if ($value < 1024) {
                break;
            }
            $value /= 1024;
        }

        return str_replace('.', ',', (string) round($value, 1)) . ' ' . $unit;
    }
}
