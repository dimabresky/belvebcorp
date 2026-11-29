<?php

/**
 * Unit tests for setup_access.php CLI parsing.
 * Run: php tests/unit/SetupAccessCliTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Access/SetupAccessCli.php';

use Belveb\Access\SetupAccessCli;

final class SetupAccessCliTest
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var list<string> */
    private array $failures = [];

    private const REPO = '/srv/belvebcorp';

    public function run(): int
    {
        echo "SetupAccessCli Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testDefaultDryRun();
        $this->testApplyFlag();
        $this->testOnlyFlag();
        $this->testBareDumpIds();
        $this->testDumpIdsWithPath();
        $this->testDumpIdsAbsolutePath();
        $this->testUnknownFlag();
        $this->testDryRunIgnored();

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

    private function testDefaultDryRun(): void
    {
        $parsed = SetupAccessCli::parseArgv(['setup_access.php'], self::REPO);
        $this->assert($parsed['error'] === null, 'Empty argv besides script: no error');
        $this->assert($parsed['apply'] === false, 'Default is dry-run (apply false)');
        $this->assert($parsed['only'] === [], 'Default only empty');
        $this->assert($parsed['dumpIdsPath'] === null, 'No dump path by default');
    }

    private function testApplyFlag(): void
    {
        $parsed = SetupAccessCli::parseArgv(['setup_access.php', '--apply'], self::REPO);
        $this->assert($parsed['error'] === null, '--apply: no error');
        $this->assert($parsed['apply'] === true, '--apply sets apply');
    }

    private function testOnlyFlag(): void
    {
        $parsed = SetupAccessCli::parseArgv(
            ['setup_access.php', '--only=groups,folders'],
            self::REPO
        );
        $this->assert($parsed['error'] === null, '--only: no error');
        $this->assert($parsed['only'] === ['groups', 'folders'], '--only splits list');
    }

    private function testBareDumpIds(): void
    {
        $parsed = SetupAccessCli::parseArgv(['setup_access.php', '--dump-ids'], self::REPO);
        $expected = self::REPO . '/' . SetupAccessCli::DEFAULT_DUMP_IDS_RELATIVE;
        $this->assert($parsed['error'] === null, '--dump-ids: no error');
        $this->assert($parsed['dumpIdsPath'] === $expected, '--dump-ids default path');
    }

    private function testDumpIdsWithPath(): void
    {
        $parsed = SetupAccessCli::parseArgv(
            ['setup_access.php', '--dump-ids=out/custom.json'],
            self::REPO
        );
        $this->assert(
            $parsed['dumpIdsPath'] === self::REPO . '/out/custom.json',
            '--dump-ids= relative path'
        );
    }

    private function testDumpIdsAbsolutePath(): void
    {
        $parsed = SetupAccessCli::parseArgv(
            ['setup_access.php', '--dump-ids=/tmp/access-ids.json'],
            self::REPO
        );
        $this->assert($parsed['dumpIdsPath'] === '/tmp/access-ids.json', '--dump-ids= absolute path');
    }

    private function testUnknownFlag(): void
    {
        $parsed = SetupAccessCli::parseArgv(['setup_access.php', '--foo'], self::REPO);
        $this->assert($parsed['error'] !== null, '--foo yields error');
        $this->assert(str_contains((string) $parsed['error'], '--foo'), 'Error mentions flag');
        $this->assert(str_contains((string) $parsed['error'], '--apply'), 'Error hints known flags');
    }

    private function testDryRunIgnored(): void
    {
        $parsed = SetupAccessCli::parseArgv(['setup_access.php', '--dry-run', '--apply'], self::REPO);
        $this->assert($parsed['error'] === null, '--dry-run with --apply: no error');
        $this->assert($parsed['apply'] === true, '--apply still wins');
    }
}

exit((new SetupAccessCliTest())->run());