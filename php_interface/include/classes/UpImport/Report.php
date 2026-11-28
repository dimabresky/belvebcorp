<?php

namespace Belveb\UpImport;

final class Report
{
    /** @var array<string, int> */
    private array $counters = [
        'created' => 0,
        'updated' => 0,
        'deactivated' => 0,
        'skipped' => 0,
        'failed' => 0,
    ];

    /** @var list<array{tab: string, error: string}> */
    private array $errors = [];

    public function recordEmployee(array $result): void
    {
        $action = $result['action'] ?? 'skipped';
        $this->counters[$action] = ($this->counters[$action] ?? 0) + 1;

        if ($action === 'skipped' || $action === 'failed') {
            $this->errors[] = [
                'tab' => $result['tab'] ?? '',
                'error' => $result['error'] ?? 'unknown',
            ];
        }
    }

    public function recordAbsences(array $result): void
    {
        $this->counters['created'] += count($result['created'] ?? []);
        $this->counters['updated'] += count($result['updated'] ?? []);
        $this->counters['skipped'] += count($result['skipped'] ?? []);

        foreach ($result['skipped'] ?? [] as $skip) {
            $this->errors[] = [
                'tab' => $skip['key'] ?? '',
                'error' => $skip['reason'] ?? 'unknown',
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummary(): array
    {
        return [
            'counters' => $this->counters,
            'errors' => $this->errors,
        ];
    }

    public function format(): string
    {
        $lines = [];
        $lines[] = 'Import Summary:';
        $lines[] = sprintf('  Created: %d', $this->counters['created']);
        $lines[] = sprintf('  Updated: %d', $this->counters['updated']);
        $lines[] = sprintf('  Deactivated: %d', $this->counters['deactivated']);
        $lines[] = sprintf('  Skipped: %d', $this->counters['skipped']);
        $lines[] = sprintf('  Failed: %d', $this->counters['failed']);

        if ($this->errors !== []) {
            $lines[] = '';
            $lines[] = 'Errors:';
            foreach ($this->errors as $error) {
                $lines[] = sprintf('  %s: %s', $error['tab'], $error['error']);
            }
        }

        return implode("\n", $lines);
    }
}
