<?php

namespace Belveb\UpImport;

/**
 * UP Import orchestrator.
 * Processes employee and absence files, handles exceptions, and logs to Journal.
 */
final class Importer
{
    private const LOCK_TIMEOUT = 3600; // 1 hour

    /**
     * Import single file with exception handling.
     *
     * @return array<string, mixed>
     */
    public static function importFile(string $path, bool $dryRun): array
    {
        $filename = basename($path);
        $type = EmployeeParser::detectType($path);
        $report = new Report();

        try {
            Journal::logStart($filename, $type, $dryRun);

            $content = file_get_contents($path);
            if ($content === false) {
                throw new \RuntimeException('Failed to read file');
            }

            $rows = Encoding::parseCsv($content);
            if ($rows === null) {
                throw new \RuntimeException('Failed to parse CSV');
            }

            if ($type === 'full' || $type === 'incr') {
                self::importEmployees($filename, $rows, $report, $dryRun);
            } elseif ($type === 'absence' || $type === 'chief') {
                self::importAbsences($filename, $rows, $report, $dryRun);
            } else {
                throw new \RuntimeException('Unknown file type');
            }

            // Success - mark processed
            if (!$dryRun) {
                Inbox::markProcessed($path, $dryRun);
            }

            $result = [
                'type' => $type,
                'success' => true,
                'error' => '',
                'report' => $report->getSummary(),
                'file' => $filename,
            ];

            Journal::logComplete($result, $dryRun);

            return $result;

        } catch (\Throwable $e) {
            // File-level exception - log and return failure
            Journal::logFileException($filename, $e, $dryRun);

            $result = [
                'type' => $type,
                'success' => false,
                'error' => $e->getMessage(),
                'report' => $report->getSummary(),
                'file' => $filename,
            ];

            Journal::logComplete($result, $dryRun);

            return $result;
        }
    }

    /**
     * Import employee rows with row-level exception handling.
     *
     * @param list<array<string, string>> $rows
     */
    private static function importEmployees(string $filename, array $rows, Report $report, bool $dryRun): void
    {
        $seenTabs = [];

        foreach ($rows as $row) {
            try {
                $parsed = EmployeeParser::parse($row);
                if ($parsed === null) {
                    $tab = $row['TabNumber'] ?? '';
                    $fio = trim($row['FIO'] ?? '');
                    $errorCode = $tab === '' ? 'empty_tab' : ($fio === '' ? 'empty_fio' : 'empty_tab');
                    $report->recordEmployee([
                        'action' => 'skipped',
                        'tab' => $tab,
                        'error' => $errorCode,
                    ]);
                    continue;
                }

                $tab = $parsed['tab'];

                // Check for duplicate in this file
                if (isset($seenTabs[$tab])) {
                    $report->recordEmployee([
                        'action' => 'skipped',
                        'tab' => $tab,
                        'error' => 'dup_tab',
                    ]);
                    continue;
                }

                $seenTabs[$tab] = true;

                // Sync employee
                $result = EmployeeSync::sync($parsed, $dryRun);
                $result['tab'] = $tab;

                if (($result['error'] ?? '') === 'dismissed_new') {
                    $indexZp = $parsed['indexZp'] ?? '';
                    $result['error'] = $indexZp !== ''
                        ? 'dismissed_new:' . $indexZp
                        : 'dismissed_new';
                }

                // Log unknown department (not counted in report errors)
                if (isset($result['unknownDepartment'])) {
                    $unknownDept = $result['unknownDepartment'];
                    Journal::logRowError($filename, $unknownDept['tab'], 'unknown_department:' . $unknownDept['indexZp'], $dryRun);
                }

                $report->recordEmployee($result);

            } catch (\Throwable $e) {
                // Row-level exception - log and continue
                $tab = $row['TabNumber'] ?? '';
                Journal::logRowException($filename, $tab, $e, $dryRun);

                $report->recordEmployee([
                    'action' => 'failed',
                    'tab' => $tab,
                    'error' => 'exception',
                ]);
            }
        }
    }

    /**
     * Import absence rows with row-level error tracking.
     *
     * @param list<array<string, string>> $rows
     */
    private static function importAbsences(string $filename, array $rows, Report $report, bool $dryRun): void
    {
        $parsed = [];
        $skipped = 0;
        $skipReasons = [];

        foreach ($rows as $row) {
            try {
                $absence = AbsenceParser::parse($row);
                if ($absence !== null) {
                    $parsed[] = $absence;
                } else {
                    // Track why parsing failed
                    $skipped++;
                    $reason = self::detectAbsenceSkipReason($row);
                    $skipReasons[$reason] = ($skipReasons[$reason] ?? 0) + 1;
                }
            } catch (\Throwable $e) {
                $tab = $row['TabNumber'] ?? '';
                Journal::logRowException($filename, $tab, $e, $dryRun);
                $skipped++;
                $skipReasons['exception'] = ($skipReasons['exception'] ?? 0) + 1;
            }
        }

        // Log skipped rows summary
        if ($skipped > 0) {
            foreach ($skipReasons as $reason => $count) {
                for ($i = 0; $i < $count; $i++) {
                    Journal::logRowError($filename, '', $reason, $dryRun);
                }
            }
        }

        $result = AbsenceSync::sync($parsed, $dryRun);
        $report->recordAbsences($result);
    }

    /**
     * Detect reason why absence row was skipped.
     */
    private static function detectAbsenceSkipReason(array $row): string
    {
        $tab = trim($row['TabNumber'] ?? '');
        if ($tab === '') {
            return 'empty_tab';
        }

        $type = trim($row['NameDayOff'] ?? '');
        if ($type === '') {
            return 'empty_type';
        }

        // Check dates - use BeginDate/EndDate as parser does
        $dateFrom = trim($row['BeginDate'] ?? '');
        $dateTo = trim($row['EndDate'] ?? '');
        if ($dateFrom === '') {
            return 'invalid_dates';
        }

        $from = Dates::parse($dateFrom);
        if ($from === null) {
            return 'invalid_dates';
        }

        // EndDate is optional
        if ($dateTo !== '') {
            $to = Dates::parse($dateTo);
            if ($to === null || $to->getTimestamp() < $from->getTimestamp()) {
                return 'invalid_dates';
            }
        }

        return 'type';
    }

    /**
     * Import all files from inbox.
     * Only processes files that are "ready" (mtime older than 10 seconds).
     *
     * @return array<string, mixed>
     */
    public static function importInbox(string $inbox, bool $dryRun): array
    {
        $files = self::getReadyFiles($inbox);
        $results = [];

        foreach ($files as $path) {
            $result = self::importFile($path, $dryRun);
            $results[] = $result;
        }

        return $results;
    }

    /**
     * Get list of ready CSV files from inbox.
     * A file is ready if:
     * - It's a .csv file
     * - mtime is older than 10 seconds (not still uploading)
     * - It's not a .bak file
     *
     * @return list<string>
     */
    private static function getReadyFiles(string $inbox): array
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
            if ($mtime === false || ($now - $mtime) < 10) {
                continue;
            }

            $ready[] = $path;
        }

        // Sort by type priority
        usort($ready, static function ($a, $b) {
            $typeA = EmployeeParser::detectType($a);
            $typeB = EmployeeParser::detectType($b);

            $order = ['full' => 1, 'incr' => 2, 'absence' => 3, 'chief' => 4, 'unknown' => 5];

            return ($order[$typeA] ?? 99) <=> ($order[$typeB] ?? 99);
        });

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
     * @param resource|null $lock Lock file handle
     */
    public static function releaseLock($lock): void
    {
        if (!is_resource($lock)) {
            return;
        }

        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
