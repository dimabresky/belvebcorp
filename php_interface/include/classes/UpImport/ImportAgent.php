<?php

namespace Belveb\UpImport;

/**
 * Bitrix agent for periodic UP import from inbox.
 * Runs Importer::importInbox() when new CSV files are ready.
 */
final class ImportAgent
{
    private const CALL = '\\Belveb\\UpImport\\ImportAgent::run();';
    private const DEFAULT_INTERVAL = 900; // 15 minutes
    private const FILE_READY_AGE = 10; // seconds
    private const LOCK_TIMEOUT = 3600; // 1 hour

    /**
     * Agent entry point.
     * Checks for ready files, acquires lock, and runs import.
     *
     * @return string Next agent call
     */
    public static function run(): string
    {
        try {
            $inbox = self::getInbox();
            if ($inbox === '') {
                // No inbox configured - silent exit
                return self::CALL;
            }

            if (!is_dir($inbox)) {
                Journal::write('ERROR', sprintf('Inbox directory not found: %s', $inbox), 'agent');
                return self::CALL;
            }

            $readyFiles = self::getReadyFiles($inbox);
            if (empty($readyFiles)) {
                // No files ready - silent exit (or log once per day)
                self::logNoFilesOnceDaily();
                return self::CALL;
            }

            $lock = self::acquireLock();
            if ($lock === null) {
                Journal::write('WARN', 'Import already running (lock held), skipping this run', 'agent');
                return self::CALL;
            }

            try {
                Journal::write('INFO', sprintf('Agent starting import (%d files ready)', count($readyFiles)), 'agent');
                
                $results = Importer::importInbox($inbox, false);
                
                $total = count($results);
                $success = count(array_filter($results, fn($r) => $r['success']));
                $failed = $total - $success;

                Journal::write(
                    'INFO',
                    sprintf('Agent import completed: %d files processed (%d success, %d failed)', $total, $success, $failed),
                    'agent'
                );
            } finally {
                self::releaseLock($lock);
            }

        } catch (\Throwable $e) {
            Journal::write('ERROR', sprintf('Agent exception: %s', self::sanitizeException($e)), 'agent');
        }

        return self::CALL;
    }

    /**
     * Get agent call string.
     */
    public static function getCall(): string
    {
        return self::CALL;
    }

    /**
     * Get agent interval in seconds.
     */
    public static function getInterval(): int
    {
        $interval = defined('BELVEB_UP_AGENT_INTERVAL') && BELVEB_UP_AGENT_INTERVAL !== ''
            ? (int) BELVEB_UP_AGENT_INTERVAL
            : self::DEFAULT_INTERVAL;

        return max(60, $interval);
    }

    /**
     * Get inbox path from constants.
     */
    private static function getInbox(): string
    {
        $inbox = defined('BELVEB_UP_INBOX') && BELVEB_UP_INBOX !== ''
            ? BELVEB_UP_INBOX
            : '';

        return rtrim($inbox, '/');
    }

    /**
     * Get list of ready CSV files from inbox.
     * A file is ready if:
     * - It's a .csv file
     * - mtime is older than FILE_READY_AGE seconds (not still uploading)
     * - It's not a .bak file
     *
     * @return list<string>
     */
    public static function getReadyFiles(string $inbox): array
    {
        if (!is_dir($inbox)) {
            return [];
        }

        $items = scandir($inbox);
        if ($items === false) {
            return [];
        }

        $ready = [];
        $now = time();

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $inbox . '/' . $item;

            // Must be a file
            if (!is_file($path)) {
                continue;
            }

            // Must end with .csv (not .bak or .csv.bak)
            if (!str_ends_with(strtolower($item), '.csv')) {
                continue;
            }

            // Must be "stable" (not still uploading)
            $mtime = filemtime($path);
            if ($mtime === false || ($now - $mtime) < self::FILE_READY_AGE) {
                continue;
            }

            $ready[] = $path;
        }

        return $ready;
    }

    /**
     * Acquire import lock.
     * Returns lock file handle on success, null if lock is held.
     *
     * @return resource|null
     */
    public static function acquireLock()
    {
        $lockDir = sys_get_temp_dir();
        $lockFile = $lockDir . '/belveb_up_import.lock';

        // Check if stale lock exists
        if (is_file($lockFile)) {
            $mtime = filemtime($lockFile);
            if ($mtime !== false && (time() - $mtime) > self::LOCK_TIMEOUT) {
                // Stale lock - remove it
                @unlink($lockFile);
            }
        }

        $fp = @fopen($lockFile, 'c');
        if ($fp === false) {
            return null;
        }

        if (!flock($fp, LOCK_EX | LOCK_NB)) {
            fclose($fp);
            return null;
        }

        // Write PID for debugging
        ftruncate($fp, 0);
        fwrite($fp, (string) getmypid());
        fflush($fp);

        return $fp;
    }

    /**
     * Release import lock.
     *
     * @param resource $lock Lock file handle
     */
    public static function releaseLock($lock): void
    {
        if (!is_resource($lock)) {
            return;
        }

        flock($lock, LOCK_UN);
        fclose($lock);
    }

    /**
     * Log "no files" message once per day to avoid spam.
     */
    private static function logNoFilesOnceDaily(): void
    {
        $markerFile = sys_get_temp_dir() . '/belveb_up_agent_nofiles_' . date('Y-m-d');

        if (!is_file($markerFile)) {
            Journal::write('INFO', 'No files ready for import', 'agent');
            @touch($markerFile);
        }
    }

    /**
     * Sanitize exception message (remove PII).
     */
    private static function sanitizeException(\Throwable $e): string
    {
        $message = $e->getMessage();
        $class = get_class($e);

        // Remove file paths that might contain usernames
        $message = preg_replace('#/home/[^/]+/#', '/home/***/', $message);

        // Remove quoted strings that might contain names/data
        $message = preg_replace('#"[^"]{3,}"#', '"***"', $message);

        return sprintf('%s: %s (line %d)', $class, $message, $e->getLine());
    }
}
