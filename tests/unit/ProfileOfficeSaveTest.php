<?php

/**
 * Unit tests for Belveb\User\ProfileOffice (profile UF_ADDRESS save prep).
 * Run: php tests/unit/ProfileOfficeSaveTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileOffice.php';

use Belveb\User\ProfileOffice;

final class ProfileOfficeSaveTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ProfileOffice save Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testNormalize();
        $this->testFromRequest();
        $this->testChanged();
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
        $this->assert(ProfileOffice::normalize('') === '', 'empty string');
        $this->assert(ProfileOffice::normalize('  Офис №1  ') === 'Офис №1', 'trim');
        $this->assert(ProfileOffice::normalize(str_repeat('а', 255)) === str_repeat('а', 255), 'max length ok');
        $this->assert(ProfileOffice::normalize(str_repeat('а', 256)) === null, 'over max length');
    }

    private function testFromRequest(): void
    {
        $stored = '  Кабинет 101 ';
        $this->assert(ProfileOffice::fromRequest('', $stored) === '', 'clear field');
        $this->assert(ProfileOffice::fromRequest('Кабинет 101', $stored) === 'Кабинет 101', 'unchanged ignores re-validation');
        $this->assert(ProfileOffice::fromRequest('  Новый офис ', '') === 'Новый офис', 'new value normalized');
        $this->assert(ProfileOffice::fromRequest(str_repeat('x', 256), '') === null, 'new invalid rejected');
        $this->assert(ProfileOffice::fromRequest(str_repeat('а', 256), '') === null, '256 multibyte chars rejected');
    }

    private function testChanged(): void
    {
        $this->assert(!ProfileOffice::changed('Офис', 'Офис'), 'same trimmed');
        $this->assert(!ProfileOffice::changed('Офис', '  Офис '), 'stored trimmed');
        $this->assert(ProfileOffice::changed('Другой', 'Офис'), 'different value');
        $this->assert(ProfileOffice::changed('', 'Офис'), 'clear is change');
    }

    private function testProfileHeaderGuards(): void
    {
        $header = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/class.php');
        $card = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/templates/.default/ui/card.php');

        $this->assert(str_contains($header, 'ProfileOffice::fromRequest'), 'save uses ProfileOffice');
        $this->assert(str_contains($header, 'ProfileOffice::changed'), 'save writes only when changed');
        $this->assert(str_contains($header, "'UF_ADDRESS'"), 'save targets UF_ADDRESS');
        $this->assert(str_contains($header, "'ADDRESS'"), 'save response includes ADDRESS');
        $this->assert(str_contains($card, "append('office'"), 'form posts office');
        $this->assert(str_contains($card, 'profile-office'), 'edit form has office input');
        $this->assert(str_contains($card, 'function officeOk'), 'client office validation');
        $this->assert(!preg_match('/v-if="!editing && saved\.address".*\n.*id="profile-office"/s', $card), 'office input only in edit mode');
        $this->assert(str_contains($card, 'data-testid="profile-office-value"'), 'view mode office test id');
        $this->assert(str_contains($card, 'officeCodePoints'), 'client uses code point length');
    }
}

exit((new ProfileOfficeSaveTest())->run());