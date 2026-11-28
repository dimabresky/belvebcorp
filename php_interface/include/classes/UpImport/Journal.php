<?php

namespace Belveb\UpImport;

/**
 * File-based journal for UP import runs.
 * Logs import events, row-level errors, and maintains rotation.
 * NO personal data (names, birthdates, phones, addresses) in journal.
 */
final class Journal
{
    private const DEFAULT_LOG_DIR = '/home/bitrix/www/upload/up/logs';
    private const DEFAULT_RETENTION_DAYS = 30;

    /**
     * Log levels.
     */
    private const LEVEL_INFO = 'INFO';
    private const LEVEL_WARN = 'WARN';
    private const LEVEL_ERROR = 'ERROR';

    /**
     * Log import start.
     *
     * @param string $file Filename
     * @param string $type File type (full|incr|absence|chief)
     * @param bool $dryRun Whether this is a dry-run
     */
    public static function logStart(string $file, string $type, bool $dryRun = false): void
    {
        $mode = $dryRun ? '[DRY-RUN]' : '';
        self::write(
            self::LEVEL_INFO,
            sprintf('%s Import started: %s (type: %s)', $mode, $file, $type),
            $file,
            $dryRun
        );
    }

    /**
     * Log import completion.
     *
     * @param array<string, mixed> $summary Import summary
     * @param bool $dryRun Whether this is a dry-run
     */
    public static function logComplete(array $summary, bool $dryRun = false): void
    {
        $file = $summary['file'] ?? 'unknown';
        $type = $summary['type'] ?? 'unknown';
        $counters = $summary['report']['counters'] ?? [];
        $errors = $summary['report']['errors'] ?? [];

        $created = $counters['created'] ?? 0;
        $updated = $counters['updated'] ?? 0;
        $deactivated = $counters['deactivated'] ?? 0;
        $skipped = $counters['skipped'] ?? 0;
        $failed = $counters['failed'] ?? 0;

        $hasErrors = $failed > 0 || !empty($errors);
        $success = !$hasErrors && empty($summary['error']);
        $status = $success ? 'success' : ($hasErrors ? 'success_with_errors' : 'failed');

        $mode = $dryRun ? '[DRY-RUN]' : '';
        $level = $success ? self::LEVEL_INFO : self::LEVEL_WARN;

        self::write(
            $level,
            sprintf(
                '%s Import completed: %s (type: %s) | Status: %s | Created: %d | Updated: %d | Deactivated: %d | Skipped: %d | Failed: %d',
                $mode,
                $file,
                $type,
                $status,
                $created,
                $updated,
                $deactivated,
                $skipped,
                $failed
            ),
            $file,
            $dryRun
        );

        // Log file-level error if present
        if (!empty($summary['error'])) {
            self::logFileError($file, $summary['error'], $dryRun);
        }

        // Log row-level errors
        foreach ($errors as $error) {
            $tabNum = $error['tab'] ?? '';
            $errorCode = $error['error'] ?? 'unknown';
            self::logRowError($file, $tabNum, $errorCode, $dryRun);
        }
    }

    /**
     * Log file-level error (exception during file processing).
     *
     * @param string $file Filename
     * @param string $error Error message (without PII)
     * @param bool $dryRun Whether this is a dry-run
     */
    public static function logFileError(string $file, string $error, bool $dryRun = false): void
    {
        $mode = $dryRun ? '[DRY-RUN]' : '';
        self::write(
            self::LEVEL_ERROR,
            sprintf('%s File error: %s | Reason: %s', $mode, $file, $error),
            $file,
            $dryRun
        );
    }

    /**
     * Log row-level error.
     *
     * @param string $file Filename
     * @param string $tabNum Tab number (empty string if unavailable)
     * @param string $errorCode Error code (may contain data like "unknown_department:12345")
     * @param bool $dryRun Whether this is a dry-run
     */
    public static function logRowError(string $file, string $tabNum, string $errorCode, bool $dryRun = false): void
    {
        $parts = explode(':', $errorCode, 2);
        $baseCode = $parts[0];
        $extraData = $parts[1] ?? '';

        $reason = self::errorReason($baseCode);
        $tab = $tabNum !== '' ? "TabNum: {$tabNum}" : 'TabNum: (empty)';
        $mode = $dryRun ? '[DRY-RUN]' : '';

        $message = sprintf('%s Row error: %s | %s | Code: %s | Reason: %s', $mode, $file, $tab, $baseCode, $reason);
        if ($extraData !== '' && ($baseCode === 'unknown_department' || $baseCode === 'dismissed_new')) {
            $message .= sprintf(' | IndexZP: %s', $extraData);
        }

        self::write(
            self::LEVEL_WARN,
            $message,
            $file,
            $dryRun
        );
    }

