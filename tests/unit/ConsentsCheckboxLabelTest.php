<?php

/**
 * Unit tests for Consents::checkboxLabel (admin LABEL_TEXT vs Agreement::getLabel).
 * Run: php tests/unit/ConsentsCheckboxLabelTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Auth/Consents.php';

use Belveb\Auth\Consents;

final class ConsentsCheckboxLabelTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ConsentsCheckboxLabel Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testPrefersDbLabel();
        $this->testFallsBackToApi();
        $this->testFallsBackToName();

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

    private function testPrefersDbLabel(): void
    {
        $this->assert(
            Consents::checkboxLabel(
                'Согласие на отображение номера телефона',
                'Согласен на отображение номера телефона.',
                'PHONE'
            ) === 'Согласие на отображение номера телефона',
            'LABEL_TEXT from admin overrides intl getLabel()'
        );
    }

    private function testFallsBackToApi(): void
    {
        $this->assert(
            Consents::checkboxLabel('', 'Согласен на отображение номера телефона.', '') === 'Согласен на отображение номера телефона.',
            'empty DB label uses Agreement::getLabel()'
        );
    }

    private function testFallsBackToName(): void
    {
        $this->assert(
            Consents::checkboxLabel('', '', 'Agreement name') === 'Agreement name',
            'last resort name fallback'
        );
    }
}

exit((new ConsentsCheckboxLabelTest())->run());