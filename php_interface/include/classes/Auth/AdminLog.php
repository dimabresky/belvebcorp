<?php

namespace Belveb\Auth;

use Bitrix\Main\Web\Json;

final class AdminLog
{
    public static function add(int $actorId): void
    {
        try {
            \CEventLog::Add([
                'SEVERITY' => \CEventLog::SEVERITY_INFO,
                'AUDIT_TYPE_ID' => 'BELVEB_AUTH_SETTINGS',
                'MODULE_ID' => 'main',
                'ITEM_ID' => 'ad',
                'DESCRIPTION' => Json::encode(['userId' => $actorId]),
            ]);
        } catch (\Throwable $exception) {
            \Belveb\UploadLog::write('ad_logs', $exception->getMessage());
        }
    }
}
