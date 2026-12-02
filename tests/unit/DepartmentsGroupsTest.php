<?php

/**
 * Unit tests for Belveb\Departments\Groups planning helpers.
 * Run: php tests/unit/DepartmentsGroupsTest.php
 */

require_once __DIR__ . '/stubs/BitrixUserGroup.php';

if (!function_exists('belvebEnv')) {
    function belvebEnv(string $name): string
    {
        if ($name === 'BELVEB_ACCESS_PROTECTED_GROUP_STRING_IDS') {
            return 'admin';
        }

        return '';
    }
}

require_once __DIR__ . '/../../php_interface/include/classes/Departments/Groups.php';

use Belveb\Departments\Groups;
use Bitrix\Main\Config\Option;

final class DepartmentsGroupsTest
{
    private const MANAGER_GID = 100;
    private const ADMIN_GID = 1;

    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "Departments Groups Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testDeptStringIds();
        $this->testPlanStaffOnly();
        $this->testPlanManagerMembership();
        $this->testPlanSwitchesDepartment();
        $this->testCanDeptManagerEditUser();
        $this->testGlobalSubordinatesExcludeAdmin();
        $this->testMembershipDepartment();
        $this->testResolveFromGroups();
        $this->testScopedStringDetection();
        $this->testFilterDeptScopedSubordinates();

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

    private function resetMocks(): void
    {
        MockUserGroupTable::reset();
        Option::reset();
        Groups::resetCache();
    }

    private function testDeptStringIds(): void
    {
        $this->assert(Groups::staffStringId(12) === 'dept_12', 'staff string id');
        $this->assert(Groups::managerStringId(12) === 'dept_manager_12', 'manager string id');
    }

    private function testPlanStaffOnly(): void
    {
        $plan = Groups::planDeptMembership(
            5,
            false,
            [6, 99],
            ['employer', 'dept_5']
        );
        $this->assert($plan['add'] === [], 'already in dept_5');
        $this->assert($plan['remove'] === [], 'no removals');
    }

    private function testPlanManagerMembership(): void
    {
        $plan = Groups::planDeptMembership(
            7,
            true,
            [6, 200],
            ['employer', 'dept_manager_3']
        );
        $this->assert(in_array('dept_7', $plan['add'], true), 'add staff group token');
        $this->assert(in_array('dept_manager_7', $plan['add'], true), 'add scoped manager token');
        $this->assert($plan['remove'] === [200], 'drop wrong dept_manager_*');
    }

    private function testPlanSwitchesDepartment(): void
    {
        $plan = Groups::planDeptMembership(
            8,
            true,
            [10, 11, 12],
            ['dept_4', 'dept_manager_4', 'employer']
        );
        $this->assert($plan['remove'] === [10, 11], 'remove old dept groups');
        $this->assert(in_array('dept_8', $plan['add'], true), 'add new staff');
        $this->assert(in_array('dept_manager_8', $plan['add'], true), 'add new manager');
    }

    private function testCanDeptManagerEditUser(): void
    {
        $this->resetMocks();
        MockUserGroupTable::setUserGroups(10, [self::MANAGER_GID]);
        MockUserGroupTable::setUserGroups(11, [2]);
        MockUserGroupTable::setUserGroups(99, [self::ADMIN_GID]);

        $this->assert(Groups::canDeptManagerEditUser(10, 11), 'colleague allowed');
        $this->assert(Groups::canDeptManagerEditUser(10, 10), 'self allowed');
        $this->assert(!Groups::canDeptManagerEditUser(10, 99), 'admin target denied');
        $this->assert(!Groups::canDeptManagerEditUser(11, 10), 'non-manager denied');
    }

    private function testGlobalSubordinatesExcludeAdmin(): void
    {
        $this->resetMocks();
        $planned = Groups::globalDeptManagerSubordinateGroupIds();
        $this->assert(!in_array(self::ADMIN_GID, $planned, true), 'admin group excluded');
        $this->assert(in_array(2, $planned, true), 'employer included');
        $this->assert(in_array(self::MANAGER_GID, $planned, true), 'dept_manager group included');
    }

    private function testMembershipDepartment(): void
    {
        $row = ['UF_DEPARTMENT' => 42];
        $this->assert(Groups::membershipDepartmentId(1, $row) === 42, 'UF wins for colleague binding');
        $this->assert(
            Groups::membershipDepartmentId(1, ['UF_DEPARTMENT' => null], ['employer', 'dept_7']) === 7,
            'dept_* fallback when UF empty'
        );
    }

    private function testResolveFromGroups(): void
    {
        $this->assert(
            Groups::departmentIdFromGroupStringIds(['employer', 'dept_manager_42']) === 42,
            'dept_manager_* wins'
        );
        $this->assert(
            Groups::departmentIdFromGroupStringIds(['dept_77', 'boss']) === 77,
            'dept_* parsed'
        );
    }

    private function testScopedStringDetection(): void
    {
        $this->assert(Groups::isDeptScopedStringId('dept_1'), 'dept_ scoped');
        $this->assert(Groups::isDeptScopedStringId('dept_manager_1'), 'dept_manager_ scoped');
        $this->assert(!Groups::isDeptScopedStringId('dept_manager'), 'global manager not scoped');
    }

    private function testFilterDeptScopedSubordinates(): void
    {
        $staff = 19;
        $scoped = Groups::filterDeptScopedSubordinates([2, $staff], $staff);
        $this->assert($scoped === [$staff], 'only dept staff group kept');
        $this->assert(Groups::filterDeptScopedSubordinates([2], $staff) === [], 'G2 alone is not dept scope');
    }
}

exit((new DepartmentsGroupsTest())->run());