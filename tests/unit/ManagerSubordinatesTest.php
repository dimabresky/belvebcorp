<?php

/**
 * Run: php tests/unit/ManagerSubordinatesTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Departments/ManagerSubordinates.php';
require_once __DIR__ . '/../../php_interface/include/classes/Departments/Groups.php';

use Belveb\Departments\ManagerSubordinates;

final class ManagerSubordinatesTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "Manager Subordinates Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testPlannedIncludesEmployerAndStaff();
        $this->testForbiddenNeverPlanned();
        $this->testSubordinatesNeedUpdate();
        $this->testMatrixIncludeParsing();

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

    private function testPlannedIncludesEmployerAndStaff(): void
    {
        $map = [
            'employer' => 6,
            'dept_595' => 55,
        ];
        $planned = ManagerSubordinates::plannedGroupIds(55, $map, ['employer']);
        $this->assert($planned === [6, 55], 'employer + staff sorted');
    }

    private function testForbiddenNeverPlanned(): void
    {
        $map = [
            'employer' => 6,
            'dept_1' => 10,
            'tech_support' => 9,
            'dept_manager' => 17,
        ];
        $planned = ManagerSubordinates::plannedGroupIds(10, $map, ['employer', 'tech_support', 'dept_manager']);
        $this->assert($planned === [6, 10], 'forbidden string ids skipped');
        $this->assert(!in_array(1, $planned, true), 'admin id 1 never included');
        $this->assert(!in_array(2, $planned, true), 'G2 never included');
    }

    private function testSubordinatesNeedUpdate(): void
    {
        $this->assert(
            ManagerSubordinates::subordinatesNeedUpdate([2, 55], [6, 55]),
            'G2 removed when employer added'
        );
        $this->assert(
            !ManagerSubordinates::subordinatesNeedUpdate([6, 55], [55, 6]),
            'order ignored'
        );
    }

    private function testMatrixIncludeParsing(): void
    {
        $matrix = [
            'dept_manager_subordinates' => [
                'include_string_ids' => ['employer', 'dept_manager'],
            ],
        ];
        $include = ManagerSubordinates::includeStringIdsFromMatrix($matrix);
        $this->assert($include === ['employer'], 'dept_manager stripped from include list');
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

exit((new ManagerSubordinatesTest())->run());