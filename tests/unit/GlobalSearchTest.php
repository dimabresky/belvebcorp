<?php

/**
 * Unit tests for Belveb\Site\GlobalSearch helpers.
 * Run: php tests/unit/GlobalSearchTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Site/GlobalSearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/People/Employees.php';

use Belveb\Site\GlobalSearch;

final class GlobalSearchTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "GlobalSearch Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testNormalize();
        $this->testIsValidQuery();
        $this->testNormalizeResultUrl();
        $this->testSearchResultPriority();
        $this->testMergeSuggestItems();
        $this->testEmployeeSuggestWiring();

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
        $this->assert(GlobalSearch::normalize('  тест ') === 'тест', 'trim');
        $this->assert(GlobalSearch::normalize('%_поиск') === 'поиск', 'wildcards stripped');
        $this->assert(
            mb_strlen(GlobalSearch::normalize(str_repeat('а', 150))) === 100,
            'max length 100'
        );
    }

    private function testIsValidQuery(): void
    {
        $min = 2;
        $this->assert(GlobalSearch::isValidQuery('а', $min) === false, 'too short');
        $this->assert(GlobalSearch::isValidQuery('аб', $min) === true, 'min length');
        $this->assert(GlobalSearch::isValidQuery('   ', $min) === false, 'spaces only');
    }

    private function testNormalizeResultUrl(): void
    {
        $this->assert(
            GlobalSearch::normalizeResultUrl('/leisure/') === '/leisure/',
            'absolute path kept'
        );
        $this->assert(
            GlobalSearch::normalizeResultUrl('leisure/index.php') === '/leisure/index.php',
            'main module relative path'
        );
        $this->assert(
            GlobalSearch::normalizeResultUrl('about/index.php') === '/about/index.php',
            'nested relative path'
        );
        $this->assert(
            GlobalSearch::normalizeResultUrl('https://portal.example/leisure/', 'portal.example') === '/leisure/',
            'absolute same host'
        );
        $this->assert(
            GlobalSearch::normalizeResultUrl('https://other.example/leisure/', 'portal.example') === '',
            'foreign host rejected'
        );
        $this->assert(
            GlobalSearch::normalizeResultUrl('javascript:alert(1)') === '',
            'javascript rejected'
        );
    }

    private function testSearchResultPriority(): void
    {
        $iblock = ['MODULE_ID' => 'iblock', 'RANK' => 200, 'TITLE' => 'Ресурсы банка', 'URL' => '/news/1/'];
        $mainTitle = ['MODULE_ID' => 'main', 'RANK' => 5, 'TITLE' => 'Ресурсы', 'URL' => 'resources/index.php'];
        $mainWeak = ['MODULE_ID' => 'main', 'RANK' => 50, 'TITLE' => 'Страница', 'URL' => 'other/index.php'];

        $this->assert(
            GlobalSearch::searchResultPriority($mainTitle, 'ресурс')
            > GlobalSearch::searchResultPriority($iblock, 'ресурс'),
            'main title match beats high-rank iblock'
        );
        $this->assert(
            GlobalSearch::searchResultPriority($mainWeak, 'ресурс')
            > GlobalSearch::searchResultPriority($iblock, 'ресурс'),
            'main module boosted over iblock without title match'
        );
        $this->assert(
            GlobalSearch::searchResultPriority($iblock, 'ресурс') === 200,
            'iblock priority equals CSearch rank'
        );
    }

    private function testMergeSuggestItems(): void
    {
        $employee = [
            'title' => 'Иванов Иван',
            'url' => '/profile/1/',
            'context' => 'Аналитик',
            'type' => 'Работники',
        ];
        $page = [
            'title' => 'Новости',
            'url' => '/news/',
            'context' => '',
            'type' => 'Страница',
        ];

        $merged = GlobalSearch::mergeSuggestItems([$employee, $employee], [$page, $page], 3);
        $this->assert(count($merged) === 3, 'employees capped then site fills limit');
        $this->assert($merged[0]['type'] === 'Работники', 'employees first');
        $this->assert($merged[2]['url'] === '/news/', 'site item after employees');

        $tight = GlobalSearch::mergeSuggestItems([$employee], [$page], 2);
        $this->assert(count($tight) === 2, 'respects total limit');
    }

    private function testEmployeeSuggestWiring(): void
    {
        $globalSource = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/Site/GlobalSearch.php'
        );
        $this->assert(
            str_contains($globalSource, 'Employees::findByDirectoryQuery'),
            'header search employees use directory query pipeline'
        );
        $this->assert(
            str_contains($globalSource, "'context' => trim((string) (\$row['position'] ?? ''))"),
            'employee suggest context is position not phone'
        );
        $employeesSource = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/Employees.php'
        );
        $this->assert(
            str_contains($employeesSource, 'filterDirectoryResults'),
            'directory query applies mobile privacy before returning rows'
        );
    }
}

exit((new GlobalSearchTest())->run());