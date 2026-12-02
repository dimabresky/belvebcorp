<?php

/**
 * Static access matrix invariants (no Bitrix).
 * Run: php tests/unit/AccessMatrixStaticTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Access/ModuleCustomTasks.php';

use Belveb\Access\ModuleCustomTasks;

final class AccessMatrixStaticTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "Access Matrix Static Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $path = __DIR__ . '/../../tools/access_matrix.static.json';
        $raw = file_get_contents($path);
        $this->assert(is_string($raw) && $raw !== '', 'static matrix readable');
        $matrix = json_decode((string) $raw, true);
        $this->assert(is_array($matrix), 'static matrix JSON');

        $this->testTechSupportCustomTask($matrix);
        $this->testDeptManagerMainLevel($matrix);
        $this->testGuestFolderPolicy($matrix);
        $this->testGuestChecks();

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

    /**
     * @param array<string, mixed> $matrix
     */
    private function testTechSupportCustomTask(array $matrix): void
    {
        $main = $matrix['modules']['main'] ?? [];
        $this->assert(is_array($main), 'modules.main exists');
        $this->assert(($main['tech_support'] ?? '') === 'R', 'main tech_support logical letter R, not T');

        $defs = $matrix['module_custom_tasks']['main']['belveb_main_tech_support'] ?? null;
        $this->assert(is_array($defs), 'belveb_main_tech_support defined');
        $this->assert(($defs['task_letter'] ?? '') === 'Q', 'tech_support task letter Q');
        $groups = $defs['groups'] ?? [];
        $this->assert(is_array($groups) && in_array('tech_support', $groups, true), 'tech_support in custom task groups');

        $map = ModuleCustomTasks::assignmentMapFromMatrix($matrix);
        $this->assert(isset($map['main:tech_support']), 'assignment main:tech_support');
        $this->assert($map['main:tech_support']['taskLetter'] === 'Q', 'mapped task letter Q');
        $this->assert($map['main:tech_support']['logicalLetter'] === 'R', 'mapped logical R');
    }

    /**
     * @param array<string, mixed> $matrix
     */
    private function testDeptManagerMainLevel(array $matrix): void
    {
        $main = $matrix['modules']['main'] ?? [];
        $this->assert(($main['dept_manager'] ?? '') === 'V', 'global dept_manager main V');
    }

    /**
     * Guest reads only /, /about/ (except chronicle and obedineniya) and /leisure/.
     * Root must not set "*": that letter would close every section.
     *
     * @param array<string, mixed> $matrix
     */
    private function testGuestFolderPolicy(array $matrix): void
    {
        $folders = $matrix['folders'] ?? null;
        $this->assert(is_array($folders), 'folders exist');
        if (!is_array($folders)) {
            return;
        }

        foreach (['/', '/about/', '/leisure/', '/auth/'] as $path) {
            $rules = $folders[$path] ?? null;
            $this->assert(is_array($rules), $path . ' folder rule');
            $this->assert(is_array($rules) && ($rules['G2'] ?? '') === 'R', $path . ' G2=R');
            $this->assert(is_array($rules) && !isset($rules['*']), $path . ' does not set *');
        }

        $closed = [
            '/news/',
            '/discount/',
            '/departments/',
            '/shop/',
            '/canteen/',
            '/resources/',
            '/about/chronicle/',
            '/about/obedineniya/',
            '/resources/everest/',
            '/resources/blagopoluchie/',
            '/resources/belvebvolna/',
            '/resources/edi/',
            '/resources/blagotvoritelnost/',
            '/employers/',
            '/profile/',
            '/booking/',
            '/surveys/',
        ];
        foreach ($closed as $path) {
            $rules = $folders[$path] ?? null;
            $this->assert(is_array($rules) && ($rules['G2'] ?? '') === 'D', $path . ' G2=D');
            $this->assert(is_array($rules) && ($rules['@auth'] ?? '') === 'R', $path . ' @auth=R');
        }

        $editors = [
            '/resources/everest/' => 'editor_everest',
            '/resources/blagopoluchie/' => 'editor_wellbeing',
            '/resources/belvebvolna/' => 'editor_teambuilding',
            '/resources/edi/' => 'editor_edi',
            '/resources/blagotvoritelnost/' => 'editor_charity',
        ];
        foreach ($editors as $path => $group) {
            $rules = $folders[$path] ?? [];
            $this->assert(is_array($rules) && ($rules[$group] ?? '') === 'W', $path . ' ' . $group . '=W');
        }
    }

    private function testGuestChecks(): void
    {
        $path = __DIR__ . '/../../config/access_matrix.json';
        $raw = file_get_contents($path);
        $this->assert(is_string($raw) && $raw !== '', 'generated matrix readable');
        $matrix = json_decode((string) $raw, true);
        $this->assert(is_array($matrix) && is_array($matrix['checks'] ?? null), 'generated checks');
        if (!is_array($matrix) || !is_array($matrix['checks'] ?? null)) {
            return;
        }

        $allow = [];
        $deny = [];
        foreach ($matrix['checks'] as $check) {
            if (!is_array($check) || ($check['role'] ?? '') !== 'GUEST' || ($check['kind'] ?? '') !== 'public') {
                continue;
            }
            $url = (string) ($check['url'] ?? '');
            if (($check['expect'] ?? '') === 'allow') {
                $allow[] = $url;
            }
            if (($check['expect'] ?? '') === 'deny') {
                $deny[] = $url;
            }
        }
        sort($allow);
        $expectedAllow = [
            '/',
            '/about/',
            '/about/board/',
            '/about/holding/',
            '/about/strategy-mission/',
            '/about/supervisors/',
            '/leisure/',
        ];
        sort($expectedAllow);
        $this->assert($allow === $expectedAllow, 'guest public allow list');

        foreach (
            [
                '/news/',
                '/shop/',
                '/discount/',
                '/departments/',
                '/canteen/',
                '/resources/',
                '/resources/everest/',
                '/resources/blagopoluchie/',
                '/resources/belvebvolna/',
                '/resources/edi/',
                '/resources/blagotvoritelnost/',
                '/about/chronicle/',
                '/about/obedineniya/',
                '/employers/',
                '/profile/',
                '/booking/',
                '/surveys/',
            ] as $url
        ) {
            $this->assert(in_array($url, $deny, true), 'guest denies ' . $url);
        }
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
}

exit((new AccessMatrixStaticTest())->run());