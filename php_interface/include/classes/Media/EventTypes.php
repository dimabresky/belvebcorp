<?php

namespace Belveb\Media;

/**
 * Event types of the media library. The album list property EVENT_TYPE and the section
 * field UF_EVENT_TYPE are two independent dictionaries; XML_ID (or the lower-cased VALUE)
 * is the shared key.
 */
final class EventTypes
{
    /** @var array{property: array<int, array{key: string, label: string}>, section: array<int, array{key: string, label: string}>}|null */
    private static ?array $maps = null;

    /**
     * Album property EVENT_TYPE values for the list filter. Section UF_EVENT_TYPE is not mixed in.
     *
     * @return list<array{key: string, label: string}>
     */
    public static function all(): array
    {
        $result = [];
        foreach (self::maps()['property'] as $item) {
            $result[$item['key']] ??= $item;
        }

        return array_values($result);
    }

    /**
     * @return array{key: string, label: string}|null
     */
    public static function forKey(string $key): ?array
    {
        foreach (self::all() as $item) {
            if ($item['key'] === $key) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return array{key: string, label: string}|null
     */
    public static function forProperty(int $enumId): ?array
    {
        return self::maps()['property'][$enumId] ?? null;
    }

    /**
     * @return array{key: string, label: string}|null
     */
    public static function forSection(int $enumId): ?array
    {
        return self::maps()['section'][$enumId] ?? null;
    }

    public static function key(string $xmlId, string $value): string
    {
        return $xmlId !== '' ? $xmlId : mb_strtolower(trim($value));
    }

    /**
     * @return array{property: array<int, array{key: string, label: string}>, section: array<int, array{key: string, label: string}>}
     */
    private static function maps(): array
    {
        if (self::$maps !== null) {
            return self::$maps;
        }
        self::$maps = ['property' => [], 'section' => []];
        $iblockId = MediaIblock::id();
        if ($iblockId <= 0 || !\Bitrix\Main\Loader::includeModule('iblock')) {
            return self::$maps;
        }

        $rows = \CIBlockPropertyEnum::GetList(
            ['SORT' => 'ASC', 'VALUE' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'CODE' => 'EVENT_TYPE']
        );
        while ($row = $rows->Fetch()) {
            self::$maps['property'][(int) $row['ID']] = self::item((string) $row['XML_ID'], (string) $row['VALUE']);
        }

        $field = \CUserTypeEntity::GetList([], [
            'ENTITY_ID' => 'IBLOCK_' . $iblockId . '_SECTION',
            'FIELD_NAME' => 'UF_EVENT_TYPE',
        ])->Fetch();
        if (is_array($field)) {
            $rows = \CUserFieldEnum::GetList(['SORT' => 'ASC', 'VALUE' => 'ASC'], ['USER_FIELD_ID' => (int) $field['ID']]);
            while ($row = $rows->Fetch()) {
                self::$maps['section'][(int) $row['ID']] = self::item((string) $row['XML_ID'], (string) $row['VALUE']);
            }
        }

        return self::$maps;
    }

    /**
     * @return array{key: string, label: string}
     */
    private static function item(string $xmlId, string $value): array
    {
        return ['key' => self::key($xmlId, $value), 'label' => $value];
    }
}
