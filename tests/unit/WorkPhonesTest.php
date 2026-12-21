<?php

/**
 * Unit tests for Belveb\User\WorkPhones helpers.
 * Run: php tests/unit/WorkPhonesTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php';

use Belveb\User\WorkPhones;

final class WorkPhonesTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "WorkPhones Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testSanitize();
        $this->testList();
        $this->testCap();
        $this->testDigitKey();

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
        $this->assert(WorkPhones::sanitize([]) === [], 'empty array');
        $this->assert(
            WorkPhones::sanitize(['  +375 (17) 111-22-33 ', '', '  ', '+375 (17) 111-22-33']) === ['+375 (17) 111-22-33'],
            'trim empty dedupe'
        );
        $this->assert(
            WorkPhones::sanitize(['a', 'b', 'a']) === ['a', 'b'],
            'dedupe keeps order'
        );
        $this->assert(
            WorkPhones::sanitize(['+375 (17) 111-22-33', '+375171112233']) === ['+375 (17) 111-22-33'],
            'dedupe by digit key'
        );
        $this->assert(
            WorkPhones::sanitize(['ext. 101', null, 12, []]) === ['ext. 101', '12'],
            'skips non-scalar'
        );
    }

    private function testList(): void
    {
        $this->assert(WorkPhones::list(null) === [], 'null');
        $this->assert(WorkPhones::list(false) === [], 'false');
        $this->assert(WorkPhones::list('  ') === [], 'blank string');
        $this->assert(WorkPhones::list(' +375 (17) 200-00-00 ') === ['+375 (17) 200-00-00'], 'single string');
        $this->assert(
            WorkPhones::list([' +1 ', '+1', 'second']) === ['+1', 'second'],
            'array value'
        );
        $this->assert(WorkPhones::FIELD === 'UF_WORK_PHONE', 'field code');
        $source = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php');
        $this->assert(str_contains($source, 'valuesForUsers'), 'batch valuesForUsers helper exists');
        $this->assert(str_contains($source, 'b_utm_user'), 'multiple UF read uses utm batch query');
    }

    private function testCap(): void
    {
        $list = ['a', 'b', 'c', 'd', 'e', 'f'];
        $this->assert(WorkPhones::cap($list, 3) === ['a', 'b', 'c'], 'cap trims to limit');
        $this->assert(WorkPhones::MAX_COUNT === 5, 'default max count');
    }

    private function testDigitKey(): void
    {
        $this->assert(WorkPhones::digitKey('+375 (17) 123-45-67') === '171234567', 'formatted landline key');
        $this->assert(WorkPhones::digitKey('+375 (29) 111-22-33') === '291112233', 'formatted mobile key');
        $this->assert(WorkPhones::digitKey('+375171234567') === '171234567', 'compact key');
        $this->assert(WorkPhones::sameNumber('+375171234567', '+375 (17) 123-45-67'), 'sameNumber across formats');
        $this->assert(!WorkPhones::sameNumber('+375 (17) 123-45-67', '+375 (17) 999-99-99'), 'sameNumber distinguishes');
    }
}

exit((new WorkPhonesTest())->run());