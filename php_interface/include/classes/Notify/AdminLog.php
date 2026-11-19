<?php

namespace Belveb\Notify;

use Bitrix\Main\Web\Json;

final class AdminLog
{
    public static function sent(SendResult $result, Draft $draft): void
    {
        self::write('BELVEB_NOTIFY_SEND', $result->messageId, [
            'type' => $draft->type,
            'title' => mb_substr($draft->title, 0, 255),
            'audience' => $draft->audience->code(),
            'recipients' => $result->recipients,
            'duplicate' => $result->duplicate,
        ]);
    }

    /**
     * @param array<string, mixed> $message
     * @param array{total?: int, read?: int, hidden?: int} $stats
     */
    public static function deleted(array $message, array $stats): void
    {
        self::write('BELVEB_NOTIFY_DELETE', (int) ($message['id'] ?? 0), [
            'type' => (string) ($message['type'] ?? ''),
            'title' => (string) ($message['title'] ?? ''),
            'audience' => (string) ($message['audience'] ?? ''),
            'recipients' => (int) ($stats['total'] ?? $message['recipients'] ?? 0),
            'read' => (int) ($stats['read'] ?? 0),
        ]);
    }

    /**
     * @param array<string, mixed> $description
     */
    private static function write(string $auditType, int $messageId, array $description): void
    {
        try {
            \CEventLog::Add([
                'SEVERITY' => \CEventLog::SEVERITY_INFO,
                'AUDIT_TYPE_ID' => $auditType,
                'MODULE_ID' => 'main',
                'ITEM_ID' => (string) $messageId,
                'DESCRIPTION' => Json::encode($description),
            ]);
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.notify');
        }
    }
}
