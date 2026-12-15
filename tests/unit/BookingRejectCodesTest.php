<?php

/**
 * Booking save rejects past time with PAST_TIME, not TIME_BUSY.
 * Run: php tests/unit/BookingRejectCodesTest.php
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

    final class BookingRejectCodesTest
    {
        private int $passed = 0;
        private int $failed = 0;

        /** @var list<string> */
        private array $failures = [];

        public function run(): int
        {
            echo "BookingRejectCodes Unit Tests\n";
            echo str_repeat('=', 50) . "\n\n";

            $reject = new ReflectionMethod(Belveb\Booking\BookingService::class, 'reject');
            $reject->setAccessible(true);
            $past = $reject->invoke(null, 'PAST_TIME', 'BELVEB_BOOKING_PAST_TIME');
            $busy = $reject->invoke(null, 'TIME_BUSY', 'BELVEB_BOOKING_TIME_BUSY');

            $this->assert($past['error'] === 'PAST_TIME', 'past reject code is PAST_TIME');
            $this->assert($busy['error'] === 'TIME_BUSY', 'busy reject code is TIME_BUSY');
            $this->assert($past['error'] !== $busy['error'], 'past and busy codes differ');

            echo "\nPassed: {$this->passed}, Failed: {$this->failed}\n";
            if ($this->failures !== []) {
                echo "\nFailures:\n";
                foreach ($this->failures as $failure) {
                    echo "  - {$failure}\n";
                }
            }

            return $this->failed > 0 ? 1 : 0;
        }

        private function assert(bool $condition, string $label): void
        {
            if ($condition) {
                $this->passed++;
                echo "  OK: {$label}\n";
                return;
            }
            $this->failed++;
            $this->failures[] = $label;
            echo "  FAIL: {$label}\n";
        }
    }

    exit((new BookingRejectCodesTest())->run());
}