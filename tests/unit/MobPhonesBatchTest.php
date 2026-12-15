<?php

/**
 * Unit tests for Belveb\User\MobPhones::valuesForUsers batch map.
 * Run: php tests/unit/MobPhonesBatchTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';

use Belveb\User\MobPhones;

final class MobPhonesBatchTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "MobPhones batch Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testBatchResolver();
        $this->testEmptyIds();
        $this->testWiring();

        MobPhones::setBatchResolverForTests(null);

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
        MobPhones::setBatchResolverForTests(static function (array $ids): array {
            $out = [];
            foreach ($ids as $id) {
                $id = (int) $id;
                if ($id === 10) {
                    $out[10] = ['+375 (29) 811-11-01', '+375 (33) 822-22-02'];
                }
                if ($id === 20) {
                    $out[20] = ['+375 (29) 100-00-01'];
                }
            }

            return $out;
        });

        $map = MobPhones::valuesForUsers([10, 20, 30]);
        $this->assert(
            ($map[10] ?? []) === ['+375 (29) 811-11-01', '+375 (33) 822-22-02']
            && ($map[20] ?? []) === ['+375 (29) 100-00-01']
            && !isset($map[30]),
            'batch map returns rows per user id'
        );
        $this->assert(
            MobPhones::valuesForUser(10) === ['+375 (29) 811-11-01', '+375 (33) 822-22-02'],
            'valuesForUser delegates to batch loader'
        );

        $seen = [];
        MobPhones::setBatchResolverForTests(static function (array $ids) use (&$seen): array {
            $seen = $ids;

            return [];
        });
        MobPhones::valuesForUsers([5, 5, 0, -1, 7]);
        $this->assert($seen === [5, 7], 'batch loader receives unique positive ids');
    }

    private function testEmptyIds(): void
    {
        MobPhones::setBatchResolverForTests(static fn (): array => ['x' => ['1']]);
        $this->assert(MobPhones::valuesForUsers([]) === [], 'empty id list yields empty map');
    }

    private function testWiring(): void
    {
        $mob = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/User/MobPhones.php');
        $directory = (string) file_get_contents(__DIR__ . '/../../components/belveb/employers.directory/class.php');
        $employees = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/People/Employees.php');
        $search = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php');

        $this->assert(str_contains($mob, 'b_utm_user'), 'batch read targets utm table');
        $this->assert(str_contains($mob, 'valuesForUsers'), 'batch API exists');
        $this->assert(str_contains($directory, 'MobPhones::valuesForUsers'), 'directory batch-loads mob phones');
        $this->assert(str_contains($directory, 'canSeeMobile'), 'directory batch limited to visible mobiles');
        $this->assert(str_contains($employees, 'setMobPhonesBatch'), 'search post-filter uses batch map');
        $this->assert(str_contains($search, '$mobPhonesBatch'), 'DirectorySearch reads batch without per-user UF calls');
        $this->assert(
            !str_contains($search, 'valuesForUser'),
            'DirectorySearch phoneFieldValues does not call valuesForUser'
        );
    }
}

exit((new MobPhonesBatchTest())->run());