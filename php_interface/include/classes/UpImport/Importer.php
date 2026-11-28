<?php

namespace Belveb\UpImport;

/**
 * UP Import orchestrator.
 * Processes employee and absence files, handles exceptions, and logs to Journal.
 */
final class Importer
{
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
                    $report->recordEmployee([
                        'action' => 'skipped',
                        'tab' => $tab,
                        'error' => 'empty_tab',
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

        // Check dates
        $dateFrom = trim($row['DATEAbsB'] ?? '');
        $dateTo = trim($row['DATEAbsE'] ?? '');
        if ($dateFrom === '' || $dateTo === '') {
            return 'invalid_dates';
        }

        $from = Dates::parse($dateFrom);
        $to = Dates::parse($dateTo);
        if ($from === null || $to === null || $to->getTimestamp() < $from->getTimestamp()) {
            return 'invalid_dates';
        }

        return 'type';
    }

    /**
     * Import all files from inbox.
     *
     * @return array<string, mixed>
     */
    public static function importInbox(string $inbox, bool $dryRun): array
    {
        $files = Inbox::findFiles($inbox);
        $results = [];

        foreach ($files as $path) {
            $result = self::importFile($path, $dryRun);
            $results[] = $result;
        }

        return $results;
    }
}
