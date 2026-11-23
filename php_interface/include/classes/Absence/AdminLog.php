<?php

namespace Belveb\Absence;

use Bitrix\Main\Web\Json;

final class AdminLog
{
    /**
     * @param list<string> $changed
     */
    public static function add(string $auditType, int $id, int $userId, int $actorId, array $changed = []): void
    {
        try {
            \CEventLog::Add([
                'SEVERITY' => \CEventLog::SEVERITY_INFO,
                'AUDIT_TYPE_ID' => $auditType,
                'MODULE_ID' => 'main',
                'ITEM_ID' => (string) $id,
                'DESCRIPTION' => Json::encode([
                    'id' => $id,
                    'userId' => $userId,
                    'actorId' => $actorId,
                    'changed' => array_values($changed),
                ]),
            ]);
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.absence');
        }
    }
}
