<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Web\Json;

final class AdminLog
{
    /**
     * A journal failure does not undo the action. Comment and HR note text stay out of the log.
     *
     * @param array<string, mixed> $extra
     */
    public static function add(string $auditType, int $itemId, array $extra): void
    {
        try {
            \CEventLog::Add([
                'SEVERITY' => \CEventLog::SEVERITY_INFO,
                'AUDIT_TYPE_ID' => $auditType,
                'MODULE_ID' => 'main',
                'ITEM_ID' => (string) $itemId,
                'DESCRIPTION' => Json::encode($extra),
            ]);
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
        }
    }
}
