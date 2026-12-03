<?php

/**
 * Unit tests for Belveb\People\DirectorySearch helpers.
 * Run: php tests/unit/PeopleDirectorySearchTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php';

use Belveb\People\DirectorySearch;

final class PeopleDirectorySearchTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "People DirectorySearch Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testNormalize();
        $this->testDigits();
        $this->testPhoneBranch();
        $this->testWorkDepartmentBranch();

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

    private function testNormalize(): void
    {
        $this->assert(DirectorySearch::normalize('  Иван ') === 'Иван', 'trim');
        $this->assert(DirectorySearch::normalize('%_') === '', 'wildcards stripped');
        $this->assert(mb_strlen(DirectorySearch::normalize(str_repeat('а', 120))) === 100, 'max length');
    }

    private function testDigits(): void
    {
        $this->assert(
            DirectorySearch::digits('+375 (17) 123-45-67') === '375171234567',
            'phone formatting tolerant digits'
        );
        $this->assert(DirectorySearch::digits('12-34') === '1234', 'inner extension digits');
    }

    private function testPhoneBranch(): void
    {
        $branch = DirectorySearch::phoneBranch('+375 17 234');
        $this->assert(($branch['LOGIC'] ?? '') === 'OR', 'phone branch logic OR');
        $work = false;
        $digits = false;
        foreach ($branch as $key => $part) {
            if (!is_int($key) || !is_array($part)) {
                continue;
            }
            if (($part['%=WORK_PHONE'] ?? null) === '+375 17 234') {
                $work = true;
            }
            if (($part['%=WORK_PHONE'] ?? null) === '37517234') {
                $digits = true;
            }
        }
        $this->assert($work && $digits, 'phone branch matches raw and digit forms');
        $this->assert(DirectorySearch::phoneBranch('') === [], 'empty phone branch');
    }

    private function testWorkDepartmentBranch(): void
    {
        $branch = DirectorySearch::workDepartmentBranch('Дирекц');
        $this->assert(($branch['%=WORK_DEPARTMENT'] ?? '') === 'Дирекц', 'department substring');
        $this->assert(DirectorySearch::workDepartmentBranch('') === [], 'empty department branch');
    }
}

exit((new PeopleDirectorySearchTest())->run());