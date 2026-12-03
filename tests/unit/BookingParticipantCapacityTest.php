<?php

/**
 * Booking save must not reject drafts when participant count exceeds room capacity.
 * Run: php tests/unit/BookingParticipantCapacityTest.php
 */

final class BookingParticipantCapacityTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "BookingParticipantCapacity Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testSaveDoesNotCompareParticipantsToCapacity();
        $this->testCapacityExceededPhraseRemoved();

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

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo '.';
        } else {
            $this->failed++;
            $this->failures[] = $message;
            echo 'F';
        }
    }

    private function testSaveDoesNotCompareParticipantsToCapacity(): void
    {
        $path = __DIR__ . '/../../php_interface/include/classes/Booking/BookingService.php';
        $source = (string) file_get_contents($path);
        $saveStart = strpos($source, 'public static function save(');
        $this->assert($saveStart !== false, 'save() exists');
        if ($saveStart === false) {
            return;
        }
        $nextMethod = strpos($source, 'public static function', $saveStart + 1);
        $saveBody = $nextMethod === false
            ? substr($source, $saveStart)
            : substr($source, $saveStart, $nextMethod - $saveStart);

        $this->assert(
            !str_contains($saveBody, 'CAPACITY_EXCEEDED'),
            'save() must not return CAPACITY_EXCEEDED'
        );
        $this->assert(
            !preg_match('/count\s*\(\s*\$seats\s*\)\s*>\s*\(int\)\s*\$room\[\'capacity\'\]/', $saveBody),
            'save() must not compare participant count to room capacity'
        );
    }

    private function testCapacityExceededPhraseRemoved(): void
    {
        $path = __DIR__ . '/../../php_interface/include/lang/ru/classes/Booking/BookingService.php';
        $lang = (string) file_get_contents($path);
        $this->assert(
            !str_contains($lang, 'BELVEB_BOOKING_CAPACITY_EXCEEDED'),
            'unused capacity exceeded phrase removed from BookingService lang'
        );
    }
}

exit((new BookingParticipantCapacityTest())->run());