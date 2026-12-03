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
        $this->testDigitsLikePattern();
        $this->testPhoneBranch();
        $this->testWorkDepartmentBranch();
        $this->testFormattedPhoneMatching();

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

    private function testDigitsLikePattern(): void
    {
        $this->assert(DirectorySearch::digitsLikePattern('29123') === '%2%9%1%2%3%', 'spaced digit pattern');
        $this->assert(DirectorySearch::digitsLikePattern('12') === null, 'pattern min length');
    }

    private function testPhoneBranch(): void
    {
        $branch = DirectorySearch::phoneBranch('+375 17 234');
        $this->assert(($branch['LOGIC'] ?? '') === 'OR', 'phone branch logic OR');
        $work = false;
        $digits = false;
        $pattern = false;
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
            if (($part['%=WORK_PHONE'] ?? null) === '%3%7%5%1%7%2%3%4%') {
                $pattern = true;
            }
        }
        $this->assert($work && $digits && $pattern, 'phone branch matches raw, digit and pattern forms');
        $this->assert(DirectorySearch::phoneBranch('') === [], 'empty phone branch');
    }

    private function testWorkDepartmentBranch(): void
    {
        $branch = DirectorySearch::workDepartmentBranch('Дирекц');
        $this->assert(($branch['%=WORK_DEPARTMENT'] ?? '') === 'Дирекц', 'department substring');
        $this->assert(DirectorySearch::workDepartmentBranch('') === [], 'empty department branch');
    }

    private function testFormattedPhoneMatching(): void
    {
        $stored = '+375 (29) 123-45-67';

        $byDigits = DirectorySearch::digitsLikePattern('2912345');
        $this->assert($byDigits !== null, 'digit query long enough');
        $this->assert($byDigits !== null && self::sqlLikeMatch($stored, $byDigits), 'plain digits match formatted storage');

        $branch = DirectorySearch::phoneBranch('+375 (29) 123');
        $formattedNeedle = null;
        foreach ($branch as $key => $part) {
            if (!is_int($key) || !is_array($part)) {
                continue;
            }
            $needle = $part['%=WORK_PHONE'] ?? null;
            if (is_string($needle) && str_contains($needle, '(')) {
                $formattedNeedle = $needle;
                break;
            }
        }
        $this->assert($formattedNeedle !== null, 'formatted query preserved in branch');
        $this->assert(
            $formattedNeedle !== null && self::sqlLikeMatch($stored, '%' . $formattedNeedle . '%'),
            'formatted query matches formatted storage'
        );
    }

    private static function sqlLikeMatch(string $haystack, string $pattern): bool
    {
        $chunks = explode('%', $pattern);
        $offset = 0;
        foreach ($chunks as $chunk) {
            if ($chunk === '') {
                continue;
            }
            $pos = strpos($haystack, $chunk, $offset);
            if ($pos === false) {
                return false;
            }
            $offset = $pos + strlen($chunk);
        }

        return true;
    }
}

exit((new PeopleDirectorySearchTest())->run());