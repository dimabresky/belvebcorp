<?php

/**
 * Unit tests for Belveb\Awards\Access group configuration (TZ-3).
 * Run: php tests/unit/AwardsAccessTest.php
 */

final class AwardsAccessTest
{
    private int $passed = 0;

    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    private const ACCESS_FILE = __DIR__ . '/../../php_interface/include/classes/Awards/Access.php';

    public function run(): int
    {
        echo "Awards Access Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testGroupsConstant();
        $this->testMatrixAwardsListCheckHasNoTz3Gate();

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

    private function testGroupsConstant(): void
    {
        $source = file_get_contents(self::ACCESS_FILE);
        if ($source === false) {
            $this->assert(false, 'Cannot read Awards/Access.php');
            return;
        }

        if (!preg_match('/public const GROUPS = (\[.*?\]);/s', $source, $matches)) {
            $this->assert(false, 'GROUPS constant not found in Access.php');
            return;
        }

        $groups = null;
        try {
            $groups = eval('return ' . $matches[1] . ';');
        } catch (Throwable) {
            $this->assert(false, 'GROUPS constant is not a valid PHP array literal');
            return;
        }

        $this->assert($groups === ['editor_awards'], 'GROUPS must be [editor_awards]');
    }

    private function testMatrixAwardsListCheckHasNoTz3Gate(): void
    {
        $path = __DIR__ . '/../../config/access_matrix.json';
        $raw = file_get_contents($path);
        if ($raw === false) {
            $this->assert(false, 'Cannot read access_matrix.json');
            return;
        }

        $matrix = json_decode($raw, true);
        if (!is_array($matrix) || !is_array($matrix['checks'] ?? null)) {
            $this->assert(false, 'access_matrix.json has no checks array');
            return;
        }

        $foundEditorAllow = false;
        foreach ($matrix['checks'] as $check) {
            if (!is_array($check) || ($check['id'] ?? '') !== 'editor_awards-427') {
                continue;
            }
            $foundEditorAllow = true;
            $this->assert(($check['expect'] ?? '') === 'allow', 'editor_awards-427 expect allow');
            $this->assert(!isset($check['requires']), 'editor_awards-427 must not require TZ-3 gate');
            $this->assert(
                ($check['url'] ?? '') === '/bitrix/admin/belveb_awards_list.php?lang=ru',
                'editor_awards-427 URL'
            );
        }

        $this->assert($foundEditorAllow, 'editor_awards-427 check present in matrix');

        $userDeny = false;
        foreach ($matrix['checks'] as $check) {
            if (is_array($check) && ($check['id'] ?? '') === 'user-397') {
                $userDeny = ($check['expect'] ?? '') === 'deny';
            }
        }
        $this->assert($userDeny, 'user-397 must deny belveb_awards_list');
    }
}

exit((new AwardsAccessTest())->run());