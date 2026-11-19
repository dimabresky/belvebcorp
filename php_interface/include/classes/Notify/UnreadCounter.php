<?php

namespace Belveb\Notify;

use Bitrix\Main\Data\Cache;

final class UnreadCounter
{
    private const DIR = '/belveb/notify/unread';

    private const TTL = 300;

    public static function get(int $userId): int
    {
        if ($userId < 1) {
            return 0;
        }
        NotificationService::requireStorage();

        $cache = Cache::createInstance();
        $id = 'u' . $userId;
        if ($cache->initCache(self::TTL, $id, self::DIR)) {
            return (int) $cache->getVars();
        }
        $cache->startDataCache();
        $count = (int) RecipientTable::getCount(NotificationService::visibleFilter($userId, true));
        $cache->endDataCache($count);

        return $count;
    }

    public static function forget(int $userId): void
    {
        if ($userId < 1) {
            return;
        }
        Cache::createInstance()->clean('u' . $userId, self::DIR);
    }

    public static function forgetAll(): void
    {
        Cache::createInstance()->cleanDir(self::DIR);
    }
}
