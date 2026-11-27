<?php

namespace Belveb\UpImport;

final class Journal
{
    private const LOG_DIR = '/home/bitrix/www/upload/up/logs';

    /**
     * Log import run to file journal.
     *
     * @param array<string, mixed> $summary
     */
    public static function log(array $summary): void
    {
        $logDir = defined('BELVEB_UP_LOG_DIR') ? BELVEB_UP_LOG_DIR : self::LOG_DIR;

        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $date = date('Y-m-d');
        $logFile = $logDir . '/import_' . $date . '.log';

        $entry = [
            'timestamp' => $timestamp,
            'type' => $summary['type'] ?? 'unknown',
            'file' => $summary['file'] ?? 'unknown',
            'success' => $summary['success'] ?? false,
            'created' => $summary['report']['counters']['created'] ?? 0,
            'updated' => $summary['report']['counters']['updated'] ?? 0,
            'skipped' => $summary['report']['counters']['skipped'] ?? 0,
            'failed' => $summary['report']['counters']['failed'] ?? 0,
            'error' => $summary['error'] ?? '',
        ];

        $line = sprintf(
            "[%s] %s | Type: %s | Success: %s | Created: %d | Updated: %d | Skipped: %d | Failed: %d",
            $entry['timestamp'],
            $entry['file'],
            $entry['type'],
            $entry['success'] ? 'YES' : 'NO',
            $entry['created'],
            $entry['updated'],
            $entry['skipped'],
            $entry['failed']
        );

        if ($entry['error'] !== '') {
            $line .= ' | Error: ' . $entry['error'];
        }

        $line .= "\n";

        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);

        self::rotate($logDir);
    }

    /**
     * Rotate old log files (keep last 30 days).
     */
    private static function rotate(string $logDir): void
    {
        $days = defined('BELVEB_UP_LOG_RETENTION_DAYS') ? (int) BELVEB_UP_LOG_RETENTION_DAYS : 30;
        if ($days < 1) {
            $days = 30;
        }

        $threshold = time() - ($days * 86400);

        $files = glob($logDir . '/import_*.log');
        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            if (is_file($file) && filemtime($file) < $threshold) {
                @unlink($file);
            }
        }
    }

    /**
     * Get recent log entries (last N days).
     *
     * @return list<string>
     */
    public static function recent(int $days = 7): array
    {
        $logDir = defined('BELVEB_UP_LOG_DIR') ? BELVEB_UP_LOG_DIR : self::LOG_DIR;

        if (!is_dir($logDir)) {
            return [];
        }

        $lines = [];
        $start = date('Y-m-d', time() - ($days * 86400));

        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', time() - ($i * 86400));
            $logFile = $logDir . '/import_' . $date . '.log';

            if (is_file($logFile)) {
                $content = file_get_contents($logFile);
                if ($content !== false) {
                    $lines = array_merge($lines, explode("\n", trim($content)));
                }
            }
        }

        return array_filter($lines);
    }
}
