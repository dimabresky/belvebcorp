<?php

/**
 * Unit tests for UP Import classes (without Bitrix core).
 * Run: php tests/unit/UpImportTest.php
 */

// Load Bitrix mock stub BEFORE loading classes that depend on it
require_once __DIR__ . '/stubs/BitrixDate.php';

require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Encoding.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Dates.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Name.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/EmployeeParser.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/AbsenceParser.php';
require_once __DIR__ . '/stubs/BitrixUserSync.php';
require_once __DIR__ . '/../../php_interface/include/classes/UpImport/EmployeeSync.php';

use Belveb\UpImport\Encoding;
use Belveb\UpImport\EmployeeSync;
use Belveb\UpImport\Dates;
use Belveb\UpImport\Name;
use Belveb\UpImport\EmployeeParser;
use Belveb\UpImport\AbsenceParser;

class UpImportTest
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];

    public function run(): int
    {
        echo "UP Import Unit Tests\n";
        echo str_repeat("=", 50) . "\n\n";

        $this->testEncodingCp1251();
        $this->testEncodingUtf8();
        $this->testCsvParsing();
        $this->testDateParsing5Digit();
        $this->testDateParsing6Digit();
        $this->testDateParsingISO();
        $this->testDateParsingZero();
        $this->testDateParsingFuture();
        $this->testNameParsing();
        $this->testNameParsingDouble();
        $this->testNameParsingFilling();
        $this->testEmployeeParserEmptyTab();
        $this->testEmployeeParserEmptyFio();
        $this->testEmployeeParserImageCodes();
        $this->testFileTypeDetection();
        $this->testAbsenceTypeMappingSick();
        $this->testAbsenceTypeMappingVacation();
        $this->testAbsenceTypeMappingTrip();
        $this->testAbsenceTypeMappingTraining();
        $this->testAbsenceTypeMappingOther();
        $this->testTabNormalization();
        $this->testAgentGetReadyFiles();
        $this->testAgentLock();
        $this->testDepartmentMapNotFound();
        $this->testAbsenceSkipReasonBeginDateEndDate();
        $this->testDismissedEmployeeDetection();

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

    private function testEncodingCp1251(): void
    {
        $cp1251 = iconv('UTF-8', 'CP1251', 'Тест');
        $result = Encoding::toUtf8($cp1251);
        $this->assertEquals('Тест', $result, 'CP1251 to UTF-8 conversion');
    }

    private function testEncodingUtf8(): void
    {
        $utf8 = 'Тест';
        $result = Encoding::toUtf8($utf8);
        $this->assertEquals('Тест', $result, 'UTF-8 passthrough');
    }

    private function testCsvParsing(): void
    {
        $csv = "TabNumber;FIO;Image\n";
        $csv .= "90001;\"Тестов Алексей\";A\n";
        $csv .= "90002;\"Иванов Иван\";B;";
        
        $rows = Encoding::parseCsv($csv);
        $this->assert($rows !== null, 'CSV parsing succeeds');
        $this->assertEquals(2, count($rows), 'CSV row count');
        $this->assertEquals('90001', $rows[0]['TabNumber'], 'CSV field TabNumber');
        $this->assertEquals('Тестов Алексей', $rows[0]['FIO'], 'CSV field FIO');
    }

    private function testDateParsing5Digit(): void
    {
        $date = Dates::parse('50126');
        $this->assert($date !== null, 'Parse 5-digit date');
        $this->assertEquals('2026-01-05', $date->format('Y-m-d'), '50126 -> 2026-01-05');
    }

    private function testDateParsing6Digit(): void
    {
        $date = Dates::parse('070790');
        $this->assert($date !== null, 'Parse 6-digit date');
        $this->assertEquals('1990-07-07', $date->format('Y-m-d'), '070790 -> 1990-07-07');
    }

    private function testDateParsingISO(): void
    {
        $date = Dates::parse('2026-11-27');
        $this->assert($date !== null, 'Parse ISO date');
        $this->assertEquals('2026-11-27', $date->format('Y-m-d'), 'ISO date');
    }

    private function testDateParsingZero(): void
    {
        $this->assert(Dates::parse('0') === null, 'Parse "0" as null');
        $this->assert(Dates::parse('000000') === null, 'Parse "000000" as null');
        $this->assert(Dates::parse('') === null, 'Parse empty string as null');
    }

    private function testDateParsingFuture(): void
    {
        $future = new \Bitrix\Main\Type\Date('2030-12-31', 'Y-m-d');
        $this->assert(Dates::isTodayOrFuture($future), 'Future date is today or future');
        $this->assert(!Dates::isPast($future), 'Future date is not past');
    }

    private function testNameParsing(): void
    {
        $name = Name::parse('Иванов Иван Иванович');
        $this->assertEquals('Иванов', $name['LAST_NAME'], 'Last name');
        $this->assertEquals('Иван', $name['NAME'], 'First name');
        $this->assertEquals('Иванович', $name['SECOND_NAME'], 'Patronymic');
    }

    private function testNameParsingDouble(): void
    {
        $name = Name::parse('Иванов-Петров Иван Иванович');
        $this->assertEquals('Иванов-Петров', $name['LAST_NAME'], 'Double surname with hyphen');
    }

    private function testNameParsingFilling(): void
    {
        $result = Name::parseFilling('90001  Иванов Иван Иванович');
        $this->assertEquals('90001', $result['tab'], 'Extract tab from FIOFilling');
        $this->assertEquals('Иванов Иван Иванович', $result['fio'], 'Extract FIO from FIOFilling');

        $result2 = Name::parseFilling('Петров Петр Петрович');
        $this->assertEquals('', $result2['tab'], 'No tab in FIOFilling');
        $this->assertEquals('Петров Петр Петрович', $result2['fio'], 'FIO without tab');
    }

    private function testEmployeeParserEmptyTab(): void
    {
        $row = ['TabNumber' => '', 'FIO' => 'Тест'];
        $result = EmployeeParser::parse($row);
        $this->assert($result === null, 'Empty tab returns null');
    }

    private function testEmployeeParserEmptyFio(): void
    {
        $row = ['TabNumber' => '90001', 'FIO' => ''];
        $result = EmployeeParser::parse($row);
        $this->assert($result === null, 'Empty FIO returns null');
    }

    private function testEmployeeParserImageCodes(): void
    {
        $row = ['TabNumber' => '90001', 'FIO' => 'Тест', 'Image' => 'A'];
        $result = EmployeeParser::parse($row);
        $this->assertEquals('A', $result['image'], 'Image code A');

        $row['Image'] = 'Y';
        $result = EmployeeParser::parse($row);
        $this->assertEquals('Y', $result['image'], 'Image code Y (dismissal)');
    }

    private function testFileTypeDetection(): void
    {
        $this->assertEquals('full', EmployeeParser::detectType('ZP_Full.csv'), 'Detect full');
        $this->assertEquals('full', EmployeeParser::detectType('ZPFull.csv'), 'Detect ZPFULL');
        $this->assertEquals('incr', EmployeeParser::detectType('ZP26112718.csv'), 'Detect increment');
        $this->assertEquals('absence', EmployeeParser::detectType('ZP_ALL.csv'), 'Detect absence');
        $this->assertEquals('absence', EmployeeParser::detectType('ZP_All.csv'), 'Detect ZP_All');
        $this->assertEquals('chief', EmployeeParser::detectType('ZP_CHIEF.csv'), 'Detect chief');
        $this->assertEquals('chief', EmployeeParser::detectType('ZPChief.csv'), 'Detect ZPChief');
        $this->assertEquals('unknown', EmployeeParser::detectType('random.csv'), 'Detect unknown');
    }

    private function testAbsenceTypeMappingSick(): void
    {
        $this->assertEquals('sick', AbsenceParser::mapType('Больничный'), 'Map sick');
        $this->assertEquals('sick', AbsenceParser::mapType('больничный лист'), 'Map sick lowercase');
    }

    private function testAbsenceTypeMappingVacation(): void
    {
        $this->assertEquals('vacation', AbsenceParser::mapType('Отпуск'), 'Map vacation');
        $this->assertEquals('vacation', AbsenceParser::mapType('отпуск основной'), 'Map vacation lowercase');
    }

    private function testAbsenceTypeMappingTrip(): void
    {
        $this->assertEquals('trip', AbsenceParser::mapType('Командировка'), 'Map trip');
    }

    private function testAbsenceTypeMappingTraining(): void
    {
        $this->assertEquals('training', AbsenceParser::mapType('Обучение'), 'Map training');
    }

    private function testAbsenceTypeMappingOther(): void
    {
        $this->assertEquals('other', AbsenceParser::mapType('Донорский день'), 'Map other');
        $this->assertEquals('other', AbsenceParser::mapType('Unknown type'), 'Map unknown to other');
    }

    private function testTabNormalization(): void
    {
        $this->assertEquals('90001', EmployeeParser::normalizeTab('90001'), 'Normal tab');
        $this->assertEquals('90001', EmployeeParser::normalizeTab('090001'), 'Tab with leading zero');
        $this->assertEquals('90001', EmployeeParser::normalizeTab(' 090001 '), 'Tab with spaces');
        $this->assertEquals('', EmployeeParser::normalizeTab(''), 'Empty tab');
        $this->assertEquals('0', EmployeeParser::normalizeTab('0000'), 'All zeros');
    }

    private function testAgentGetReadyFiles(): void
    {
        $tmpDir = sys_get_temp_dir() . '/up_import_test_' . time();
        @mkdir($tmpDir, 0755, true);

        try {
            // Create test files with old mtime
            file_put_contents($tmpDir . '/file1.csv', 'test');
            file_put_contents($tmpDir . '/file2.CSV', 'test'); 
            file_put_contents($tmpDir . '/file3.csv.bak', 'test'); // Should be ignored
            file_put_contents($tmpDir . '/file4.txt', 'test');     // Should be ignored
            
            // Set old mtime (20 seconds ago) so files are "ready"
            $oldTime = time() - 20;
            touch($tmpDir . '/file1.csv', $oldTime);
            touch($tmpDir . '/file2.CSV', $oldTime);
            touch($tmpDir . '/file3.csv.bak', $oldTime);
            touch($tmpDir . '/file4.txt', $oldTime);

            // Create fresh file (should NOT be ready)
            file_put_contents($tmpDir . '/fresh.csv', 'test');

            // Load ImportAgent class
            require_once __DIR__ . '/../../php_interface/include/classes/UpImport/ImportAgent.php';
            $ready = \Belveb\UpImport\ImportAgent::getReadyFiles($tmpDir);

            // Should have file1.csv and file2.CSV only
            $this->assert(count($ready) === 2, 'Exactly 2 CSV files ready');
            $this->assert(in_array($tmpDir . '/file1.csv', $ready), 'file1.csv is ready');
            $this->assert(in_array($tmpDir . '/file2.CSV', $ready), 'file2.CSV is ready');
            $this->assert(!in_array($tmpDir . '/file3.csv.bak', $ready), '.bak files excluded');
            $this->assert(!in_array($tmpDir . '/file4.txt', $ready), 'Non-CSV files excluded');
            $this->assert(!in_array($tmpDir . '/fresh.csv', $ready), 'Fresh file excluded (too recent)');
        } finally {
            // Cleanup
            @unlink($tmpDir . '/file1.csv');
            @unlink($tmpDir . '/file2.CSV');
            @unlink($tmpDir . '/file3.csv.bak');
            @unlink($tmpDir . '/file4.txt');
            @unlink($tmpDir . '/fresh.csv');
            @rmdir($tmpDir);
        }
    }

    private function testAgentLock(): void
    {
        require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Importer.php';
        require_once __DIR__ . '/../../php_interface/include/classes/UpImport/ImportAgent.php';
        require_once __DIR__ . '/../../php_interface/include/classes/UpImport/Inbox.php';

        // Acquire lock
        $lock1 = \Belveb\UpImport\Importer::acquireLock();
        $this->assert($lock1 !== null, 'First lock acquired');
        $this->assert(is_resource($lock1), 'Lock is a resource');

        // Try to acquire again - should fail
        $lock2 = \Belveb\UpImport\Importer::acquireLock();
        $this->assert($lock2 === null, 'Second lock fails (already held)');

        // Release first lock
        \Belveb\UpImport\Importer::releaseLock($lock1);

        // Now should succeed
        $lock3 = \Belveb\UpImport\Importer::acquireLock();
        $this->assert($lock3 !== null, 'Lock acquired after release');

        // Cleanup
        \Belveb\UpImport\Importer::releaseLock($lock3);
    }

    private function testDepartmentMapNotFound(): void
    {
        require_once __DIR__ . '/../../php_interface/include/classes/UpImport/DepartmentMap.php';

        // Test that find returns expected structure with notFound flag
        // In test environment without Bitrix and without BELVEB_DEPARTMENTS_IBLOCK_ID, 
        // find() will return ['id' => null, 'notFound' => false] (no iblock configured)
        
        $result = \Belveb\UpImport\DepartmentMap::find('999999', 'Nonexistent Department', '90001');
        $this->assert(is_array($result), 'Result is an array');
        $this->assert(array_key_exists('id', $result), 'Result has id key');
        $this->assert(array_key_exists('notFound', $result), 'Result has notFound key');
        $this->assert($result['id'] === null, 'id is null when iblock not configured');
        $this->assert($result['notFound'] === false, 'notFound is false when iblock not configured');

        // Test empty indexZp - should not set notFound
        $result2 = \Belveb\UpImport\DepartmentMap::find('', 'Some Department', '90001');
        $this->assert($result2['notFound'] === false, 'notFound is false when indexZp is empty');
    }

    private function testAbsenceSkipReasonBeginDateEndDate(): void
    {
        // Test that detectAbsenceSkipReason uses BeginDate/EndDate
        // We can't call the private method directly, but we can verify the parser uses these fields
        require_once __DIR__ . '/../../php_interface/include/classes/UpImport/AbsenceParser.php';

        $row = [
            'TabNumber' => '90001',
            'NameDayOff' => 'Отпуск',
            'BeginDate' => '50126',  // Parser expects this
            'EndDate' => '100126',   // Parser expects this
            'Order' => '№123 от 01.01.2026',
            'FIOFilling' => '',
            'OrderFilling' => '',
            'BeginDateFilling' => '',
            'EndDateFilling' => '',
            'NamePostsFilling' => '',
        ];

        $result = \Belveb\UpImport\AbsenceParser::parse($row);
        $this->assert($result !== null, 'Absence parser uses BeginDate/EndDate');
        $this->assertEquals('90001', $result['tabNumber'], 'TabNumber parsed');
        $this->assertEquals('vacation', $result['typeCode'], 'Type code mapped');
        $this->assert($result['start'] instanceof \Bitrix\Main\Type\Date, 'Start date is Date object');
        $this->assertEquals('2026-01-05', $result['start']->format('Y-m-d'), 'Start date correct');
    }

    private function testDismissedEmployeeDetection(): void
    {
        $this->assert(
            EmployeeSync::isDismissedEmployee(['image' => 'Y', 'dateOut' => null]),
            'Image=Y is dismissed'
        );
        $this->assert(
            EmployeeSync::isDismissedEmployee([
                'image' => 'A',
                'dateOut' => new \Bitrix\Main\Type\Date('2020-01-01', 'Y-m-d'),
            ]),
            'Past DTEOUT is dismissed'
        );
        $this->assert(
            !EmployeeSync::isDismissedEmployee(['image' => 'A', 'dateOut' => null]),
            'Empty DTEOUT is not dismissed'
        );
        $this->assert(
            !EmployeeSync::isDismissedEmployee([
                'image' => 'A',
                'dateOut' => new \Bitrix\Main\Type\Date('2099-01-01', 'Y-m-d'),
            ]),
            'Future DTEOUT is not dismissed'
        );
        $this->assert(
            !EmployeeSync::isDismissedEmployee(['image' => 'A', 'dateOut' => new \Bitrix\Main\Type\Date()]),
            'Today DTEOUT is not dismissed'
        );
    }
}

$test = new UpImportTest();
exit($test->run());
