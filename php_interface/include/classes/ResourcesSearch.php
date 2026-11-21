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

    /**
     * Same cap as news.list on the resources page.
     * Counts and search stay inside this slice.
     */
    public const PAGE_LIMIT = 200;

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

        $pageIds = self::pageIds((int) $iblock['ID']);
        if ($pageIds === []) {
            return [];
        }

        $rows = ElementTable::getList([
            'filter' => [
                '=IBLOCK_ID' => (int) $iblock['ID'],
                '=ACTIVE' => 'Y',
                '@ID' => $pageIds,
                [
                    'LOGIC' => 'OR',
                    '%NAME' => $query,
                    '%PREVIEW_TEXT' => $query,
                ],
            ],
            'select' => ['ID'],
            'limit' => count($pageIds),
        ]);

        $ids = [];
        while ($row = $rows->fetch()) {
            $ids[] = (int) $row['ID'];
        }

        return $ids;
    }

    /**
     * Active elements the resources page renders: same order, limit and read check as news.list.
     *
     * @return list<int>
     */
    private static function pageIds(int $iblockId): array
    {
        $rows = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            [
                'IBLOCK_ID' => $iblockId,
                'IBLOCK_LID' => SITE_ID,
                'ACTIVE' => 'Y',
                'CHECK_PERMISSIONS' => 'Y',
            ],
            false,
            ['nTopCount' => self::PAGE_LIMIT],
            ['ID']
        );

        $ids = [];
        while ($row = $rows->Fetch()) {
            $id = (int) $row['ID'];
            if ($id > 0) {
                $ids[] = $id;
            }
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
