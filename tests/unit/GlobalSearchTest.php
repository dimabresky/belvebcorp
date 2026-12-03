<?php

/**
 * Unit tests for Belveb\Site\GlobalSearch helpers.
 * Run: php tests/unit/GlobalSearchTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Site/GlobalSearch.php';

use Belveb\Site\GlobalSearch;

final class GlobalSearchTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "GlobalSearch Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testNormalize();
        $this->testIsValidQuery();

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
        $this->assert(GlobalSearch::normalize('  тест ') === 'тест', 'trim');
        $this->assert(GlobalSearch::normalize('%_поиск') === 'поиск', 'wildcards stripped');
        $this->assert(
            mb_strlen(GlobalSearch::normalize(str_repeat('а', 150))) === 100,
            'max length 100'
        );
    }

    private function testIsValidQuery(): void
    {
        $min = 2;
        $this->assert(GlobalSearch::isValidQuery('а', $min) === false, 'too short');
        $this->assert(GlobalSearch::isValidQuery('аб', $min) === true, 'min length');
        $this->assert(GlobalSearch::isValidQuery('   ', $min) === false, 'spaces only');
    }
}

exit((new GlobalSearchTest())->run());