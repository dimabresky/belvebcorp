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
        $this->testLooksLikeBelarusMobile();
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
        $this->assert(ProfileInnerPhone::normalize('  12-34  ') === '12-34', 'trims and keeps extension');
        $this->assert(ProfileInnerPhone::normalize('12   34') === '12 34', 'collapses whitespace');
        $this->assert(ProfileInnerPhone::normalize('+375 (29) 123-45-67') === null, 'rejects belarus mobile');
        $this->assert(ProfileInnerPhone::normalize('291234567') === null, 'rejects 9-digit mobile body');
        $this->assert(ProfileInnerPhone::normalize('375') === '375', 'short extension with 375 substring allowed');
        $this->assert(ProfileInnerPhone::normalize('доб. 1375') === 'доб. 1375', 'extension containing 375 digits allowed');
        $this->assert(ProfileInnerPhone::normalize('доб. 375') === 'доб. 375', 'short extension with 375 label allowed');
        $this->assert(ProfileInnerPhone::normalize(str_repeat('1', 41)) === null, 'max length');
    }

    private function testLooksLikeBelarusMobile(): void
    {
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('375') === false, 'short 375 extension');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('1375') === false, '1375 extension');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('3756') === false, '3756 extension');

        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('375123456') === true, 'nine digits starting with 375');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('291234567') === true, 'nine-digit national body');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('375291234567') === true, '375 plus nine digits');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('00375291234567') === true, '00375 international prefix');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('80291234567') === true, '80 plus nine digits');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('802912345678') === true, '80 plus extra digits rejected');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('8012') === false, 'short 80 extension allowed');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('+375 (29) 123-45-67') === true, 'formatted +375');
        $this->assert(ProfileInnerPhone::looksLikeBelarusMobile('+37529123456789') === true, '+375 with extra digits');

        $card = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/templates/.default/ui/card.php');
        $this->assert(str_contains($card, 'innerPhoneLooksLikeBelarusMobile'), 'client uses shared mobile detector');
        $this->assert(str_contains($card, "digits.indexOf('00375') === 0"), 'client checks 00375 prefix');
    }

    private function testFromRequest(): void
    {
        $stored = '12-34';
        $this->assert(ProfileInnerPhone::fromRequest('', $stored) === '', 'clear field');
        $this->assert(ProfileInnerPhone::fromRequest('12-34', $stored) === '12-34', 'unchanged keeps stored');
        $this->assert(ProfileInnerPhone::fromRequest(' 5678 ', '') === '5678', 'new value normalized');
        $this->assert(
            ProfileInnerPhone::fromRequest('+375 (29) 100-00-01', '') === null,
            'full belarus mobile rejected'
        );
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
        $this->assert(str_contains($card, '!innerPhoneLooksLikeBelarusMobile(text)'), 'client rejects via mobile detector');
        $this->assert(!preg_match('/v-if="saved\.inner".*\n.*profile-inner-phone/s', $card), 'inner input not behind saved.inner');
    }
}

exit((new ProfileInnerPhoneSaveTest())->run());