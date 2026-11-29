<?php

/**
 * Run: php tests/unit/IblockAdminGuardTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Access/IblockAdminGuard.php';

use Belveb\Access\IblockAdminGuard;

final class IblockAdminGuardTest
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "IblockAdminGuard Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testExplicitGrant();
        $this->testNoGrantWithoutRoleLine();
        $this->testDenyLetterIgnored();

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

    private function testExplicitGrant(): void
    {
        $rules = ['content_manager' => 'W', 'editor_career' => 'W', 'G2' => 'R'];
        $this->assert(
            IblockAdminGuard::hasExplicitGrantInRules($rules, ['content_manager']),
            'content_manager W grants admin'
        );
        $this->assert(
            IblockAdminGuard::hasExplicitGrantInRules($rules, ['editor_career']),
            'editor_career on own iblock'
        );
    }

    private function testNoGrantWithoutRoleLine(): void
    {
        $rules = ['G2' => 'R', 'shop_manager' => 'W'];
        $this->assert(
            !IblockAdminGuard::hasExplicitGrantInRules($rules, ['content_manager']),
            'content_manager denied when only G2/shop_manager in rules'
        );
        $this->assert(
            !IblockAdminGuard::hasExplicitGrantInRules($rules, ['editor_everest']),
            'resource editor without iblock line denied'
        );
    }

    private function testDenyLetterIgnored(): void
    {
        $rules = ['content_manager' => 'D', 'G2' => 'R'];
        $this->assert(
            !IblockAdminGuard::hasExplicitGrantInRules($rules, ['content_manager']),
            'Explicit D does not grant admin'
        );
    }
}

exit((new IblockAdminGuardTest())->run());