<?php

/**
 * Run: php tests/unit/AbsenceSelfPolicyTest.php
 */

namespace Bitrix\Main\Localization {
    if (!class_exists(Loc::class, false)) {
        class Loc
        {
            public static function loadMessages(mixed $file): void
            {
            }

            public static function getMessage(string $code, ?array $replace = null): string
            {
                return $code;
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

            public function getTimestamp(): int
            {
                return strtotime($this->value . ' UTC') ?: 0;
            }
        }
    }
}

namespace {
    require_once __DIR__ . '/../../php_interface/include/classes/Absence/SelfPolicy.php';
    require_once __DIR__ . '/../../php_interface/include/classes/Absence/SelfOverlap.php';
    require_once __DIR__ . '/../../php_interface/include/classes/Absence/Period.php';

    use Belveb\Absence\Period;
    use Belveb\Absence\SelfOverlap;
    use Belveb\Absence\SelfPolicy;
    use Bitrix\Main\Type\Date;

    final class AbsenceSelfPolicyTest
    {
        private int $passed = 0;

        private int $failed = 0;

        /** @var list<string> */
        private array $failures = [];

        public function run(): int
        {
            echo "AbsenceSelfPolicy Unit Tests\n";
            echo str_repeat('=', 50) . "\n\n";

            $this->testManualTypes();
            $this->testOwnEditable();
            $this->testBadgeVisibility();
            $this->testSheetNumber();
            $this->testReturnEarly();
            $this->testStartNotAfterToday();
            $this->testSelfOverlapIds();
            $this->testPeriodIntersects();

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

        private function testManualTypes(): void
        {
            foreach (['sick', 'trip', 'training'] as $type) {
                $this->assert(SelfPolicy::isManualType($type), "Manual {$type}");
            }
            $this->assert(!SelfPolicy::isManualType('vacation'), 'Vacation not manual');
            $this->assert(!SelfPolicy::isManualType('other'), 'Other not manual');
        }

        private function testOwnEditable(): void
        {
            $this->assert(SelfPolicy::isOwnEditable('trip', 'self'), 'Self trip editable');
            $this->assert(!SelfPolicy::isOwnEditable('trip', 'up'), 'Up trip locked');
            $this->assert(!SelfPolicy::isOwnEditable('vacation', 'self'), 'Self vacation locked');
        }

        private function testBadgeVisibility(): void
        {
            $this->assert(SelfPolicy::showsInBadge('training', 'self'), 'Badge self training');
            $this->assert(SelfPolicy::showsInBadge('vacation', 'up'), 'Badge up vacation');
            $this->assert(!SelfPolicy::showsInBadge('vacation', 'self'), 'Badge hides self vacation');
        }

        private function testSheetNumber(): void
        {
            $this->assert(SelfPolicy::storesSheetNumber('sick'), 'Sheet sick');
            $this->assert(!SelfPolicy::storesSheetNumber('trip'), 'Sheet trip');
        }

        private function testReturnEarly(): void
        {
            $this->assert(SelfPolicy::canReturnEarly('sick', 'self'), 'Return sick');
            $this->assert(SelfPolicy::canReturnEarly('trip', 'self'), 'Return trip');
            $this->assert(SelfPolicy::canReturnEarly('training', 'self'), 'Return training');
            $this->assert(!SelfPolicy::canReturnEarly('trip', 'up'), 'No return up trip');
            $this->assert(!SelfPolicy::canReturnEarly('vacation', 'self'), 'No return self vacation');
        }

        private function testStartNotAfterToday(): void
        {
            $this->assert(SelfPolicy::startNotAfterToday('sick'), 'Sick capped at today');
            $this->assert(!SelfPolicy::startNotAfterToday('trip'), 'Trip may be future');
            $this->assert(!SelfPolicy::startNotAfterToday('training'), 'Training may be future');
        }

        private function testSelfOverlapIds(): void
        {
            $from = new Date('2026-06-01', 'Y-m-d');
            $to = new Date('2026-06-05', 'Y-m-d');
            $selfRows = [
                ['ID' => 10, 'UF_DATE_FROM' => '2026-06-03', 'UF_DATE_TO' => '2026-06-04'],
                ['ID' => 20, 'UF_DATE_FROM' => '2026-06-10', 'UF_DATE_TO' => '2026-06-12'],
            ];
            $ids = SelfOverlap::overlappingIds($from, $to, $selfRows);
            $this->assert($ids === [10], 'Only intersecting self id');

            $hrOnly = [
                ['ID' => 99, 'UF_DATE_FROM' => '2026-06-02', 'UF_DATE_TO' => '2026-06-03'],
            ];
            $this->assert(SelfOverlap::overlappingIds($from, $to, $hrOnly) === [99], 'Caller omits hr rows');
            $this->assert(SelfOverlap::overlappingIds($from, $to, []) === [], 'Empty self list');
        }

        private function testPeriodIntersects(): void
        {
            $a = new Date('2026-03-01', 'Y-m-d');
            $b = new Date('2026-03-05', 'Y-m-d');
            $c = new Date('2026-03-10', 'Y-m-d');
            $d = new Date('2026-03-12', 'Y-m-d');
            $this->assert(Period::intersects($a, $b, new Date('2026-03-04', 'Y-m-d'), new Date('2026-03-06', 'Y-m-d')), 'Overlap middle');
            $this->assert(!Period::intersects($a, $b, $c, $d), 'Disjoint');
            $this->assert(Period::intersects($a, null, $b, null), 'Both open ends overlap');
            $this->assert(!Period::intersects($a, $b, $c, null), 'Open starts after closed');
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
    }

    exit((new AbsenceSelfPolicyTest())->run());
}