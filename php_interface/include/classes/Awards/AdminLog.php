<?php

namespace Belveb\Awards;

use Bitrix\Main\Type\Date;
use Bitrix\Main\Web\Json;

final class AdminLog
{
    /**
     * @param array<string, mixed> $row
     */
    public static function created(array $row): void
    {
        self::write('BELVEB_AWARDS_CREATE', $row, []);
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string> $changed
     */
    public static function updated(array $row, array $changed): void
    {
        self::write('BELVEB_AWARDS_UPDATE', $row, ['changed' => array_values($changed)]);
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function published(array $row): void
    {
        self::write('BELVEB_AWARDS_PUBLISH', $row, []);
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function unpublished(array $row): void
    {
        self::write('BELVEB_AWARDS_UNPUBLISH', $row, []);
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function deleted(array $row): void
    {
        self::write('BELVEB_AWARDS_DELETE', $row, []);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, string> $before
     * @param array<string, string> $after
     */
    public static function snapshot(array $row, array $before, array $after): void
    {
        self::write('BELVEB_AWARDS_SNAPSHOT', $row, [
            'before' => $before,
            'after' => $after,
        ]);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $extra
     */
    private static function write(string $auditType, array $row, array $extra): void
    {
        $awardedAt = $row['AWARDED_AT'] ?? null;
        $description = array_merge([
            'userId' => (int) ($row['USER_ID'] ?? 0),
            'name' => (string) ($row['SNAP_FULL_NAME'] ?? ''),
            'typeId' => (int) ($row['TYPE_ID'] ?? 0),
            'awardedAt' => $awardedAt instanceof Date ? $awardedAt->format('Y-m-d') : '',
            'status' => (string) ($row['STATUS'] ?? ''),
            'batchId' => (string) ($row['BATCH_ID'] ?? ''),
        ], $extra);
        try {
            \CEventLog::Add([
                'SEVERITY' => \CEventLog::SEVERITY_INFO,
                'AUDIT_TYPE_ID' => $auditType,
                'MODULE_ID' => 'main',
                'ITEM_ID' => (string) (int) ($row['ID'] ?? 0),
                'DESCRIPTION' => Json::encode($description),
            ]);
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.awards');
        }
    }
}
