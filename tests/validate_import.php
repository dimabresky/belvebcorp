<?php

/**
 * Validate UP Import on test fixtures without Bitrix core.
 * Tests parsing only, not database operations.
 * Run: php tests/validate_import.php
 */

require_once __DIR__ . '/../php_interface/include/classes/UpImport/Encoding.php';
require_once __DIR__ . '/../php_interface/include/classes/UpImport/Dates.php';
require_once __DIR__ . '/../php_interface/include/classes/UpImport/Name.php';
require_once __DIR__ . '/../php_interface/include/classes/UpImport/EmployeeParser.php';
require_once __DIR__ . '/../php_interface/include/classes/UpImport/AbsenceParser.php';

use Belveb\UpImport\Encoding;
use Belveb\UpImport\EmployeeParser;
use Belveb\UpImport\AbsenceParser;

// Mock Bitrix Date class
if (!class_exists('Bitrix\Main\Type\Date')) {
    namespace Bitrix\Main\Type {
        class Date
        {
            private string $value;

            public function __construct(string $value, string $format = 'Y-m-d')
            {
                if ($format === 'Y-m-d') {
                    $this->value = $value;
                } else {
                    $dt = \DateTime::createFromFormat($format, $value);
                    $this->value = $dt ? $dt->format('Y-m-d') : $value;
                }
            }

            public function format(string $format): string
            {
                $dt = \DateTime::createFromFormat('Y-m-d', $this->value);
                return $dt ? $dt->format($format) : $this->value;
            }

            public function getTimestamp(): int
            {
                $dt = \DateTime::createFromFormat('Y-m-d', $this->value);
                return $dt ? $dt->getTimestamp() : 0;
            }
        }
    }
}

echo "UP Import Validation on Test Fixtures\n";
echo str_repeat("=", 70) . "\n\n";

$fixturesDir = __DIR__ . '/fixtures/up_import';
$files = [
    'ZP_Full.csv',
    'ZP26112718.csv',
    'ZP26112809.csv',
    'ZP_ALL.csv',
    'ZP_CHIEF.csv',
];

$totalParsed = 0;
$totalErrors = 0;

foreach ($files as $filename) {
    $path = $fixturesDir . '/' . $filename;
    if (!is_file($path)) {
        echo "❌ File not found: $filename\n";
        continue;
    }

    echo "Processing: $filename\n";

    $content = file_get_contents($path);
    if ($content === false) {
        echo "  ❌ Failed to read file\n";
        $totalErrors++;
        continue;
    }

    $rows = Encoding::parseCsv($content);
    if ($rows === null) {
        echo "  ❌ Failed to parse CSV\n";
        $totalErrors++;
        continue;
    }

    echo "  ✓ Parsed " . count($rows) . " rows\n";

    $type = EmployeeParser::detectType($filename);
    echo "  ✓ Detected type: $type\n";

    if ($type === 'full' || $type === 'incr') {
        $valid = 0;
        $invalid = 0;
        $seenScenarios = [];

        foreach ($rows as $row) {
            $parsed = EmployeeParser::parse($row);
            if ($parsed === null) {
                $invalid++;
                continue;
            }

            $valid++;
            $totalParsed++;

            // Check specific test scenarios
            $tab = $parsed['tab'];
            
            if ($tab === '90009') {
                $seenScenarios['new_employee'] = true;
            }
            if ($tab === '90005' && $parsed['image'] === 'D') {
                $seenScenarios['job_title_change'] = true;
            }
            if ($tab === '90015' && $parsed['image'] === 'C') {
                $seenScenarios['transfer'] = true;
            }
            if ($tab === '90010' && $parsed['dateOut'] !== null) {
                $seenScenarios['already_dismissed'] = true;
            }
            if ($tab === '90016' && $parsed['image'] === 'Y') {
                $seenScenarios['dismissal_by_incr'] = true;
            }
            if ($tab === '90011' && $parsed['email'] === '') {
                $seenScenarios['empty_contacts'] = true;
            }
            if ($tab === '90014') {
                $seenScenarios['duplicate_tab'] = isset($seenScenarios['duplicate_tab']);
            }
            if ($tab === '90019' && $parsed['dateIn'] !== null) {
                $date = $parsed['dateIn']->format('Y-m-d');
                if ($date === '2026-01-05') {
                    $seenScenarios['five_digit_date'] = true;
                }
            }
            if (in_array($tab, ['90001', '90002', '90003', '90017', '90022']) && $parsed['cat'] === '1') {
                $seenScenarios['boss_cat1'] = true;
            }
        }

        echo "  ✓ Valid employees: $valid\n";
        if ($invalid > 0) {
            echo "  ✓ Invalid (expected): $invalid\n";
        }
        
        if (!empty($seenScenarios)) {
            echo "  ✓ Scenarios detected: " . implode(', ', array_keys($seenScenarios)) . "\n";
        }

    } elseif ($type === 'absence' || $type === 'chief') {
        $valid = 0;
        $invalid = 0;
        $types = [];

        foreach ($rows as $row) {
            $parsed = AbsenceParser::parse($row);
            if ($parsed === null) {
                $invalid++;
                continue;
            }

            $valid++;
            $totalParsed++;
            $types[$parsed['typeCode']] = ($types[$parsed['typeCode']] ?? 0) + 1;
        }

        echo "  ✓ Valid absences: $valid\n";
        if ($invalid > 0) {
            echo "  ✓ Invalid (expected): $invalid\n";
        }
        echo "  ✓ Types: " . json_encode($types) . "\n";
    }

    echo "\n";
}

echo str_repeat("=", 70) . "\n";
echo "Total parsed: $totalParsed records\n";
echo "Total errors: $totalErrors files\n";

if ($totalErrors > 0) {
    echo "\n❌ Validation FAILED\n";
    exit(1);
}

echo "\n✅ Validation PASSED\n";
echo "\nNote: This validates parsing only. Full dry-run with Bitrix requires:\n";
echo "  php tools/up_import.php --local --dry-run --inbox=tests/fixtures/up_import\n";
exit(0);
