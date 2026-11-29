<?php

/**
 * Unit tests for access matrix merge helpers.
 * Run: php tests/unit/AccessMatrixTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Access/AccessMatrix.php';

use Belveb\Access\AccessMatrix;

final class AccessMatrixTest
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "AccessMatrix Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testMergeIblockAddsWithoutDowngrade();
        $this->testMergeIblockNoopWhenAlreadyHigher();
        $this->testMergeFolderAuthAlias();
        $this->testMergeFolderProtectAdmin();
        $this->testMergeModuleLevel();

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

    private function testMergeIblockAddsWithoutDowngrade(): void
    {
        $result = AccessMatrix::mergeIblockPermissions([2 => 'R', 5 => 'W'], [5 => 'R', 9 => 'W']);
        $this->assert($result['changed'], 'New group rights add change flag');
        $this->assert($result['merged'][5] === 'W', 'Existing W not lowered to R');
        $this->assert($result['merged'][9] === 'W', 'New W added');
        $this->assert($result['merged'][2] === 'R', 'Unrelated group preserved');
    }

    private function testMergeIblockNoopWhenAlreadyHigher(): void
    {
        $result = AccessMatrix::mergeIblockPermissions([7 => 'X'], [7 => 'W']);
        $this->assert(!$result['changed'], 'Idempotent when merged level not higher');
        $this->assert($result['merged'][7] === 'X', 'Keeps X over W');
    }

    private function testMergeFolderAuthAlias(): void
    {
        $rules = ['G2' => 'D', '@auth' => 'R'];
        $map = ['employer' => 6, 'boss' => 5];
        $expanded = AccessMatrix::expandFolderRules($rules, $map, ['employer', 'boss']);
        $this->assert($expanded[2] === 'D', 'Guest denied');
        $this->assert($expanded[6] === 'R', '@auth -> employer');
        $this->assert($expanded[5] === 'R', '@auth -> boss');
    }

    private function testMergeFolderProtectAdmin(): void
    {
        $current = [1 => 'X'];
        $additions = [1 => 'R'];
        $merged = AccessMatrix::mergeFolderPermissions($current, $additions, true);
        $this->assert(!$merged['changed'], 'Admin folder rights protected');
        $this->assert($merged['merged'][1] === 'X', 'Admin keeps X');
    }

    private function testMergeModuleLevel(): void
    {
        $result = AccessMatrix::mergeModuleLevel('main', 'P', 'V');
        $this->assert($result['changed'], 'Main level rises from P to V');
        $this->assert($result['level'] === 'V', 'Result level V');

        $noop = AccessMatrix::mergeModuleLevel('main', 'V', 'T');
        $this->assert(!$noop['changed'], 'Does not lower V to T');
        $this->assert($noop['level'] === 'V', 'Keeps V');
    }
}

exit((new AccessMatrixTest())->run());