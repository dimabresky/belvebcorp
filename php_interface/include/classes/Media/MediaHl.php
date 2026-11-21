<?php

namespace Belveb\Media;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;

/**
 * Id of the BelvebMediaFile highload, cached for an hour. The table name is the lookup key.
 */
final class MediaHl
{
    public static function id(): int
    {
        $cache = Cache::createInstance();
        $dir = '/belveb/media';
        if ($cache->initCache(3600, 'hl_id', $dir)) {
            return (int) $cache->getVars();
        }

        if (!Loader::includeModule('highloadblock')) {
            return 0;
        }

        $row = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => MediaFileRepository::tableName()],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        $id = is_array($row) ? (int) $row['ID'] : 0;
        if ($id <= 0) {
            return 0;
        }

        if ($cache->startDataCache()) {
            $cache->endDataCache($id);
        }

        return $id;
    }
}
