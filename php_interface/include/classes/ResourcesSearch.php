<?php

namespace Belveb;

use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

/**
 * Finds resource cards by title and preview text.
 */
final class ResourcesSearch
{
    private const IBLOCK_CODE = 'belveb_resources';

    private const QUERY_LIMIT = 100;

    private const RESULT_LIMIT = 200;

    /**
     * @return list<int>
     */
    public static function findIds(string $query): array
    {
        $query = self::normalize($query);
        if ($query === '' || !Loader::includeModule('iblock')) {
            return [];
        }

        $iblock = IblockTable::getList([
            'filter' => ['=CODE' => self::IBLOCK_CODE],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($iblock)) {
            return [];
        }

        $rows = ElementTable::getList([
            'filter' => [
                '=IBLOCK_ID' => (int) $iblock['ID'],
                '=ACTIVE' => 'Y',
                [
                    'LOGIC' => 'OR',
                    '%NAME' => $query,
                    '%PREVIEW_TEXT' => $query,
                ],
            ],
            'select' => ['ID'],
            'limit' => self::RESULT_LIMIT,
        ]);

        $ids = [];
        while ($row = $rows->fetch()) {
            $ids[] = (int) $row['ID'];
        }

        return $ids;
    }

    public static function normalize(string $query): string
    {
        $query = str_replace(['%', '_'], '', trim($query));
        if (mb_strlen($query) > self::QUERY_LIMIT) {
            $query = mb_substr($query, 0, self::QUERY_LIMIT);
        }

        return $query;
    }
}
