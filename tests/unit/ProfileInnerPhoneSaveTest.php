<?php

/**
 * Unit tests for Belveb\User\ProfileInnerPhone (profile UF_INNER_PHONE save prep).
 * Run: php tests/unit/ProfileInnerPhoneSaveTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileInnerPhone.php';

use Belveb\User\ProfileInnerPhone;

final class ProfileInnerPhoneSaveTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ProfileInnerPhone save Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testNormalize();
        $this->testFromRequest();
        $this->testBitrixFieldValue();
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
        $this->assert(ProfileInnerPhone::normalize('') === '', 'empty string');
        $this->assert(ProfileInnerPhone::normalize('  1234  ') === '1234', 'trim whitespace');
        $this->assert(ProfileInnerPhone::normalize('375') === '375', 'digits only');
        $this->assert(ProfileInnerPhone::normalize('12-34') === null, 'rejects hyphen');
        $this->assert(ProfileInnerPhone::normalize('12 34') === null, 'rejects spaces');
        $this->assert(ProfileInnerPhone::normalize('доб. 375') === null, 'rejects letters');
        $this->assert(ProfileInnerPhone::normalize('+375291234567') === null, 'rejects plus');
        $this->assert(ProfileInnerPhone::normalize(str_repeat('1', 41)) === null, 'max length');
    }

    private function testFromRequest(): void
    {
        $stored = '12-34';
        $this->assert(ProfileInnerPhone::fromRequest('', $stored) === '', 'clear field');
        $this->assert(ProfileInnerPhone::fromRequest('12-34', $stored) === '12-34', 'unchanged legacy keeps stored');
        $this->assert(ProfileInnerPhone::fromRequest(' 5678 ', '') === '5678', 'new digits normalized');
        $this->assert(ProfileInnerPhone::fromRequest('12-34', '1234') === null, 'new invalid value rejected');
        $this->assert(ProfileInnerPhone::fromRequest('12-34', '12-34') === '12-34', 'legacy unchanged even if not digits-only rule');
    }

    private function testBitrixFieldValue(): void
    {
        $this->assert(ProfileInnerPhone::bitrixFieldValue('') === '', 'empty passes empty string for Bitrix UF clear');
        $this->assert(ProfileInnerPhone::bitrixFieldValue('1234') === '1234', 'non-empty kept');
        $this->assert(
            ProfileInnerPhone::bitrixFieldValue('  5678  ') === '5678',
            'trimmed before CUser::Update'
        );
    }

    private function testProfileHeaderGuards(): void
    {
        $header = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/class.php');
        $card = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/templates/.default/ui/card.php');

        $this->assert(str_contains($header, 'ProfileInnerPhone::fromRequest'), 'save uses ProfileInnerPhone');
        $this->assert(
            str_contains($header, "array_key_exists('innerPhone'"),
            'UF_INNER_PHONE skipped when innerPhone not posted'
        );
        $this->assert(str_contains($header, "'INNER_PHONE'"), 'save response includes INNER_PHONE');
        $this->assert(str_contains($card, 'innerPhone'), 'form posts innerPhone');
        $this->assert(str_contains($card, 'profile-inner-phone'), 'edit form always has inner input');
        $this->assert(str_contains($card, "replace(/\\D/g, '')"), 'input strips non-digits');
        $this->assert(str_contains($card, 'inputmode="numeric"'), 'numeric input mode');
        $this->assert(str_contains($card, '/^\\d+$/'), 'client digits-only check');
        $this->assert(!str_contains($card, 'innerPhoneLooksLikeBelarusMobile'), 'no belarus mobile heuristics');
        $this->assert(!preg_match('/v-if="saved\.inner".*\n.*profile-inner-phone/s', $card), 'inner input not behind saved.inner');
    }
}

exit((new ProfileInnerPhoneSaveTest())->run());