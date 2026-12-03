<?php

/**
 * Unit tests for Belveb\Site\SectionPageIndex.
 * Run: php tests/unit/SectionPageIndexTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Site/SectionPageIndex.php';

use Belveb\Site\SectionPageIndex;

final class SectionPageIndexTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "SectionPageIndex Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testIndexContainsLiteralSetTitle();
        $this->testCommittedFilesMatchGenerator();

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

    private function testIndexContainsLiteralSetTitle(): void
    {
        foreach (SectionPageIndex::SECTION_CODES as $code) {
            $php = SectionPageIndex::indexPhp($code);
            $def = SectionPageIndex::definition($code);
            $this->assert(is_string($php) && $php !== '', $code . ' generator returns body');
            if (!is_array($def)) {
                continue;
            }
            $literal = var_export((string) $def['title'], true);
            $this->assert(
                is_string($php) && str_contains($php, '$APPLICATION->SetTitle(' . $literal . ')'),
                $code . ' SetTitle uses string literal'
            );
            $this->assert(
                is_string($php) && !str_contains($php, 'GetMessage(') && !str_contains($php, 'Loc::getMessage('),
                $code . ' no dynamic title call'
            );
        }
    }

    private function testCommittedFilesMatchGenerator(): void
    {
        $root = realpath(__DIR__ . '/../../public_pages');
        foreach (SectionPageIndex::SECTION_CODES as $code) {
            $path = $root . '/' . $code . '/index.php';
            $generated = SectionPageIndex::indexPhp($code);
            if (!is_string($generated) || !is_file($path)) {
                $this->assert(false, $code . ' missing public_pages file');
                continue;
            }
            $committed = (string) file_get_contents($path);
            $this->assert(
                hash('sha256', $committed) === hash('sha256', $generated),
                $code . ' public_pages/index.php matches generator'
            );
        }
    }
}

exit((new SectionPageIndexTest())->run());