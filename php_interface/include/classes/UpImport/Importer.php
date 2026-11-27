<?php

namespace Belveb\UpImport;

final class Importer
{
    /**
     * Import single file.
     *
     * @return array<string, mixed>
     */
    public static function importFile(string $path, bool $dryRun): array
    {
        $type = EmployeeParser::detectType($path);
        $report = new Report();

        $content = file_get_contents($path);
        if ($content === false) {
            return [
                'type' => $type,
                'success' => false,
                'error' => 'read_failed',
                'report' => $report->getSummary(),
            ];
        }

        $rows = Encoding::parseCsv($content);
        if ($rows === null) {
            return [
                'type' => $type,
                'success' => false,
                'error' => 'parse_failed',
                'report' => $report->getSummary(),
            ];
        }

        if ($type === 'full' || $type === 'incr') {
            self::importEmployees($rows, $report, $dryRun);
        } elseif ($type === 'absence' || $type === 'chief') {
            self::importAbsences($rows, $report, $dryRun);
        } else {
            return [
                'type' => $type,
                'success' => false,
                'error' => 'unknown_type',
                'report' => $report->getSummary(),
            ];
        }

        if (!$dryRun) {
            Inbox::markProcessed($path, $dryRun);
        }

        return [
            'type' => $type,
            'success' => true,
            'error' => '',
            'report' => $report->getSummary(),
        ];
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private static function importEmployees(array $rows, Report $report, bool $dryRun): void
    {
        $seenTabs = [];

        foreach ($rows as $row) {
            $parsed = EmployeeParser::parse($row);
            if ($parsed === null) {
                $report->recordEmployee([
                    'action' => 'skipped',
                    'tab' => $row['TabNumber'] ?? '',
                    'error' => 'parse_failed',
                ]);
                continue;
            }

            $tab = $parsed['tab'];
            if (isset($seenTabs[$tab])) {
                $report->recordEmployee([
                    'action' => 'skipped',
                    'tab' => $tab,
                    'error' => 'dup_tab',
                ]);
                continue;
            }

            $seenTabs[$tab] = true;

            $result = EmployeeSync::sync($parsed, $dryRun);
            $result['tab'] = $tab;
            $report->recordEmployee($result);
        }
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private static function importAbsences(array $rows, Report $report, bool $dryRun): void
    {
        $parsed = [];

        foreach ($rows as $row) {
            $absence = AbsenceParser::parse($row);
            if ($absence !== null) {
                $parsed[] = $absence;
            }
        }

        $result = AbsenceSync::sync($parsed, $dryRun);
        $report->recordAbsences($result);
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
            $result['file'] = basename($path);
            $results[] = $result;

            self::log(sprintf(
                'File %s: %s (%s)',
                basename($path),
                $result['success'] ? 'success' : 'failed',
                $result['error'] ?: $result['type']
            ));
        }

        return $results;
    }

    private static function log(string $message): void
    {
        AddMessage2Log($message, 'belveb.up');
    }
}
