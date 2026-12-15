<?php

/**
 * Mine bookings: status-scoped queries and deduplicated load.
 * Run: php tests/unit/BookingMineHistoryOrderTest.php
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

namespace Bitrix\Main\Engine {
    class CurrentUser
    {
        public static function get(): self
        {
            return new self();
        }

        public function getId(): int
        {
            return 0;
        }
    }
}

namespace {
    require_once __DIR__ . '/../../php_interface/include/classes/Booking/BookingService.php';
}

namespace {
final class BookingMineHistoryOrderTest
{
    private int $passed = 0;

    public function run(): void
    {
        $this->testMineBookingFilterAppliesStatuses();
        $this->testMineBookingFilterHasParticipantOrOrganizerScope();
        $this->testDedupeBookingsById();
        $this->testMineLoadHistoryOrderContract();
        $this->testClientSortPreviousRowsHelper();

        echo 'BookingMineHistoryOrderTest: ' . $this->passed . " passed\n";
    }

    private function assert(bool $ok, string $label): void
    {
        if (!$ok) {
            fwrite(STDERR, "FAIL: {$label}\n");
            exit(1);
        }
        ++$this->passed;
    }

    private function testMineBookingFilterAppliesStatuses(): void
    {
        $method = new ReflectionMethod(Belveb\Booking\BookingService::class, 'bookingFilter');
        $method->setAccessible(true);

        try {
            $method->invoke(null, ['mine' => true, 'statuses' => ['booked']], []);
            $this->assert(false, 'mine scope with statuses should resolve STATUS enum');
        } catch (RuntimeException $exception) {
            $this->assert(
                str_contains($exception->getMessage(), 'STATUS'),
                'mine scope applies status filter (enum lookup reached)'
            );
        }
    }

    private function testMineBookingFilterHasParticipantOrOrganizerScope(): void
    {
        $method = new ReflectionMethod(Belveb\Booking\BookingService::class, 'bookingFilter');
        $method->setAccessible(true);
        $filter = $method->invoke(null, ['mine' => true], []);

        $hasOr = false;
        foreach ($filter as $key => $value) {
            if (!is_int($key) || !is_array($value)) {
                continue;
            }
            if (($value['LOGIC'] ?? '') === 'OR'
                && isset($value[0]['=ORGANIZER.VALUE'], $value[1]['=PARTICIPANTS.VALUE'])) {
                $hasOr = true;
            }
        }

        $this->assert($hasOr, 'mine filter keeps organizer/participant OR group');
        $this->assert(isset($filter['=ACTIVE']), 'mine filter still requires active elements');
    }

    private function testDedupeBookingsById(): void
    {
        $method = new ReflectionMethod(Belveb\Booking\BookingService::class, 'dedupeBookingsById');
        $method->setAccessible(true);

        $rows = [
            ['id' => 10, 'status' => 'booked'],
            ['id' => 20, 'status' => 'completed'],
            ['id' => 10, 'status' => 'booked'],
            ['id' => 30, 'status' => 'cancelled'],
            ['id' => 20, 'status' => 'completed'],
        ];
        $unique = $method->invoke(null, $rows);

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $unique);
        $this->assert($ids === [10, 20, 30], 'dedupe keeps first occurrence and order');
    }

    private function testMineLoadHistoryOrderContract(): void
    {
        $path = __DIR__ . '/../../php_interface/include/classes/Booking/BookingService.php';
        $source = (string) file_get_contents($path);

        $this->assert(
            str_contains($source, "['statuses' => ['booked']]"),
            'mine load keeps booked rows in a separate query'
        );
        $this->assert(
            str_contains($source, "['statuses' => ['completed', 'cancelled'], 'order' => 'DESC']"),
            'mine load fetches completed/cancelled with ID DESC'
        );
        $this->assert(
            str_contains($source, "strtoupper((string) \$scope['order']) === 'DESC'"),
            'bookings() honors scope order DESC'
        );
    }

    private function testClientSortPreviousRowsHelper(): void
    {
        $appJs = (string) file_get_contents(__DIR__ . '/../../templates/belvebcorp/js/booking/app.js');
        $this->assert(
            str_contains($appJs, 'BX.Booking.sortPreviousRows'),
            'client sort helper exists for previous list pagination'
        );
    }
}

(new BookingMineHistoryOrderTest())->run();
}