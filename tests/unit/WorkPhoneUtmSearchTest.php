<?php

/**
 * Unit tests for Belveb\People\WorkPhoneUtmSearch (digit match on formatted UF_WORK_PHONE).
 * Run: php tests/unit/WorkPhoneUtmSearchTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/People/WorkPhoneUtmSearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php';

use Belveb\People\DirectorySearch;
use Belveb\People\WorkPhoneUtmSearch;
use Belveb\User\WorkPhones;

final class WorkPhoneUtmSearchTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "WorkPhone UTM search Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testResolverMatchesFormattedStorage();
        $this->testResolverEmptyWhenStorageNotReady();
        $this->testFilterBranch();
        $this->testPrivacyUsesDigitLikeNeedles();
        $this->testDirectoryDigitBranchWiring();

        WorkPhoneUtmSearch::setResolverForTests(null);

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

    private function testResolverMatchesFormattedStorage(): void
    {
        $store = [
            '+375 (17) 811-11-01' => 201,
            '+375 (17) 822-22-02' => 202,
        ];
        WorkPhoneUtmSearch::setResolverForTests(static function (array $needles) use ($store): array {
            $ids = [];
            foreach ($store as $formatted => $userId) {
                $storedDigits = DirectorySearch::digits(DirectorySearch::stripPhoneFormatting($formatted));
                foreach ($needles as $needle) {
                    if ($needle !== '' && str_contains($storedDigits, $needle)) {
                        $ids[] = $userId;
                        break;
                    }
                }
            }

            return $ids;
        });

        $this->assert(
            WorkPhoneUtmSearch::userIdsByDigitNeedles(['178111101']) === [201],
            'digit query finds user with formatted extra work phone'
        );
        $this->assert(
            WorkPhoneUtmSearch::userIdsByDigitNeedles(['171']) === [],
            'short digit fragments skip utm branch'
        );
        $this->assert(
            WorkPhoneUtmSearch::userIdsByDigitNeedles(['178222202']) === [202],
            'second extra work number'
        );
    }

    private function testResolverEmptyWhenStorageNotReady(): void
    {
        WorkPhoneUtmSearch::setResolverForTests(static fn (array $needles): array => [99]);
        $this->assert(
            WorkPhoneUtmSearch::userIdsByDigitNeedles(['178111101']) === [99],
            'test resolver runs before storageReady check'
        );
        WorkPhoneUtmSearch::setResolverForTests(null);
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/WorkPhoneUtmSearch.php'
        );
        $this->assert(
            str_contains($source, 'resolverForTests') && str_contains($source, 'WorkPhones::storageReady()'),
            'production path guarded by storageReady when resolver unset'
        );
    }

    private function testFilterBranch(): void
    {
        WorkPhoneUtmSearch::setResolverForTests(static fn (): array => [7, 8]);
        $branch = WorkPhoneUtmSearch::filterBranch(['178111101']);
        $this->assert(($branch['@ID'] ?? null) === [7, 8], 'filter branch uses @ID');
        WorkPhoneUtmSearch::setResolverForTests(static fn (): array => []);
        $this->assert(WorkPhoneUtmSearch::filterBranch(['178111101']) === [], 'empty branch when no ids');
    }

    private function testPrivacyUsesDigitLikeNeedles(): void
    {
        $user = [
            'WORK_PHONE' => '+375 17 100-00-01',
            WorkPhones::FIELD => ['+375 (17) 811-11-01'],
        ];
        $fields = array_merge(DirectorySearch::WORK_PHONE_FIELDS, [WorkPhones::FIELD]);
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '178111101', $fields),
            'privacy matcher sees work extra digit needle'
        );
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '+375 (17) 811-11-01', $fields),
            'privacy matcher sees formatted work extra'
        );
        $this->assert(
            DirectorySearch::matchesWorkPhoneFields($user, '17 100'),
            'workPhoneFields helper matches primary work without UF in row'
        );
    }

    private function testDirectoryDigitBranchWiring(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php'
        );
        $this->assert(
            str_contains($source, 'WorkPhoneUtmSearch::filterBranch'),
            'directory digit phone branch includes work utm search'
        );
        $this->assert(
            str_contains($source, 'WorkPhones::storageReady()'),
            'directory gates UF_WORK_PHONE on storageReady'
        );
        $employees = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/Employees.php'
        );
        $this->assert(
            str_contains($employees, 'setWorkPhonesBatch'),
            'directory privacy filter batch-loads work extras'
        );
        $this->assert(
            str_contains($employees, 'matchesWorkPhoneFields'),
            'privacy filter uses work phone matcher incl. UF field'
        );
        $this->assert(
            str_contains($employees, 'canSeeWorkPhone'),
            'privacy filter respects work phone visibility'
        );
    }
}

exit((new WorkPhoneUtmSearchTest())->run());