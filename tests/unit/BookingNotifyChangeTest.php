<?php

/**
 * Booking edit/cancel notification diff helpers.
 * Run: php tests/unit/BookingNotifyChangeTest.php
 */

namespace {
    if (!function_exists('FormatDate')) {
        function FormatDate($format, $timestamp): string
        {
            return '1 January';
        }
    }

    require_once __DIR__ . '/../../php_interface/include/classes/Booking/BookingChangeDetector.php';
    require_once __DIR__ . '/../../php_interface/include/classes/Notify/NotifyException.php';
    require_once __DIR__ . '/../../php_interface/include/classes/Notify/Type/TypeInterface.php';
    require_once __DIR__ . '/../../php_interface/include/classes/Notify/Type/MeetingType.php';
}

namespace Bitrix\Main\Type {
    class Date
    {
        public function __construct(string $date, string $format)
        {
        }

        public function getTimestamp(): int
        {
            return 0;
        }
    }
}

namespace {
final class BookingNotifyChangeTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "Booking Notify Change Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testDiffNewParticipants();
        $this->testDiffScheduleAndCancel();
        $this->testChangeSummary();
        $this->testMeetingTypeChangedPayload();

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

  /**
   * @return array<string, mixed>
   */
    private function snapshot(array $overrides = []): array
    {
        return array_merge([
            'id' => 100,
            'title' => 'Sync',
            'description' => 'Agenda',
            'date' => '2026-12-08',
            'timeFrom' => '10:00',
            'timeTo' => '11:00',
            'roomId' => 1,
            'roomName' => 'Минск',
            'organizerId' => 5,
            'participantIds' => [5, 10, 20],
            'peopleTotal' => 3,
            'status' => 'booked',
        ], $overrides);
    }

    private function testDiffNewParticipants(): void
    {
        $before = $this->snapshot();
        $after = $this->snapshot(['participantIds' => [5, 10, 20, 30], 'peopleTotal' => 4]);
        $diff = Belveb\Booking\BookingChangeDetector::diff($before, $after);

        $this->assert($diff['newParticipantIds'] === [30], 'detects newly added participant');
        $this->assert($diff['changeFields'] === [], 'participants only is not a content change');
    }

    private function testDiffScheduleAndCancel(): void
    {
        $before = $this->snapshot();
        $after = $this->snapshot([
            'date' => '2026-12-09',
            'timeFrom' => '11:00',
            'timeTo' => '12:00',
            'description' => 'New agenda',
        ]);
        $diff = Belveb\Booking\BookingChangeDetector::diff($before, $after);
        $this->assert(
            $diff['changeFields'] === ['description', 'date', 'time'],
            'tracks description and schedule changes',
        );

        $cancelled = $this->snapshot(['status' => 'cancelled']);
        $cancelDiff = Belveb\Booking\BookingChangeDetector::diff($before, $cancelled);
        $this->assert($cancelDiff['becameCancelled'] === true, 'detects cancellation');

        $completed = $this->snapshot(['status' => 'completed']);
        $completeDiff = Belveb\Booking\BookingChangeDetector::diff($before, $completed);
        $this->assert($completeDiff['becameCompleted'] === true, 'detects completion without cancel');
    }

    private function testChangeSummary(): void
    {
        $summary = Belveb\Booking\BookingChangeDetector::changeSummary(['title', 'room']);
        $this->assert($summary === 'Изменены: название, переговорная', 'builds Russian change summary');
    }

    private function testMeetingTypeChangedPayload(): void
    {
        $type = new Belveb\Notify\Type\MeetingType();
        $payload = $type->normalizePayload([
            'bookingId' => 12,
            'roomName' => 'Минск',
            'date' => '2026-12-08',
            'timeFrom' => '10:00',
            'timeTo' => '11:00',
            'participantsTotal' => 4,
            'kind' => 'changed',
            'changes' => ['description', 'date'],
            'changeSummary' => 'Изменены: описание, дата',
        ]);
        $this->assert($payload['kind'] === 'changed', 'accepts changed kind');
        $this->assert(
            $payload['changes'] === ['description', 'date'],
            'keeps change field list',
        );
        $view = $type->view([
            'title' => 'Sync',
            'payload' => $payload,
            'authorId' => 5,
        ], []);
        $this->assert(
            ($view['changeSummary'] ?? '') === 'Изменены: описание, дата',
            'view exposes change summary',
        );
    }
}

exit((new BookingNotifyChangeTest())->run());
}