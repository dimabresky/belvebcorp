<?php

/**
 * Unit tests for Belveb\User\ProfileEmail (profile EMAIL save prep).
 * Run: php tests/unit/ProfileEmailSaveTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileEmail.php';

use Belveb\User\ProfileEmail;

final class ProfileEmailSaveTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ProfileEmail save Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testNormalize();
        $this->testFromRequest();
        $this->testChanged();
        $this->testDuplicateFilter();
        $this->testProfileHeaderGuards();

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
        $this->assert(ProfileEmail::normalize('') === '', 'empty string');
        $this->assert(ProfileEmail::normalize('  User@Example.COM ') === 'user@example.com', 'trim and lowercase');
        $this->assert(ProfileEmail::normalize('user@example.com') === 'user@example.com', 'valid email');
        $this->assert(ProfileEmail::normalize('not-an-email') === null, 'invalid format');
        $this->assert(ProfileEmail::normalize('user@@example.com') === null, 'invalid double at');
        $this->assert(ProfileEmail::normalize('@example.com') === null, 'missing local part');
    }

    private function testFromRequest(): void
    {
        $stored = 'Legacy@Corp.By';
        $this->assert(ProfileEmail::fromRequest('', $stored) === '', 'clear field');
        $this->assert(ProfileEmail::fromRequest('Legacy@Corp.By', $stored) === 'legacy@corp.by', 'unchanged ignores re-validation');
        $this->assert(ProfileEmail::fromRequest('  NEW@Example.com ', '') === 'new@example.com', 'new value normalized');
        $this->assert(ProfileEmail::fromRequest('bad', '') === null, 'new invalid rejected');
    }

    private function testChanged(): void
    {
        $this->assert(!ProfileEmail::changed('user@example.com', 'user@example.com'), 'same normalized');
        $this->assert(!ProfileEmail::changed('user@example.com', 'User@Example.com'), 'case-insensitive stored');
        $this->assert(ProfileEmail::changed('other@example.com', 'user@example.com'), 'different address');
        $this->assert(ProfileEmail::changed('', 'user@example.com'), 'clear is change');
    }

    private function testDuplicateFilter(): void
    {
        $filter = ProfileEmail::duplicateFilter('user@example.com', 42);
        $this->assert($filter['=EMAIL'] === 'user@example.com', 'filter email');
        $this->assert($filter['!=ID'] === 42, 'filter excludes self');
    }

    private function testProfileHeaderGuards(): void
    {
        $header = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/class.php');
        $card = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/templates/.default/ui/card.php');

        $this->assert(str_contains($header, 'ProfileEmail::fromRequest'), 'save uses ProfileEmail');
        $this->assert(str_contains($header, 'ProfileEmail::changed'), 'save writes only when changed');
        $this->assert(str_contains($header, 'ProfileEmail::isTakenByOther'), 'uniqueness check');
        $this->assert(str_contains($header, "'EMAIL'"), 'save response includes EMAIL');
        $this->assert(str_contains($card, "append('email'"), 'form posts email');
        $this->assert(str_contains($card, 'profile-email'), 'edit form has email input');
        $this->assert(str_contains($card, 'function emailOk'), 'client email validation');
        $this->assert(!preg_match('/v-if="saved\.email".*\n.*profile-email/s', $card), 'email input not behind saved.email');
    }
}

exit((new ProfileEmailSaveTest())->run());