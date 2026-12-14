<?php

/**
 * Mine bookings load completed/cancelled history newest-first (ID DESC).
 * Run: php tests/unit/BookingMineHistoryOrderTest.php
 */

namespace {
    require_once __DIR__ . '/../../php_interface/include/classes/Booking/BookingService.php';
}

namespace {
final class BookingMineHistoryOrderTest
{
    private int $passed = 0;

    public function run(): void
    {
        $path = __DIR__ . '/../../php_interface/include/classes/Booking/BookingService.php';
        $source = file_get_contents($path);
        if ($source === false) {
            throw new \RuntimeException('BookingService.php not readable');
        }

        $this->assert(
            str_contains($source, "['statuses' => ['booked']]"),
            'mine load keeps booked rows in a separate query'
        );
        $this->assert(
            str_contains($source, "['statuses' => ['completed', 'cancelled'], 'order' => 'DESC']"),
            'mine load fetches completed/cancelled with ID DESC'
        );
        $this->assert(
            str_contains($source, "'=STATUS.VALUE' : '@STATUS.VALUE'"),
            'status scope maps to STATUS property filter'
        );
        $this->assert(
            str_contains($source, "strtoupper((string) \$scope['order']) === 'DESC'"),
            'bookings() honors scope order DESC'
        );

        $appJs = file_get_contents(__DIR__ . '/../../templates/belvebcorp/js/booking/app.js');
        if ($appJs === false) {
            throw new \RuntimeException('app.js not readable');
        }
        $this->assert(
            str_contains($appJs, 'BX.Booking.sortPreviousRows'),
            'client sort helper exists for previous list pagination'
        );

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
}

(new BookingMineHistoryOrderTest())->run();
}