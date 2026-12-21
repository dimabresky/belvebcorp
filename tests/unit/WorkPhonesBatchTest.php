<?php

/**
 * Unit tests for Belveb\User\WorkPhones::valuesForUsers batch map.
 * Run: php tests/unit/WorkPhonesBatchTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php';

use Belveb\User\WorkPhones;

final class WorkPhonesBatchTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "WorkPhones batch Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testBatchResolver();
        $this->testEmptyIds();
        $this->testWiring();

        WorkPhones::setBatchResolverForTests(null);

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

    private function testBatchResolver(): void
    {
        WorkPhones::setBatchResolverForTests(static function (array $ids): array {
            $out = [];
            foreach ($ids as $id) {
                $id = (int) $id;
                if ($id === 10) {
                    $out[10] = ['+375 (17) 811-11-01', '+375 (17) 822-22-02'];
                }
                if ($id === 20) {
                    $out[20] = ['+375 (17) 100-00-01'];
                }
            }

            return $out;
        });

        $map = WorkPhones::valuesForUsers([10, 20, 30]);
        $this->assert(
            ($map[10] ?? []) === ['+375 (17) 811-11-01', '+375 (17) 822-22-02']
            && ($map[20] ?? []) === ['+375 (17) 100-00-01']
            && !isset($map[30]),
            'batch map returns rows per user id'
        );
        $this->assert(
            WorkPhones::valuesForUser(10) === ['+375 (17) 811-11-01', '+375 (17) 822-22-02'],
            'valuesForUser delegates to batch loader'
        );

        $seen = [];
        WorkPhones::setBatchResolverForTests(static function (array $ids) use (&$seen): array {
            $seen = $ids;

            return [];
        });
        WorkPhones::valuesForUsers([5, 5, 0, -1, 7]);
        $this->assert($seen === [5, 7], 'batch loader receives unique positive ids');
    }

    private function testEmptyIds(): void
    {
        WorkPhones::setBatchResolverForTests(static fn (): array => ['x' => ['1']]);
        $this->assert(WorkPhones::valuesForUsers([]) === [], 'empty id list yields empty map');
    }

    private function testWiring(): void
    {
        $work = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php');
        $installer = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/User/WorkPhoneInstaller.php');
        $include = (string) file_get_contents(__DIR__ . '/../../php_interface/include/include.php');
        $cli = (string) file_get_contents(__DIR__ . '/../../tools/create_work_phone_field.php');

        $this->assert(str_contains($work, 'b_utm_user'), 'batch read targets utm table');
        $this->assert(str_contains($work, 'valuesForUsers'), 'batch API exists');
        $this->assert(str_contains($work, 'UF_WORK_PHONE'), 'field constant');
        $this->assert(str_contains($installer, 'WorkPhones::FIELD'), 'installer uses WorkPhones field');
        $this->assert(str_contains($include, 'WorkPhones'), 'autoload registers WorkPhones');
        $this->assert(str_contains($include, 'WorkPhoneInstaller'), 'autoload registers WorkPhoneInstaller');
        $this->assert(str_contains($cli, 'WorkPhoneInstaller'), 'CLI uses installer');

        $directory = (string) file_get_contents(
            __DIR__ . '/../../components/belveb/employers.directory/class.php'
        );
        $this->assert(str_contains($directory, 'WorkPhones::valuesForUsers'), 'directory batch-loads work phones');
        $employees = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/Employees.php'
        );
        $search = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php'
        );
        $this->assert(str_contains($employees, 'setWorkPhonesBatch'), 'search post-filter uses work batch map');
        $this->assert(
            str_contains($search, '$workPhonesBatch'),
            'DirectorySearch reads work batch without per-user UF calls'
        );
    }
}

exit((new WorkPhonesBatchTest())->run());