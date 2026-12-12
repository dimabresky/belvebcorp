<?php

/**
 * Unit tests for auth consent cookie payload builder.
 * Run: php tests/unit/AuthConsentCookieTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Auth/AuthConsentCookie.php';

use Belveb\Auth\AuthConsentCookie;

class AuthConsentCookieTest
{
    private int $passed = 0;
    private int $failed = 0;

    public function run(): int
    {
        echo "AuthConsentCookie Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testAllChecked();
        $this->testPartial();
        $this->testEmptyActive();

        echo "\n" . str_repeat('=', 50) . "\n";
        echo "Results: {$this->passed} passed, {$this->failed} failed\n";

        return $this->failed > 0 ? 1 : 0;
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed += 1;
            echo "  OK: {$message}\n";
            return;
        }
        $this->failed += 1;
        echo "  FAIL: {$message}\n";
    }

    private function testAllChecked(): void
    {
        $payload = AuthConsentCookie::buildPayload([7, 3], [3, 7, 9]);
        $this->assert(($payload['v'] ?? null) === 1, 'version is 1');
        $this->assert($payload['active'] === [3, 7, 9], 'active ids sorted unique');
        $this->assert($payload['master'] === false, 'master false when not all checked');
        $this->assert(($payload['3'] ?? null) === true && ($payload['7'] ?? null) === true, 'chosen ids flagged');
        $this->assert(!isset($payload['9']), 'unchecked id omitted');
    }

    private function testPartial(): void
    {
        $payload = AuthConsentCookie::buildPayload([3, 7, 9], [3, 7, 9]);
        $this->assert($payload['master'] === true, 'master true when all active checked');
    }

    private function testEmptyActive(): void
    {
        $payload = AuthConsentCookie::buildPayload([], []);
        $this->assert($payload['active'] === [], 'empty active list');
        $this->assert($payload['master'] === false, 'master false without agreements');
    }
}

exit((new AuthConsentCookieTest())->run());