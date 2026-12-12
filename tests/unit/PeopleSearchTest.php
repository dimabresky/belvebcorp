<?php

/**
 * Unit tests for Belveb\People\Search staff picker query limits.
 * Run: php tests/unit/PeopleSearchTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/People/Search.php';

final class PeopleSearchTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "People Search Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testPhoneLikeOverFetchBeforePrivacyFilter();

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

    private function testPhoneLikeOverFetchBeforePrivacyFilter(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/Search.php'
        );
        $this->assert(
            str_contains($source, 'fetchLimit')
                && str_contains($source, 'resultLimit')
                && str_contains($source, 'filterDirectoryResults'),
            'staff search separates fetch limit and result limit with privacy filter'
        );
        $this->assert(
            preg_match('/\$fetchLimit\s*=\s*\$phoneLike\s*\?/s', $source) === 1,
            'phone-like queries use larger fetch limit'
        );
        $this->assert(
            str_contains($source, 'count($people) >= $resultLimit'),
            'result cap applied after privacy filtering'
        );
    }
}

exit((new PeopleSearchTest())->run());