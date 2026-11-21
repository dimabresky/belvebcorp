<?php

namespace Belveb\Canteen;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * One multiple value is a single dish. The editor sees separate text inputs.
 */
final class DishPropertyType
{
    /**
     * @return array<string, mixed>
     */
    public static function getUserTypeDescription(): array
    {
        return [
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'belveb_canteen_dish',
            'DESCRIPTION' => self::phrase('BELVEB_CANTEEN_DISH_TYPE', 'Блюдо столовой'),
            'GetPropertyFieldHtml' => [self::class, 'getPropertyFieldHtml'],
            'GetPublicEditHTML' => [self::class, 'getPropertyFieldHtml'],
            'GetAdminListViewHTML' => [self::class, 'getAdminListViewHtml'],
            'ConvertToDB' => [self::class, 'convertToDb'],
            'ConvertFromDB' => [self::class, 'convertFromDb'],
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
        $dish = self::dish($value['VALUE'] ?? '');
        $base = (string) ($controlName['VALUE'] ?? '');
        $fields = [
            'category' => [self::phrase('BELVEB_CANTEEN_DISH_CATEGORY', 'Категория'), 18],
            'name' => [self::phrase('BELVEB_CANTEEN_DISH_NAME', 'Название'), 28],
            'composition' => [self::phrase('BELVEB_CANTEEN_DISH_COMPOSITION', 'Состав'), 36],
            'weight' => [self::phrase('BELVEB_CANTEEN_DISH_WEIGHT', 'Вес'), 10],
            'price' => [self::phrase('BELVEB_CANTEEN_DISH_PRICE', 'Цена'), 8],
        ];
        $html = '<div style="display:flex;flex-wrap:wrap;gap:8px 12px;max-width:920px">';
        foreach ($fields as $key => [$label, $size]) {
            $html .= '<label style="display:flex;flex-direction:column;gap:2px;color:#535c69">'
                . htmlspecialcharsbx($label)
                . '<input type="text" size="' . $size . '" name="' . htmlspecialcharsbx($base . '[' . $key . ']') . '" value="'
                . htmlspecialcharsbx($dish[$key]) . '">'
                . '</label>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     */
    public static function getAdminListViewHtml(array $property, array $value): string
    {
        $dish = self::dish($value['VALUE'] ?? '');
        if ($dish['name'] === '') {
            return '';
        }
        $text = $dish['name'];
        if ($dish['price'] !== '') {
            $text .= ', ' . $dish['price'];
        }

        return htmlspecialcharsbx($text);
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     * @return array{VALUE: string, DESCRIPTION: string}
     */
    public static function convertToDb(array $property, array $value): array
    {
        $dish = self::dish($value['VALUE'] ?? '');
        if ($dish['name'] === '') {
            return ['VALUE' => '', 'DESCRIPTION' => ''];
        }
        $encoded = json_encode($dish, JSON_UNESCAPED_UNICODE);

        return ['VALUE' => is_string($encoded) ? $encoded : '', 'DESCRIPTION' => ''];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     * @return array<string, mixed>
     */
    public static function convertFromDb(array $property, array $value): array
    {
        $value['VALUE'] = self::dish($value['VALUE'] ?? '');

        return $value;
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $controlName
     * @param array<string, mixed> $propertyFields
     */
    public static function getSettingsHtml(array $property, array $controlName, array &$propertyFields): string
    {
        $propertyFields = [
            'HIDE' => ['ROW_COUNT', 'COL_COUNT', 'MULTIPLE', 'WITH_DESCRIPTION', 'DEFAULT_VALUE'],
            'SET' => ['MULTIPLE' => 'Y', 'WITH_DESCRIPTION' => 'N'],
        ];

        return '';
    }

    /**
     * @return array{category: string, name: string, composition: string, weight: string, price: string}
     */
    private static function dish(mixed $value): array
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : ['name' => $value];
        }
        if (!is_array($value)) {
            $value = [];
        }
        $price = str_replace(',', '.', self::clip((string) ($value['price'] ?? ''), 12));
        if ($price !== '' && preg_match('/^\d{1,6}(\.\d{1,2})?$/', $price)) {
            $price = number_format((float) $price, 2, '.', '');
        }

        return [
            'category' => self::clip((string) ($value['category'] ?? ''), 40),
            'name' => self::clip((string) ($value['name'] ?? ''), 120),
            'composition' => self::clip((string) ($value['composition'] ?? ''), 300),
            'weight' => self::clip((string) ($value['weight'] ?? ''), 20),
            'price' => $price,
        ];
    }

    private static function clip(string $value, int $limit): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return mb_substr($value, 0, $limit);
    }

    private static function phrase(string $code, string $fallback): string
    {
        $message = (string) Loc::getMessage($code);

        return $message !== '' ? $message : $fallback;
    }
}
