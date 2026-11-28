<?php

/**
 * Unit tests for DepartmentMap iblock lookup (requires Bitrix mock).
 * Run: php tests/unit/DepartmentMapTest.php
 */

require_once __DIR__ . '/stubs/BitrixDate.php';
require_once __DIR__ . '/stubs/BitrixElementTable.php';

require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Journal.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/DepartmentMap.php';

use Belveb\UpImport\DepartmentMap;

class DepartmentMapTest
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];

    public function run(): int
    {
        echo "DepartmentMap Unit Tests\n";
        echo str_repeat("=", 50) . "\n\n";

        $this->testIblockNotConfigured();
        $this->testMatchByXmlId();
        $this->testAmbiguousXmlId();
        $this->testDuplicateXmlIdSkipsName();
        $this->testFallbackByName();
        $this->testAmbiguousName();
        $this->testEmptyIndexZp();
        $this->testNotFound();
        $this->testNormalizedNameMatch();
        $this->testEmptyNameMatchesXmlId();
        $this->testGroupMapping();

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

    private function testMatchByXmlId(): void
    {
        define('BELVEB_DEPARTMENTS_IBLOCK_ID', 18);
        
        MockElementTable::setData([
            ['ID' => 100, 'XML_ID' => '1000', 'NAME' => 'IT Department', 'ACTIVE' => 'Y'],
            ['ID' => 101, 'XML_ID' => '2000', 'NAME' => 'HR Department', 'ACTIVE' => 'Y'],
        ]);

        DepartmentMap::reset();
        $result = DepartmentMap::find('1000', 'IT Department', '90001');
        
        $this->assertEquals(100, $result['id'], 'Match by XML_ID');
        $this->assertEquals(false, $result['notFound'], 'Found by XML_ID');
    }

    private function testAmbiguousXmlId(): void
    {
        MockElementTable::setData([
            ['ID' => 103, 'XML_ID' => '3000', 'NAME' => 'Department A', 'ACTIVE' => 'Y'],
            ['ID' => 104, 'XML_ID' => '3000', 'NAME' => 'Department B', 'ACTIVE' => 'Y'],
        ]);

        DepartmentMap::reset();
        $result = DepartmentMap::find('3000', 'Some Name', '90008');
        
        $this->assertEquals(null, $result['id'], 'Ambiguous XML_ID returns null');
        $this->assertEquals(true, $result['notFound'], 'Ambiguous XML_ID marked notFound');
    }

    private function testFallbackByName(): void
    {
        MockElementTable::setData([
            ['ID' => 100, 'XML_ID' => '1000', 'NAME' => 'IT Department', 'ACTIVE' => 'Y'],
            ['ID' => 102, 'XML_ID' => '', 'NAME' => 'Finance Department', 'ACTIVE' => 'Y'],
        ]);

        DepartmentMap::reset();
        $result = DepartmentMap::find('', 'Finance Department', '90002');
        
        $this->assertEquals(102, $result['id'], 'Fallback to NAME when XML_ID empty');
        $this->assertEquals(false, $result['notFound'], 'Found by NAME');
    }

    private function testAmbiguousName(): void
    {
        MockElementTable::setData([
            ['ID' => 103, 'XML_ID' => '', 'NAME' => 'Sales Department', 'ACTIVE' => 'Y'],
            ['ID' => 104, 'XML_ID' => '', 'NAME' => 'Sales Department', 'ACTIVE' => 'Y'],
        ]);

        DepartmentMap::reset();
        $result = DepartmentMap::find('', 'Sales Department', '90003');
        
        $this->assertEquals(null, $result['id'], 'Ambiguous NAME returns null');
        $this->assertEquals(false, $result['notFound'], 'Ambiguous is not marked notFound (indexZp empty)');
    }

    private function testEmptyIndexZp(): void
    {
        MockElementTable::setData([
            ['ID' => 100, 'XML_ID' => '1000', 'NAME' => 'IT Department', 'ACTIVE' => 'Y'],
        ]);

        DepartmentMap::reset();
        $result = DepartmentMap::find('', 'IT Department', '90001');
        
        $this->assertEquals(100, $result['id'], 'Match by NAME when IndexZP empty');
        $this->assertEquals(false, $result['notFound'], 'Empty IndexZP with match not marked notFound');
    }

    private function testNotFound(): void
    {
        MockElementTable::setData([
            ['ID' => 100, 'XML_ID' => '1000', 'NAME' => 'IT Department', 'ACTIVE' => 'Y'],
        ]);

        DepartmentMap::reset();
        $result = DepartmentMap::find('9999', 'Unknown Department', '90004');
        
        $this->assertEquals(null, $result['id'], 'Not found returns null');
        $this->assertEquals(true, $result['notFound'], 'Not found with IndexZP marked notFound');
    }

    private function testNormalizedNameMatch(): void
    {
        MockElementTable::setData([
            ['ID' => 105, 'XML_ID' => '', 'NAME' => 'Legal   Department', 'ACTIVE' => 'Y'],
        ]);

        DepartmentMap::reset();
        $result = DepartmentMap::find('', 'LEGAL DEPARTMENT', '90005');
        
        $this->assertEquals(105, $result['id'], 'Normalized NAME match (case + whitespace)');
        $this->assertEquals(false, $result['notFound'], 'Normalized match not marked notFound');
    }

    private function testDuplicateXmlIdSkipsName(): void
    {
        MockElementTable::setData([
            ['ID' => 103, 'XML_ID' => '3000', 'NAME' => 'Department A', 'ACTIVE' => 'Y'],
            ['ID' => 104, 'XML_ID' => '3000', 'NAME' => 'Department B', 'ACTIVE' => 'Y'],
        ]);

        DepartmentMap::reset();
        $result = DepartmentMap::find('3000', 'Department A', '90009');

        $this->assertEquals(null, $result['id'], 'Duplicate XML_ID does not fall through to NAME');
        $this->assertEquals(true, $result['notFound'], 'Duplicate XML_ID is unknown_department');
    }

    private function testEmptyNameMatchesXmlId(): void
    {
        MockElementTable::setData([
            ['ID' => 100, 'XML_ID' => '1000', 'NAME' => 'IT Department', 'ACTIVE' => 'Y'],
        ]);

        DepartmentMap::reset();
        $result = DepartmentMap::find('1000', '', '90006');

        $this->assertEquals(100, $result['id'], 'Empty name still matches XML_ID');
        $this->assertEquals(false, $result['notFound'], 'XML_ID match with empty name is found');

        $bothEmpty = DepartmentMap::find('', '   ', '90006');
        $this->assertEquals(null, $bothEmpty['id'], 'Empty IndexZP and name return null');
        $this->assertEquals(false, $bothEmpty['notFound'], 'Empty IndexZP and name are not unknown_department');
    }

    private function testIblockNotConfigured(): void
    {
        if (defined('BELVEB_DEPARTMENTS_IBLOCK_ID')) {
            $this->assert(false, 'BELVEB_DEPARTMENTS_IBLOCK_ID already defined');
            return;
        }

        $logDir = sys_get_temp_dir() . '/belveb-deptmap-' . getmypid();
        if (!defined('BELVEB_UP_LOG_DIR')) {
            define('BELVEB_UP_LOG_DIR', $logDir);
        }

        $warning = 'UP Import: BELVEB_DEPARTMENTS_IBLOCK_ID not set or invalid, skipping department assignment';
        $date = date('Y-m-d');
        $liveLog = BELVEB_UP_LOG_DIR . '/import_' . $date . '.log';
        $dryLog = BELVEB_UP_LOG_DIR . '/import_' . $date . '_dryrun.log';

        try {
            DepartmentMap::reset();
            $result = DepartmentMap::find('1000', 'Some Department', '90007');
            DepartmentMap::find('2000', 'Other Department', '90008');

            $this->assertEquals(null, $result['id'], 'No iblock configured returns null');
            $this->assertEquals(false, $result['notFound'], 'No iblock configured not marked notFound');

            $live = is_file($liveLog) ? (string) file_get_contents($liveLog) : '';
            $this->assert(substr_count($live, '[WARN]') === 1, 'Missing iblock writes one WARN');
            $this->assert(str_contains($live, $warning), 'WARN names the missing departments iblock');

            DepartmentMap::reset();
            DepartmentMap::find('1000', 'Some Department', '90007', true);

            $dry = is_file($dryLog) ? (string) file_get_contents($dryLog) : '';
            $liveAfter = is_file($liveLog) ? (string) file_get_contents($liveLog) : '';
            $this->assert(str_contains($dry, '[WARN]'), 'Dry-run WARN goes to the dry-run log');
            $this->assert(substr_count($liveAfter, '[WARN]') === 1, 'Dry-run does not append the live journal');
        } finally {
            if (is_file($liveLog)) {
                unlink($liveLog);
            }
            if (is_file($dryLog)) {
                unlink($dryLog);
            }
            if (is_dir($logDir)) {
                rmdir($logDir);
            }
        }
    }

    private function testGroupMapping(): void
    {
        $configFile = __DIR__ . '/../../php_interface/include/config/up_department_map.php';
        $originalExists = file_exists($configFile);
        $originalContent = $originalExists ? file_get_contents($configFile) : null;

        try {
            $testConfig = <<<'PHP'
<?php
return [
    '_group_1000|it department' => 'employer',
    '_group__name_hr department' => 'employer',
    '_group__index_3000' => 'employer',
];
PHP;
            file_put_contents($configFile, $testConfig);

            DepartmentMap::reset();

            $group1 = DepartmentMap::getGroup('1000', 'IT Department');
            $this->assertEquals('employer', $group1, 'Group by IndexZP|name');

            $group2 = DepartmentMap::getGroup('2000', 'HR Department');
            $this->assertEquals('employer', $group2, 'Group by _name_');

            $group3 = DepartmentMap::getGroup('3000', 'Unknown Name');
            $this->assertEquals('employer', $group3, 'Group by _index_');

            $group4 = DepartmentMap::getGroup('9999', 'Unknown Everything');
            $this->assertEquals('employer', $group4, 'Group fallback to employer');

        } finally {
            if ($originalExists && $originalContent !== null) {
                file_put_contents($configFile, $originalContent);
            } elseif (!$originalExists && file_exists($configFile)) {
                unlink($configFile);
            }
            DepartmentMap::reset();
        }
    }
}

$test = new DepartmentMapTest();
exit($test->run());
