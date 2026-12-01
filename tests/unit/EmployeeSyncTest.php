<?php

/**
 * Unit tests for EmployeeSync dismissal rules (Bitrix mocked).
 * Run: php tests/unit/EmployeeSyncTest.php
 */

define('BELVEB_SKIP_DEPT_GROUP_SYNC', true);

require_once __DIR__ . '/stubs/BitrixDate.php';
require_once __DIR__ . '/stubs/BitrixUserSync.php';
require_once __DIR__ . '/stubs/BitrixUserGroup.php';
require_once __DIR__ . '/stubs/BitrixElementTable.php';

require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Dates.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/DepartmentMap.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Groups.php';
require_once __DIR__ . '/../../php_interface/include/classes/Awards/Employee.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/EmployeeSync.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Report.php';

use Belveb\UpImport\EmployeeSync;
use Belveb\UpImport\Report;
use Bitrix\Main\Type\Date;

class EmployeeSyncTest
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];

    public function run(): int
    {
        echo "EmployeeSync Unit Tests\n";
        echo str_repeat("=", 50) . "\n\n";

        $this->testNewDismissedImageYSkipped();
        $this->testNewDismissedPastDteoutSkipped();
        $this->testNewFutureDteoutCreated();
        $this->testNewEmptyDteoutCreated();
        $this->testNewTodayDteoutCreated();
        $this->testExistingDismissedDeactivated();
        $this->testDryRunDismissedSkipped();
        $this->testDryRunActiveWouldCreate();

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

    /**
     * @return array<string, mixed>
     */
    private function baseParsed(): array
    {
        return [
            'tab' => '91001',
            'lastName' => 'Тестов',
            'name' => 'Тест',
            'secondName' => '',
            'image' => 'A',
            'position' => 'Сотрудник',
            'dateIn' => null,
            'dateOut' => null,
            'birthday' => null,
            'indexZp' => '12345',
            'leaf' => '',
            'cat' => '',
        ];
    }

    private function testNewDismissedImageYSkipped(): void
    {
        MockUserSync::reset();
        $parsed = $this->baseParsed();
        $parsed['image'] = 'Y';

        $result = EmployeeSync::sync($parsed, false);
        $this->assertEquals('skipped', $result['action'], 'New + Image=Y → skipped');
        $this->assertEquals('dismissed_new', $result['error'], 'Error code dismissed_new');
        $this->assert(!MockUserSync::wasAddCalled(), 'User Add not called');
    }

    private function testNewDismissedPastDteoutSkipped(): void
    {
        MockUserSync::reset();
        $parsed = $this->baseParsed();
        $parsed['tab'] = '91002';
        $parsed['dateOut'] = new Date('2020-01-01', 'Y-m-d');

        $result = EmployeeSync::sync($parsed, false);
        $this->assertEquals('skipped', $result['action'], 'New + past DTEOUT → skipped');
        $this->assertEquals('dismissed_new', $result['error'], 'Past DTEOUT error code');
        $this->assert(!MockUserSync::wasAddCalled(), 'No create on past DTEOUT');
    }

    private function testNewFutureDteoutCreated(): void
    {
        MockUserSync::reset();
        $parsed = $this->baseParsed();
        $parsed['tab'] = '91003';
        $parsed['dateOut'] = new Date('2099-12-31', 'Y-m-d');

        $result = EmployeeSync::sync($parsed, false);
        $this->assertEquals('created', $result['action'], 'New + future DTEOUT → created');
        $this->assert(MockUserSync::wasAddCalled(), 'User Add called for future DTEOUT');
    }

    private function testNewEmptyDteoutCreated(): void
    {
        MockUserSync::reset();
        $parsed = $this->baseParsed();
        $parsed['tab'] = '91004';
        $parsed['dateOut'] = null;

        $result = EmployeeSync::sync($parsed, false);
        $this->assertEquals('created', $result['action'], 'New + empty DTEOUT → created');
    }

    private function testNewTodayDteoutCreated(): void
    {
        MockUserSync::reset();
        $parsed = $this->baseParsed();
        $parsed['tab'] = '91005';
        $parsed['dateOut'] = new Date();

        $result = EmployeeSync::sync($parsed, false);
        $this->assertEquals('created', $result['action'], 'New + today DTEOUT → created');
    }

    private function testExistingDismissedDeactivated(): void
    {
        MockUserSync::reset();
        MockUserSync::setUsers([
            [
                'ID' => 100,
                'ACTIVE' => 'Y',
                'UF_TABEL_NUM' => '91006',
                'UF_UP_MANUAL_DEACTIVATED' => null,
            ],
        ]);

        $parsed = $this->baseParsed();
        $parsed['tab'] = '91006';
        $parsed['image'] = 'Y';

        $result = EmployeeSync::sync($parsed, false);
        $this->assertEquals('deactivated', $result['action'], 'Existing + Image=Y → deactivated');
        $this->assert(!MockUserSync::wasAddCalled(), 'Existing user not created');
    }

    private function testDryRunDismissedSkipped(): void
    {
        MockUserSync::reset();
        $parsed = $this->baseParsed();
        $parsed['tab'] = '91007';
        $parsed['image'] = 'Y';

        $report = new Report();
        $result = EmployeeSync::sync($parsed, true);
        if (($result['error'] ?? '') === 'dismissed_new') {
            $result['error'] = 'dismissed_new:' . ($parsed['indexZp'] ?? '');
        }
        $result['tab'] = $parsed['tab'];
        $report->recordEmployee($result);

        $summary = $report->getSummary();
        $this->assertEquals(1, $summary['counters']['skipped'], 'Dry-run skipped count');
        $this->assertEquals(0, $summary['counters']['created'], 'Dry-run no created');
        $this->assert(!MockUserSync::wasAddCalled(), 'Dry-run no DB writes');
        $this->assertEquals('dismissed_new:12345', $summary['errors'][0]['error'] ?? '', 'Dry-run error with IndexZP');
    }

    private function testDryRunActiveWouldCreate(): void
    {
        MockUserSync::reset();
        $parsed = $this->baseParsed();
        $parsed['tab'] = '91008';

        $report = new Report();
        $result = EmployeeSync::sync($parsed, true);
        $result['tab'] = $parsed['tab'];
        $report->recordEmployee($result);

        $summary = $report->getSummary();
        $this->assertEquals(1, $summary['counters']['created'], 'Dry-run active row counted created');
        $this->assert(!MockUserSync::wasAddCalled(), 'Dry-run still no Add');
    }
}

$test = new EmployeeSyncTest();
exit($test->run());