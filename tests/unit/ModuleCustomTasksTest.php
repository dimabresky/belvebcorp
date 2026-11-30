<?php

/**
 * Run: php tests/unit/ModuleCustomTasksTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Access/ModuleCustomTasks.php';
require_once __DIR__ . '/../../php_interface/include/classes/Access/AccessMatrix.php';

use Belveb\Access\AccessMatrix;
use Belveb\Access\ModuleCustomTasks;

final class ModuleCustomTasksTest
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ModuleCustomTasks Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testOperationsNeedUpdate();
        $this->testAssignmentMap();
        $this->testTaskIdMismatchDetectsBuiltinR();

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

    private function testOperationsNeedUpdate(): void
    {
        $this->assert(
            ModuleCustomTasks::operationsNeedUpdate(['view_all_users'], ['view_all_users', 'view_event_log']),
            'Missing view_event_log triggers update'
        );
        $this->assert(
            !ModuleCustomTasks::operationsNeedUpdate(
                ModuleCustomTasks::MAIN_TECH_SUPPORT_OPERATIONS,
                ModuleCustomTasks::MAIN_TECH_SUPPORT_OPERATIONS
            ),
            'Same ops is noop'
        );
    }

    private function testAssignmentMap(): void
    {
        $matrix = [
            'module_custom_tasks' => [
                'main' => [
                    'belveb_main_tech_support' => [
                        'module_letter' => 'R',
                        'operations' => ['view_event_log'],
                        'groups' => ['tech_support'],
                    ],
                ],
            ],
        ];
        $map = ModuleCustomTasks::assignmentMapFromMatrix($matrix);
        $this->assert(isset($map['main:tech_support']), 'tech_support mapped');
        $this->assert($map['main:tech_support']['taskName'] === 'belveb_main_tech_support', 'Task name');
    }

    private function testTaskIdMismatchDetectsBuiltinR(): void
    {
        $builtinTaskId = 10;
        $customTaskId = 55;
        $needs = AccessMatrix::modulePermissionNeedsUpdate('R', 'R', 'R', true, $builtinTaskId, $customTaskId);
        $this->assert($needs['changed'], 'Same letter R but wrong task id needs set');

        $ok = AccessMatrix::modulePermissionNeedsUpdate('Q', 'Q', 'Q', true, $customTaskId, $customTaskId);
        $this->assert(!$ok['changed'], 'Custom task: persisted Q + task id aligned is noop');

        $wrongLetter = AccessMatrix::modulePermissionNeedsUpdate('R', 'Q', 'Q', true, $customTaskId, $customTaskId);
        $this->assert($wrongLetter['changed'], 'Custom task: b_module_group R vs expected Q needs set');

        $noopDespiteLogicalR = AccessMatrix::modulePermissionNeedsUpdate('Q', 'Q', 'Q', true, $customTaskId, $customTaskId);
        $this->assert(!$noopDespiteLogicalR['changed'], 'Not comparing logical R when task letter Q is set');
    }
}

exit((new ModuleCustomTasksTest())->run());