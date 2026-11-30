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
        $this->testApplyModuleLevelFromMatrix();
        $this->testApplyFolderRulesSetsDeny();
        $this->testApplyFolderRulesKeepsOthersAndAdmin();
        $this->testApplyFolderRulesIdempotent();
        $this->testExpandGuestDeny();
        $this->testExpandFolderRulesStarAndPlaceholder();
        $this->testAccessLocation();
        $this->testLabelPlaceholders();
        $this->testModulePermissionNeedsUpdate();
        $this->testMergeShowPanelForUsers();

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

    private function testApplyModuleLevelFromMatrix(): void
    {
        $lower = AccessMatrix::applyModuleLevelFromMatrix('T', 'R');
        $this->assert($lower['changed'], 'Matrix can lower tech_support T to R');
        $this->assert($lower['level'] === 'R', 'Result level R');

        $noop = AccessMatrix::applyModuleLevelFromMatrix('R', 'R');
        $this->assert(!$noop['changed'], 'Same level is noop');
    }

    private function testApplyFolderRulesSetsDeny(): void
    {
        // /employers/ before: inherits R for everybody ("*" = R written by the installer).
        $rules = AccessMatrix::expandFolderRules(
            AccessMatrix::expandGuestDeny(['G2' => 'D', '@auth' => 'R']),
            ['employer' => 6, 'boss' => 5],
            ['employer', 'boss']
        );
        $result = AccessMatrix::applyFolderRules(['*' => 'R'], $rules);
        $this->assert($result['changed'], 'Folder rules change the entry');
        $this->assert($result['merged'][2] === 'D', 'Guest group 2 set to D (not skipped as "lower")');
        $this->assert($result['merged']['*'] === 'D', '"*" set to D, so unlisted groups do not inherit R');
        $this->assert($result['merged'][6] === 'R' && $result['merged'][5] === 'R', 'employer and boss get R');
    }

    private function testApplyFolderRulesKeepsOthersAndAdmin(): void
    {
        // /bitrix/admin/: existing "*" = D and 1 = W must survive; only the role group is added.
        $current = ['*' => 'D', 1 => 'W', 8 => 'R'];
        $result = AccessMatrix::applyFolderRules($current, [7 => 'R', 1 => 'D'], true);
        $this->assert($result['merged']['*'] === 'D', 'Existing "*" kept');
        $this->assert($result['merged'][1] === 'W', 'Group 1 never touched');
        $this->assert($result['merged'][8] === 'R', 'Group not in the matrix kept');
        $this->assert($result['merged'][7] === 'R', 'Role group added');
    }

    private function testApplyFolderRulesIdempotent(): void
    {
        $first = AccessMatrix::applyFolderRules(['*' => 'R'], ['*' => 'D', 2 => 'D', 6 => 'R']);
        $second = AccessMatrix::applyFolderRules($first['merged'], ['*' => 'D', 2 => 'D', 6 => 'R']);
        $this->assert(!$second['changed'], 'Second run is noop');
    }

    private function testExpandGuestDeny(): void
    {
        $this->assert(AccessMatrix::expandGuestDeny(['G2' => 'D'])['*'] === 'D', 'G2=D adds *=D');
        $this->assert(!isset(AccessMatrix::expandGuestDeny(['G2' => 'R'])['*']), 'G2=R does not touch *');
        $this->assert(AccessMatrix::expandGuestDeny(['G2' => 'D', '*' => 'R'])['*'] === 'R', 'Explicit * wins');
    }

    private function testExpandFolderRulesStarAndPlaceholder(): void
    {
        $expanded = AccessMatrix::expandFolderRules(
            ['*' => 'D', 'G2' => 'R', 'editor_everest' => 'W', 'unknown' => 'W'],
            ['editor_everest' => -3],
            []
        );
        $this->assert($expanded['*'] === 'D', '"*" passes through');
        $this->assert($expanded[2] === 'R', 'G2 -> 2');
        $this->assert($expanded[-3] === 'W', 'Dry-run placeholder id is used');
        $this->assert(count($expanded) === 3, 'Unknown string id skipped');
    }

    private function testAccessLocation(): void
    {
        $employers = AccessMatrix::accessLocation('/www/', '/employers/');
        $this->assert($employers['file'] === '/www/.access.php' && $employers['key'] === 'employers', '/employers/ -> /.access.php[employers]');
        $admin = AccessMatrix::accessLocation('/www', '/bitrix/admin/');
        $this->assert($admin['file'] === '/www/bitrix/.access.php' && $admin['key'] === 'admin', '/bitrix/admin/ -> /bitrix/.access.php[admin]');
        $root = AccessMatrix::accessLocation('/www', '/');
        $this->assert($root['file'] === '/www/.access.php' && $root['key'] === '/', 'root -> /.access.php[/]');
        $logs = AccessMatrix::accessLocation('/www', '/upload/up/logs/');
        $this->assert($logs['file'] === '/www/upload/up/.access.php' && $logs['key'] === 'logs', 'nested folder');
    }

    private function testLabelPlaceholders(): void
    {
        $formatted = AccessMatrix::formatPermissions(
            AccessMatrix::labelPlaceholders([2 => 'R', -1 => 'W'], [-1 => 'new:editor_everest'])
        );
        $this->assert(str_contains($formatted, 'new:editor_everest=W'), 'Placeholder shown as new:<code>');
        $this->assert(str_contains($formatted, '2=R'), 'Real id kept');
    }

    private function testModulePermissionNeedsUpdate(): void
    {
        $letterOnly = AccessMatrix::modulePermissionNeedsUpdate('R', '', 'R', false);
        $this->assert(!$letterOnly['changed'], 'iblock: matching letter without task is noop');

        $missingTask = AccessMatrix::modulePermissionNeedsUpdate('R', '', 'R', true);
        $this->assert($missingTask['changed'], 'main/fileman: letter R without task needs set');

        $letterMismatch = AccessMatrix::modulePermissionNeedsUpdate('T', '', 'R', true);
        $this->assert($letterMismatch['changed'], 'Letter mismatch needs set');

        $taskMismatch = AccessMatrix::modulePermissionNeedsUpdate('R', 'T', 'R', true);
        $this->assert($taskMismatch['changed'], 'Task letter T vs desired R needs set');

        $aligned = AccessMatrix::modulePermissionNeedsUpdate('F', 'F', 'F', true);
        $this->assert(!$aligned['changed'], 'Letter and task F aligned');
    }

    private function testMergeShowPanelForUsers(): void
    {
        $result = AccessMatrix::mergeShowPanelForUsers(['G1', 'G7'], [28, 7]);
        $this->assert($result['changed'], 'New group ids add change');
        $this->assert(in_array('G28', $result['merged'], true), 'G28 merged');
        $this->assert(in_array('G1', $result['merged'], true), 'Existing G1 kept');
        $this->assert(!in_array('G7', $result['added'], true), 'G7 not duplicated in added');

        $noop = AccessMatrix::mergeShowPanelForUsers(['G7'], [7]);
        $this->assert(!$noop['changed'], 'Already present is noop');
    }
}

exit((new AccessMatrixTest())->run());