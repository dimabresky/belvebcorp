<?php

/**
 * Unit tests for Belveb\User\MobPhones helpers.
 * Run: php tests/unit/MobPhonesTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';

use Belveb\User\MobPhones;
use Belveb\User\ProfileMobPhones;

final class MobPhonesTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "MobPhones Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testSanitize();
        $this->testList();
        $this->testCap();
        $this->testDigitKey();
        $this->testWithoutMatching();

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

    private function testSanitize(): void
    {
        $this->assert(MobPhones::sanitize([]) === [], 'empty array');
        $this->assert(
            MobPhones::sanitize(['  +375 (29) 111-22-33 ', '', '  ', '+375 (29) 111-22-33']) === ['+375 (29) 111-22-33'],
            'trim empty dedupe'
        );
        $this->assert(
            MobPhones::sanitize(['a', 'b', 'a']) === ['a', 'b'],
            'dedupe keeps order'
        );
        $this->assert(
            MobPhones::sanitize(['+375 (29) 111-22-33', '+375291112233']) === ['+375 (29) 111-22-33'],
            'dedupe by digit key'
        );
        $this->assert(
            MobPhones::sanitize(['work', null, 12, []]) === ['work', '12'],
            'skips non-scalar'
        );
    }

    private function testList(): void
    {
        $this->assert(MobPhones::list(null) === [], 'null');
        $this->assert(MobPhones::list(false) === [], 'false');
        $this->assert(MobPhones::list('  ') === [], 'blank string');
        $this->assert(MobPhones::list(' +375 (29) 200-00-00 ') === ['+375 (29) 200-00-00'], 'single string');
        $this->assert(
            MobPhones::list([' +1 ', '+1', 'second']) === ['+1', 'second'],
            'array value'
        );
        $this->assert(MobPhones::FIELD === 'UF_MOB_PHONE', 'field code');
        $source = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/User/MobPhones.php');
        $this->assert(str_contains($source, 'valuesForUsers'), 'batch valuesForUsers helper exists');
        $this->assert(str_contains($source, 'b_utm_user'), 'multiple UF read uses utm batch query');
    }

    private function testCap(): void
    {
        $list = ['a', 'b', 'c', 'd', 'e', 'f'];
        $this->assert(MobPhones::cap($list, 3) === ['a', 'b', 'c'], 'cap trims to limit');
        $this->assert(MobPhones::MAX_COUNT === 5, 'default max count');
    }

    private function testDigitKey(): void
    {
        $this->assert(MobPhones::digitKey('+375 (29) 111-22-33') === '291112233', 'formatted mobile key');
        $this->assert(MobPhones::digitKey('+375 (17) 123-45-67') === '171234567', 'formatted landline key');
        $this->assert(MobPhones::digitKey('+375291112233') === '291112233', 'compact key');
        $this->assert(MobPhones::sameNumber('+375291112233', '+375 (29) 111-22-33'), 'sameNumber across formats');
        $this->assert(!MobPhones::sameNumber('+375 (29) 111-22-33', '+375 (29) 222-22-22'), 'sameNumber distinguishes');
    }

    private function testWithoutMatching(): void
    {
        $list = ProfileMobPhones::withoutMatching(
            ['+375 (29) 111-11-11', '+375 (33) 222-22-22'],
            '+375 (29) 111-11-11',
            '+375 (17) 200-00-00',
        );
        $this->assert($list === ['+375 (33) 222-22-22'], 'withoutMatching drops multiple targets');
    }
}

exit((new MobPhonesTest())->run());