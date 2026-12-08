<?php

/**
 * Run: php tests/unit/AbsenceBadgeTest.php
 */

namespace Bitrix\Main\Localization {
    if (!class_exists(Loc::class, false)) {
        class Loc
        {
            /**
             * @param array<string, string>|null $replace
             */
            public static function loadMessages(mixed $file): void
            {
            }

            public static function getMessage(string $code, ?array $replace = null): string
            {
                $messages = [
                    'BELVEB_ABSENCE_BADGE_LABEL_SICK' => 'Больничный',
                    'BELVEB_ABSENCE_BADGE_LABEL_VACATION' => 'В отпуске',
                    'BELVEB_ABSENCE_BADGE_LABEL_VACATION_UNTIL' => 'В отпуске до #DATE# г.',
                    'BELVEB_ABSENCE_BADGE_LABEL_TRIP' => 'В командировке',
                    'BELVEB_ABSENCE_BADGE_LABEL_TRIP_UNTIL' => 'В командировке до #DATE# г.',
                    'BELVEB_ABSENCE_BADGE_LABEL_TRAINING' => 'На обучении',
                    'BELVEB_ABSENCE_BADGE_LABEL_TRAINING_UNTIL' => 'На обучении до #DATE# г.',
                    'BELVEB_ABSENCE_BADGE_LABEL_OTHER' => 'Иное',
                ];
                $text = $messages[$code] ?? '';
                if ($replace !== null) {
                    $text = strtr($text, $replace);
                }

                return $text;
            }
        }
    }
}

namespace Bitrix\Main\Type {
    if (!class_exists(Date::class, false)) {
        class Date
        {
            private string $value;

            public function __construct(?string $date = null, ?string $format = null)
            {
                if ($date === null) {
                    $this->value = gmdate('Y-m-d');
                } elseif ($format === 'Y-m-d') {
                    $this->value = $date;
                } else {
                    $this->value = $date;
                }
            }

            public function format(string $format): string
            {
                if ($format === 'Y-m-d') {
                    return $this->value;
                }
                if ($format === 'd.m.Y') {
                    $parts = explode('-', $this->value);

                    return $parts[2] . '.' . $parts[1] . '.' . $parts[0];
                }

                return $this->value;
            }

            public function getTimestamp(): int
            {
                return strtotime($this->value . ' UTC') ?: 0;
            }
        }
    }
}

namespace {
    require_once __DIR__ . '/../../php_interface/include/classes/Absence/AbsenceException.php';
    require_once __DIR__ . '/../../php_interface/include/classes/Absence/Period.php';
    require_once __DIR__ . '/../../php_interface/include/classes/Absence/Badge.php';

    use Belveb\Absence\Badge;
    use Bitrix\Main\Type\Date;

    final class AbsenceBadgeTest
    {
        private int $passed = 0;

        private int $failed = 0;

        /** @var list<string> */
        private array $failures = [];

        public function run(): int
        {
            echo "AbsenceBadge Unit Tests\n";
            echo str_repeat('=', 50) . "\n\n";

            $this->testVacationUntilLabel();
            $this->testSickLabel();
            $this->testTripOpenLabel();
            $this->testOtherCustomTitle();
            $this->testCoversToday();
            $this->testVisibleSources();
            $this->testFromServiceCards();

            echo "\n" . str_repeat('=', 50) . "\n";
            echo "Passed: {$this->passed}, Failed: {$this->failed}\n";
            if ($this->failures !== []) {
                echo "\nFailures:\n";
                foreach ($this->failures as $failure) {
                    echo "  - {$failure}\n";
                }
            }

            return $this->failed > 0 ? 1 : 0;
        }

        private function testVacationUntilLabel(): void
        {
            $label = Badge::label('vacation', new Date('2026-09-25', 'Y-m-d'));
            $this->assertEquals('В отпуске до 25.09.2026 г.', $label, 'Vacation until');
        }

        private function testSickLabel(): void
        {
            $this->assertEquals('Больничный', Badge::label('sick', new Date('2026-03-01', 'Y-m-d')), 'Sick');
        }

        private function testTripOpenLabel(): void
        {
            $this->assertEquals('В командировке', Badge::label('trip', null), 'Trip without end');
        }

        private function testOtherCustomTitle(): void
        {
            $this->assertEquals('Донорский день', Badge::label('other', null, 'Донорский день'), 'Other custom');
        }

        private function testCoversToday(): void
        {
            $today = new Date('2026-05-10', 'Y-m-d');
            $this->assert(Badge::covers(new Date('2026-05-01', 'Y-m-d'), new Date('2026-05-15', 'Y-m-d'), $today), 'Inside period');
            $this->assert(Badge::covers(new Date('2026-05-10', 'Y-m-d'), null, $today), 'Open end');
            $this->assert(!Badge::covers(new Date('2026-05-11', 'Y-m-d'), null, $today), 'Future start');
            $this->assert(!Badge::covers(new Date('2026-05-01', 'Y-m-d'), new Date('2026-05-09', 'Y-m-d'), $today), 'Past end');
        }

        private function testVisibleSources(): void
        {
            $this->assert(Badge::visibleSource('hr', 'vacation'), 'Hr vacation');
            $this->assert(Badge::visibleSource('up', 'trip'), 'Up trip');
            $this->assert(Badge::visibleSource('self', 'sick'), 'Self sick');
            $this->assert(!Badge::visibleSource('self', 'vacation'), 'Self vacation hidden');
        }

        private function testFromServiceCards(): void
        {
            $today = new Date('2026-05-10', 'Y-m-d');
            $plan = Badge::fromServiceCards([[
                'status' => 'plan',
                'type' => 'sick',
                'source' => 'self',
                'start' => '2026-05-11',
                'end' => '2026-05-12',
                'open' => false,
            ]], $today);
            $this->assert($plan === null, 'Planned sick skipped');

            $badge = Badge::fromServiceCards([[
                'status' => 'now',
                'type' => 'sick',
                'source' => 'self',
                'start' => '2026-05-10',
                'end' => '2026-05-12',
                'open' => false,
            ]], $today);
            $this->assert(is_array($badge), 'Current self sick');
            if (is_array($badge)) {
                $this->assertEquals('Больничный', $badge['label'], 'Sick badge label');
            }

            $cleared = Badge::fromServiceCards([[
                'status' => 'done',
                'type' => 'sick',
                'source' => 'self',
                'start' => '2026-05-01',
                'end' => '2026-05-09',
                'open' => false,
            ]], $today);
            $this->assert($cleared === null, 'Finished sick clears badge');

            $hr = Badge::fromServiceCards([
                [
                    'status' => 'now',
                    'type' => 'vacation',
                    'source' => 'hr',
                    'start' => '2026-05-01',
                    'end' => '2026-09-25',
                    'open' => false,
                ],
                [
                    'status' => 'now',
                    'type' => 'sick',
                    'source' => 'self',
                    'start' => '2026-05-10',
                    'end' => '2026-05-12',
                    'open' => false,
                ],
            ], $today);
            $this->assert(is_array($hr) && $hr['type'] === 'vacation', 'Newest visible card wins');
        }

        private function assert(bool $condition, string $label): void
        {
            if ($condition) {
                $this->passed++;
                echo "✓ {$label}\n";

                return;
            }
            $this->failed++;
            $this->failures[] = $label;
            echo "✗ {$label}\n";
        }

        private function assertEquals(mixed $expected, mixed $actual, string $label): void
        {
            $this->assert($expected === $actual, $label . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')');
        }
    }

    exit((new AbsenceBadgeTest())->run());
}