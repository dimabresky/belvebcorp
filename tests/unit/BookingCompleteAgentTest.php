<?php

/**
 * Past-booking completion uses BookingService::past() for end datetime.
 * Run: php tests/unit/BookingCompleteAgentTest.php
 */

namespace Bitrix\Main\Localization {
    class Loc
    {
        public static function loadMessages(string $file): void
        {
        }

        public static function getMessage(string $code, ?array $replace = null): string
        {
            return $code;
        }
    }
}

namespace {
    require_once __DIR__ . '/../../php_interface/include/classes/Booking/BookingService.php';
    require_once __DIR__ . '/../../php_interface/include/classes/Booking/CompleteAgent.php';
}

namespace {
final class BookingCompleteAgentTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "BookingCompleteAgent Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testPastEndSemantics();
        $this->testCompleteAgentContract();
        $this->testCompletePastBookingsEntryPoint();
        $this->testInstallerSyncsInterval();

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

    private function testPastEndSemantics(): void
    {
        $clock = ['date' => '07.12.2026', 'time' => '14:30'];
        $pastYesterday = ['date' => '06.12.2026', 'timeTo' => '23:59'];
        $pastEarlierToday = ['date' => '07.12.2026', 'timeTo' => '14:30'];
        $stillToday = ['date' => '07.12.2026', 'timeTo' => '14:31'];
        $future = ['date' => '08.12.2026', 'timeTo' => '09:00'];

        $this->assert(Belveb\Booking\BookingService::past($pastYesterday, $clock), 'yesterday is past');
        $this->assert(Belveb\Booking\BookingService::past($pastEarlierToday, $clock), 'end at clock is past');
        $this->assert(!Belveb\Booking\BookingService::past($stillToday, $clock), 'end after clock is not past');
        $this->assert(!Belveb\Booking\BookingService::past($future, $clock), 'future day is not past');
    }

    private function testCompleteAgentContract(): void
    {
        $path = __DIR__ . '/../../php_interface/include/classes/Booking/CompleteAgent.php';
        $source = (string) file_get_contents($path);
        $this->assert(str_contains($source, 'CompleteAgent::run();'), 'agent returns its call string');
        $this->assert(str_contains($source, 'INTERVAL_SECONDS = 300'), 'agent interval is 5 minutes');
        $this->assert(str_contains($source, 'completePastBookings'), 'agent delegates to BookingService');
        $this->assert(Belveb\Booking\CompleteAgent::getInterval() === 300, 'getInterval returns 300 seconds');
    }

    private function testCompletePastBookingsEntryPoint(): void
    {
        $path = __DIR__ . '/../../php_interface/include/classes/Booking/BookingService.php';
        $source = (string) file_get_contents($path);
        $start = strpos($source, 'public static function completePastBookings');
        $this->assert($start !== false, 'batch completion entry exists');
        if ($start === false) {
            return;
        }
        $end = strpos($source, 'private static function catalog()', $start);
        $completionBlock = $end === false ? substr($source, $start) : substr($source, $start, $end - $start);
        $this->assert(str_contains($completionBlock, 'function markCompletedBatch'), 'batch update is isolated');
        $this->assert(str_contains($completionBlock, 'enumId(\'STATUS\', \'completed\')'), 'completed enum is used');
        $this->assert(str_contains($completionBlock, '\'=STATUS.VALUE\''), 'booked filter uses STATUS.VALUE');
        $this->assert(!str_contains($completionBlock, '<=DATE_TO'), 'no unreliable ORM date prefilter on DATE_TO');
        $this->assert(str_contains($completionBlock, 'past($row, $clock)'), 'past() decides completion');
        $this->assert(
            !str_contains($completionBlock, 'OnBelvebBookingCreated'),
            'completion path does not dispatch booking created notifications'
        );
    }

    private function testInstallerSyncsInterval(): void
    {
        $path = __DIR__ . '/../../php_interface/include/classes/BookingInstaller.php';
        $source = (string) file_get_contents($path);
        $this->assert(str_contains($source, 'AGENT_INTERVAL'), 'installer reads agent interval');
        $this->assert(str_contains($source, 'CAgent::Update'), 'installer updates existing agent interval');
        $this->assert(str_contains($source, 'agent:booking_complete_interval'), 'interval sync is reported');
    }
}

exit((new BookingCompleteAgentTest())->run());
}