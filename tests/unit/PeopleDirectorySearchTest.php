<?php

/**
 * Unit tests for Belveb\People\DirectorySearch helpers.
 * Run: php tests/unit/PeopleDirectorySearchTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/People/MobPhoneUtmSearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/People/WorkPhoneUtmSearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/People/Employees.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php';

use Belveb\People\DirectorySearch;
use Belveb\People\Employees;
use Belveb\User\MobPhones;
use Belveb\User\WorkPhones;

final class PeopleDirectorySearchTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "People DirectorySearch Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testNormalize();
        $this->testDigits();
        $this->testStripPhoneFormatting();
        $this->testPhoneBranch();
        $this->testWorkDepartmentBranch();
        $this->testFormattedPhoneMatching();
        $this->testEmployeesHelpers();
        $this->testResolveQueryWildcards();
        $this->testExtraMobilePhoneMatching();
        $this->testExtraWorkPhoneMatching();
        $this->testPhoneFieldsStorageGuard();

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

    private function testNormalize(): void
    {
        $this->assert(DirectorySearch::normalize('  Иван ') === 'Иван', 'trim');
        $this->assert(DirectorySearch::normalize('%_') === '', 'wildcards stripped');
        $this->assert(mb_strlen(DirectorySearch::normalize(str_repeat('а', 120))) === 100, 'max length');
    }

    private function testDigits(): void
    {
        $this->assert(
            DirectorySearch::digits('+375 (17) 123-45-67') === '375171234567',
            'phone formatting tolerant digits'
        );
        $this->assert(DirectorySearch::digits('12-34') === '1234', 'inner extension digits');
    }

    private function testStripPhoneFormatting(): void
    {
        $stripped = DirectorySearch::stripPhoneFormatting('+375 (29) 123-45-67');
        $this->assert($stripped === '375291234567', 'strip separators like SQL runtime field');
    }

    private function testPhoneBranch(): void
    {
        $branch = DirectorySearch::phoneBranch('+375 17 234');
        $this->assert(($branch['LOGIC'] ?? '') === 'OR', 'phone branch logic OR');
        $work = false;
        $digitsField = false;
        foreach ($branch as $key => $part) {
            if (!is_int($key) || !is_array($part)) {
                continue;
            }
            if (($part['LOGIC'] ?? null) === 'OR') {
                foreach ($part as $subKey => $sub) {
                    if (!is_int($subKey) || !is_array($sub)) {
                        continue;
                    }
                    if (($sub['%=WORK_PHONE'] ?? null) === '+375 17 234') {
                        $work = true;
                    }
                    if (($sub['%=WORK_PHONE_DIGITS'] ?? null) === '%37517234%') {
                        $digitsField = true;
                    }
                }
            }
        }
        $this->assert($work && $digitsField, 'phone branch matches raw field and WORK_PHONE_DIGITS');
        $this->assert(DirectorySearch::phoneBranch('') === [], 'empty phone branch');
        $this->assert(DirectorySearch::needsPhoneDigitRuntime('291'), 'runtime needed for 3+ digits');
        $this->assert(
            DirectorySearch::phoneDigitsFieldName('WORK_PHONE') === 'WORK_PHONE_DIGITS',
            'runtime field alias'
        );
        $sql = DirectorySearch::phoneDigitsExpressionSql();
        foreach (DirectorySearch::PHONE_STRIP_CHARS as $char) {
            $this->assert(str_contains($sql, "REPLACE"), 'expression uses REPLACE');
            break;
        }
    }

    private function testWorkDepartmentBranch(): void
    {
        $branch = DirectorySearch::workDepartmentBranch('Дирекц');
        $this->assert(($branch['%=WORK_DEPARTMENT'] ?? '') === 'Дирекц', 'department substring');
        $this->assert(DirectorySearch::workDepartmentBranch('') === [], 'empty department branch');
    }

    private function testFormattedPhoneMatching(): void
    {
        $stored = '+375 (29) 123-45-67';
        $stripped = DirectorySearch::stripPhoneFormatting($stored);

        $this->assert(str_contains($stripped, '2912345'), 'contiguous digits found after strip');

        $innerStored = '12-34';
        $innerStripped = DirectorySearch::stripPhoneFormatting($innerStored);
        $this->assert(!str_contains($innerStripped, '124'), 'scattered 124 not contiguous in stripped inner');
        $this->assert(
            self::looseDigitPatternMatch($innerStripped, '124'),
            'spaced digit pattern falsely matches scattered digits'
        );

        $branch = DirectorySearch::phoneBranch('2912345');
        $needle = null;
        foreach ($branch as $key => $part) {
            if (!is_int($key) || !is_array($part) || ($part['LOGIC'] ?? null) !== 'OR') {
                continue;
            }
            foreach ($part as $subKey => $sub) {
                if (!is_int($subKey) || !is_array($sub)) {
                    continue;
                }
                $needle = $sub['%=WORK_PHONE_DIGITS'] ?? $needle;
            }
        }
        $this->assert($needle === '%2912345%', 'digit filter uses contiguous LIKE on runtime field');

        $this->assert(
            self::contiguousLikeMatch($stripped, '2912345'),
            'contiguous LIKE on stripped storage'
        );
        $this->assert(
            !self::contiguousLikeMatch($stripped, '219'),
            'scattered digit query does not match stripped storage'
        );
    }

    private static function contiguousLikeMatch(string $haystack, string $digits): bool
    {
        return str_contains($haystack, $digits);
    }

    private static function looseDigitPatternMatch(string $haystack, string $digits): bool
    {
        $pattern = '%' . implode('%', str_split($digits)) . '%';

        return self::sqlLikeMatch($haystack, $pattern);
    }

    private static function sqlLikeMatch(string $haystack, string $pattern): bool
    {
        $chunks = explode('%', $pattern);
        $offset = 0;
        foreach ($chunks as $chunk) {
            if ($chunk === '') {
                continue;
            }
            $pos = strpos($haystack, $chunk, $offset);
            if ($pos === false) {
                return false;
            }
            $offset = $pos + strlen($chunk);
        }

        return true;
    }

    private function testEmployeesHelpers(): void
    {
        $this->assert(
            Employees::displayName([
                'LAST_NAME' => 'Иванов',
                'NAME' => 'Иван',
                'SECOND_NAME' => 'Иванович',
            ]) === 'Иванов Иван Иванович',
            'displayName full'
        );
        $base = Employees::listFilter('');
        $this->assert(is_array($base) && ($base['=ACTIVE'] ?? '') === 'Y', 'listFilter empty -> base');
        $withQuery = Employees::listFilter('петров');
        $this->assert(is_array($withQuery) && count($withQuery) > count($base ?? []), 'listFilter adds search branch');
    }

    private function testExtraMobilePhoneMatching(): void
    {
        $user = [
            'PERSONAL_MOBILE' => '+375 29 100-00-01',
            'PERSONAL_PHONE' => '',
            MobPhones::FIELD => ['+375 (33) 222-33-44', '80291112233'],
        ];
        $fields = array_merge(DirectorySearch::MOBILE_PHONE_FIELDS, [MobPhones::FIELD]);
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '+375 (33) 222-33-44', $fields),
            'extra mobile raw format'
        );
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '332223344', $fields),
            'extra mobile digit fragment'
        );
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '29-111-22-33', $fields),
            'extra mobile 80-prefixed stored value'
        );
        $this->assert(
            !DirectorySearch::matchesPhoneFields($user, '170000000', $fields),
            'non-matching digits on mobile fields'
        );
    }

    private function testExtraWorkPhoneMatching(): void
    {
        $user = [
            'WORK_PHONE' => '+375 17 100-00-01',
            'UF_INNER_PHONE' => '',
            WorkPhones::FIELD => ['+375 (17) 811-11-01', '+375 (17) 822-22-02'],
        ];
        $fieldsWithUf = array_merge(DirectorySearch::WORK_PHONE_FIELDS, [WorkPhones::FIELD]);
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '+375 (17) 811-11-01', $fieldsWithUf),
            'extra work raw format'
        );
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '178111101', $fieldsWithUf),
            'extra work digit fragment'
        );
        $this->assert(
            DirectorySearch::matchesWorkPhoneFields($user, '17 100'),
            'primary work still matches workPhoneFields'
        );
        $this->assert(
            !DirectorySearch::matchesWorkPhoneFields($user, '291234567'),
            'non-matching digits on work fields'
        );
    }

    private function testPhoneFieldsStorageGuard(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php'
        );
        $this->assert(
            str_contains($source, 'MobPhones::storageReady()'),
            'phone search gates UF_MOB_PHONE on storageReady'
        );
        $this->assert(
            str_contains($source, 'WorkPhones::storageReady()'),
            'phone search gates UF_WORK_PHONE on storageReady'
        );
        $this->assert(
            str_contains($source, 'scalarPhoneFields') && str_contains($source, 'MobPhoneUtmSearch::filterBranch'),
            'extra mobile digit search uses b_utm_user branch instead of scalar runtime'
        );
        $this->assert(
            str_contains($source, 'WorkPhoneUtmSearch::filterBranch'),
            'extra work digit search uses b_utm_user branch'
        );
        $employeesSource = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/Employees.php'
        );
        $this->assert(
            str_contains($employeesSource, 'MobPhonesDisplay::appendSelect'),
            'directory suggest selects UF_MOB_PHONE when ready'
        );
        $this->assert(
            str_contains($employeesSource, 'WorkPhonesDisplay::appendSelect'),
            'directory suggest selects UF_WORK_PHONE when ready'
        );
        $this->assert(
            str_contains($employeesSource, 'matchesMobilePhoneFields'),
            'privacy filter includes extra mobile numbers'
        );
        $this->assert(
            str_contains($employeesSource, 'matchesWorkPhoneFields'),
            'privacy filter includes extra work numbers'
        );
        $searchSource = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/Search.php'
        );
        $this->assert(
            str_contains($searchSource, 'WorkPhonesDisplay::appendSelect'),
            'staff search selects UF_WORK_PHONE when ready'
        );
    }

    private function testResolveQueryWildcards(): void
    {
        $this->assert(DirectorySearch::resolveQuery('') === '', 'empty raw -> no search');
        $this->assert(DirectorySearch::resolveQuery('  ') === '', 'spaces only -> no search');
        $this->assert(DirectorySearch::resolveQuery('%%%') === null, 'wildcards only -> no matches');
        $this->assert(DirectorySearch::resolveQuery('%_%') === null, 'mixed wildcards -> no matches');
        $this->assert(Employees::listFilter('%%%') === null, 'listFilter wildcards -> null');
        $this->assert(Employees::listFilter('%_%') === null, 'listFilter wildcards mixed -> null');
    }
}

exit((new PeopleDirectorySearchTest())->run());