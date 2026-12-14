<?php

/**
 * Cancelled meeting notification icon asset checks.
 * Run: php tests/unit/NotifyMeetingCancelledIconTest.php
 */

final class NotifyMeetingCancelledIconTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    /** @var list<string> */
    private const PATHS = [
        'components/belveb/notify.list/templates/.default/images/icon-meeting-cancelled.svg',
        'components/belveb/notify.bell/templates/.default/images/icon-meeting-cancelled.svg',
    ];

    private const MARKER_FILL = '#EB4254';
    private const MARKER_PATH = 'M7.16699 16H13.167V8L9.83366 9.33333';

    public function run(): int
    {
        echo "Notify meeting-cancelled icon unit tests\n";
        echo str_repeat('=', 50) . "\n\n";

        foreach (self::PATHS as $relative) {
            $this->assertSvg(__DIR__ . '/../../' . $relative, $relative);
        }

        $listScript = file_get_contents(__DIR__ . '/../../components/belveb/notify.list/templates/.default/script.js');
        $this->assert(
            is_string($listScript) && str_contains($listScript, "icon('meeting-cancelled')"),
            'notify.list script references meeting-cancelled icon'
        );

        $bellCard = file_get_contents(__DIR__ . '/../../components/belveb/notify.bell/templates/.default/ui/card.php');
        $this->assert(
            is_string($bellCard) && str_contains($bellCard, "icon('meeting-cancelled')"),
            'notify.bell card references meeting-cancelled icon'
        );

        echo "\n" . str_repeat('=', 50) . "\n";
        echo "Results: {$this->passed} passed, {$this->failed} failed\n";

        if ($this->failed > 0) {
            echo "\nFailures:\n";
            foreach ($this->failures as $failure) {
                echo "  - {$failure}\n";
            }
        }

        return $this->failed > 0 ? 1 : 0;
    }

    private function assertSvg(string $path, string $label): void
    {
        $raw = file_get_contents($path);
        $this->assert(is_string($raw) && $raw !== '', $label . ' readable');
        if (!is_string($raw)) {
            return;
        }
        $this->assert(str_contains($raw, self::MARKER_FILL), $label . ' has danger fill');
        $this->assert(str_contains($raw, self::MARKER_PATH), $label . ' has meeting glyph path');
        $this->assert(str_contains($raw, 'width="25"') && str_contains($raw, 'height="25"'), $label . ' is 25×25');
    }

    private function assert(bool $ok, string $message): void
    {
        if ($ok) {
            $this->passed++;
            echo "  ✓ {$message}\n";
            return;
        }
        $this->failed++;
        $this->failures[] = $message;
        echo "  ✗ {$message}\n";
    }
}

exit((new NotifyMeetingCancelledIconTest())->run());