<?php

/**
 * Unit tests for UpImport Groups assignment.
 * Run: php tests/unit/GroupsTest.php
 */

require_once __DIR__ . '/stubs/BitrixUserGroup.php';

require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Groups.php';

use Belveb\UpImport\Groups;

class GroupsTest
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];

    private const EMPLOYER_ID = 2;
    private const BOSS_ID = 3;
    private const CUSTOM_EXTRA_ID = 10;

    public function run(): int
    {
        echo "Groups Unit Tests\n";
        echo str_repeat("=", 50) . "\n\n";

        $this->testIsBossByPosition();
        $this->testAssignEmployerAlways();
        $this->testAssignEmployerAndBoss();
        $this->testUpdateKeepsUnrelatedGroups();
        $this->testUpdateAddsEmployerAndBoss();
        $this->testUpdateKeepsBossWhenCatNoLongerBoss();
        $this->testNewUserGetsComputedGroupsAndDropsExtras();

        echo "\n" . str_repeat("=", 50) . "\n";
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
            echo ".";
        } else {
            $this->failed++;
            $this->failures[] = $message;
            echo "F";
        }
    }

    private function assertEquals($expected, $actual, string $message): void
    {
        $this->assert($expected === $actual, "$message (expected: " . var_export($expected, true) . ", got: " . var_export($actual, true) . ")");
    }

    private function resetMocks(): void
    {
        MockUserGroupTable::reset();
        Groups::reset();
    }

    private function testIsBossByPosition(): void
    {
        $this->assert(Groups::isBossByPosition('Начальник отдела'), 'Position with начальник');
        $this->assert(Groups::isBossByPosition('Заместитель директора') === false, 'Deputy excluded');
        $this->assert(Groups::isBossByPosition('Инженер') === false, 'Plain engineer not boss');
    }

    private function testAssignEmployerAlways(): void
    {
        $groups = Groups::assign('9999', 'Unknown', '', 'Инженер');
        $this->assertEquals([self::EMPLOYER_ID], $groups, 'Every row gets employer without boss');
    }

    private function testAssignEmployerAndBoss(): void
    {
        $groups = Groups::assign('1000', 'Dept', '1', 'Специалист');
        sort($groups);
        $expected = [self::EMPLOYER_ID, self::BOSS_ID];
        sort($expected);
        $this->assertEquals($expected, $groups, 'CAT=1 yields employer and boss');
    }

    private function testUpdateKeepsUnrelatedGroups(): void
    {
        $this->resetMocks();
        $userId = 42;
        MockUserGroupTable::setUserGroups($userId, [self::CUSTOM_EXTRA_ID, self::BOSS_ID]);

        Groups::syncUserGroups($userId, [self::EMPLOYER_ID], true);

        $after = MockUserGroupTable::groupsForUser($userId);
        sort($after);
        $expected = [self::BOSS_ID, self::CUSTOM_EXTRA_ID, self::EMPLOYER_ID];
        sort($expected);
        $this->assertEquals($expected, $after, 'Additive update keeps unrelated groups');
        $this->assert(MockUserGroupTable::deleted() === [], 'Additive update does not delete');
    }

    private function testUpdateAddsEmployerAndBoss(): void
    {
        $this->resetMocks();
        $userId = 43;
        MockUserGroupTable::setUserGroups($userId, [self::CUSTOM_EXTRA_ID]);

        $computed = Groups::assign('1000', 'Dept', '1', 'Руководитель');
        Groups::syncUserGroups($userId, $computed, true);

        $after = MockUserGroupTable::groupsForUser($userId);
        $this->assert(in_array(self::EMPLOYER_ID, $after, true), 'Update adds employer');
        $this->assert(in_array(self::BOSS_ID, $after, true), 'Update adds boss');
        $this->assert(in_array(self::CUSTOM_EXTRA_ID, $after, true), 'Update still has custom group');
    }

    private function testUpdateKeepsBossWhenCatNoLongerBoss(): void
    {
        $this->resetMocks();
        $userId = 44;
        MockUserGroupTable::setUserGroups($userId, [self::BOSS_ID, self::EMPLOYER_ID]);

        $computed = Groups::assign('1000', 'Dept', '', 'Специалист');
        $this->assert(!in_array(self::BOSS_ID, $computed, true), 'Computed set without CAT has no boss');

        Groups::syncUserGroups($userId, $computed, true);

        $after = MockUserGroupTable::groupsForUser($userId);
        $this->assert(in_array(self::BOSS_ID, $after, true), 'Existing boss kept when CAT empty');
        $this->assert(MockUserGroupTable::deleted() === [], 'No removals when CAT changes');
    }

    private function testNewUserGetsComputedGroupsAndDropsExtras(): void
    {
        $this->resetMocks();
        $userId = 45;
        MockUserGroupTable::setUserGroups($userId, [self::CUSTOM_EXTRA_ID, 4]);

        $computed = [self::EMPLOYER_ID];
        Groups::syncUserGroups($userId, $computed, false);

        $after = MockUserGroupTable::groupsForUser($userId);
        sort($after);
        $expected = [4, self::EMPLOYER_ID];
        sort($expected);
        $this->assertEquals($expected, $after, 'New user keeps editor_career and computed employer');
        $this->assert(!in_array(self::CUSTOM_EXTRA_ID, $after, true), 'New user drops unrelated extra group');
    }
}

$test = new GroupsTest();
exit($test->run());