    /**
     * Log exception at row level (non-fatal, import continues).
     *
     * @param string $file Filename
     * @param string $tabNum Tab number
     * @param \Throwable $e Exception
     * @param bool $dryRun Whether this is a dry-run
     */
    public static function logRowException(string $file, string $tabNum, \Throwable $e, bool $dryRun = false): void
    {
        $message = self::sanitizeException($e);
        $tab = $tabNum !== '' ? "TabNum: {$tabNum}" : 'TabNum: (unknown)';
        $mode = $dryRun ? '[DRY-RUN]' : '';

        self::write(
            self::LEVEL_ERROR,
            sprintf('%s Row exception: %s | %s | %s', $mode, $file, $tab, $message),
            $file,
            $dryRun
        );
    }

    /**
     * Log exception at file level (fatal, file processing stops).
     *
     * @param string $file Filename
     * @param \Throwable $e Exception
     * @param bool $dryRun Whether this is a dry-run
     */
    public static function logFileException(string $file, \Throwable $e, bool $dryRun = false): void
    {
        $message = self::sanitizeException($e);
        $mode = $dryRun ? '[DRY-RUN]' : '';

        self::write(
            self::LEVEL_ERROR,
            sprintf('%s File exception: %s | %s', $mode, $file, $message),
            $file,
            $dryRun
        );
    }

    /**
     * Write a log entry to file.
     *
     * @param string $level Log level (INFO|WARN|ERROR)
     * @param string $message Log message
     * @param string $file Source filename (for context)
     * @param bool $dryRun Whether this is a dry-run
     */
    public static function write(string $level, string $message, string $file = '', bool $dryRun = false): void
    {
        $logDir = self::getLogDir();

        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $date = date('Y-m-d');
        $suffix = $dryRun ? '_dryrun' : '';
        $logFile = $logDir . '/import_' . $date . $suffix . '.log';

        $line = sprintf("[%s] [%s] %s\n", $timestamp, $level, $message);

        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);

        self::rotate($logDir);
    }

    /**
     * Rotate old log files (keep last N days).
     */
    private static function rotate(string $logDir): void
    {
        $days = self::getRetentionDays();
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
     * @param int $days Number of days to retrieve
     * @param bool $dryRun Whether to read dry-run logs
     * @return list<string>
     */
    public static function recent(int $days = 7, bool $dryRun = false): array
    {
        $logDir = self::getLogDir();

        if (!is_dir($logDir)) {
            return [];
        }

        $lines = [];
        $suffix = $dryRun ? '_dryrun' : '';

        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', time() - ($i * 86400));
            $logFile = $logDir . '/import_' . $date . $suffix . '.log';

            if (is_file($logFile)) {
                $content = file_get_contents($logFile);
                if ($content !== false) {
                    $lines = array_merge($lines, explode("\n", trim($content)));
                }
            }
        }

        return array_filter($lines);
    }

    /**
     * Get log directory path from constants or default.
     */
    private static function getLogDir(): string
    {
        $dir = defined('BELVEB_UP_LOG_DIR') && BELVEB_UP_LOG_DIR !== ''
            ? BELVEB_UP_LOG_DIR
            : self::DEFAULT_LOG_DIR;

        return rtrim($dir, '/');
    }

    /**
     * Get log retention days from constants or default.
     */
    private static function getRetentionDays(): int
    {
        $days = defined('BELVEB_UP_LOG_RETENTION_DAYS') && BELVEB_UP_LOG_RETENTION_DAYS !== ''
            ? (int) BELVEB_UP_LOG_RETENTION_DAYS
            : self::DEFAULT_RETENTION_DAYS;

        return max(1, $days);
    }

    /**
     * Map error code to human-readable reason.
     */
    private static function errorReason(string $code): string
    {
        $reasons = [
            'empty_tab' => 'Empty tab number after normalization',
            'empty_fio' => 'Empty FIO (last name, first name, middle name all empty)',
            'dup_tab' => 'Duplicate tab number in this file (first occurrence was processed)',
            'duplicate_in_db' => 'Multiple users with this tab number already exist in DB',
            'dismissed_new' => 'New employee row is already dismissed (Image=Y or DTEOUT in the past); user was not created',
            'admin_deactivated' => 'User was manually deactivated by admin, not reactivating',
            'unknown_department' => 'Department not found in map or iblock 18',
            'save' => 'Failed to save user record',
            'user' => 'User-related error',
            'dates' => 'Invalid date values',
            'type' => 'Invalid absence type or mapping failed',
            'empty_type' => 'Absence type (NameDayOff) is empty',
            'invalid_dates' => 'Absence date parsing failed or end < start',
            'exception' => 'Unexpected exception during row processing',
        ];

        return $reasons[$code] ?? 'Unknown error';
    }

    /**
     * Sanitize exception message (remove any potential PII).
     *
     * @param \Throwable $e Exception
     * @return string Sanitized message
     */
    private static function sanitizeException(\Throwable $e): string
    {
        $message = $e->getMessage();
        $class = get_class($e);

        // Remove file paths that might contain usernames
        $message = preg_replace('#/home/[^/]+/#', '/home/***/', $message);

        // Remove quoted strings that might contain names/data
        $message = preg_replace('#"[^"]{3,}"#', '"***"', $message);

        return sprintf('%s: %s', $class, $message);
    }
}
