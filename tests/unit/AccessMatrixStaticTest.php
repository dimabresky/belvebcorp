<?php

/**
 * Static access matrix invariants (no Bitrix).
 * Run: php tests/unit/AccessMatrixStaticTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Access/ModuleCustomTasks.php';

use Belveb\Access\ModuleCustomTasks;

final class AccessMatrixStaticTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "Access Matrix Static Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $path = __DIR__ . '/../../tools/access_matrix.static.json';
        $raw = file_get_contents($path);
        $this->assert(is_string($raw) && $raw !== '', 'static matrix readable');
        $matrix = json_decode((string) $raw, true);
        $this->assert(is_array($matrix), 'static matrix JSON');

        $this->testTechSupportCustomTask($matrix);
        $this->testDeptManagerMainLevel($matrix);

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

    /**
     * @param array<string, mixed> $matrix
     */
    private function testTechSupportCustomTask(array $matrix): void
    {
        $main = $matrix['modules']['main'] ?? [];
        $this->assert(is_array($main), 'modules.main exists');
        $this->assert(($main['tech_support'] ?? '') === 'R', 'main tech_support logical letter R, not T');

        $defs = $matrix['module_custom_tasks']['main']['belveb_main_tech_support'] ?? null;
        $this->assert(is_array($defs), 'belveb_main_tech_support defined');
        $this->assert(($defs['task_letter'] ?? '') === 'Q', 'tech_support task letter Q');
        $groups = $defs['groups'] ?? [];
        $this->assert(is_array($groups) && in_array('tech_support', $groups, true), 'tech_support in custom task groups');

        $map = ModuleCustomTasks::assignmentMapFromMatrix($matrix);
        $this->assert(isset($map['main:tech_support']), 'assignment main:tech_support');
        $this->assert($map['main:tech_support']['taskLetter'] === 'Q', 'mapped task letter Q');
        $this->assert($map['main:tech_support']['logicalLetter'] === 'R', 'mapped logical R');
    }

    /**
     * @param array<string, mixed> $matrix
     */
    private function testDeptManagerMainLevel(array $matrix): void
    {
        $main = $matrix['modules']['main'] ?? [];
        $this->assert(($main['dept_manager'] ?? '') === 'T', 'global dept_manager main T');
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
}

exit((new AccessMatrixStaticTest())->run());