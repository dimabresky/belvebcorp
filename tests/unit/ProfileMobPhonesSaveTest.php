<?php

/**
 * Unit tests for Belveb\User\ProfileMobPhones (profile UF_MOB_PHONE save prep).
 * Run: php tests/unit/ProfileMobPhonesSaveTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';

use Belveb\User\MobPhones;
use Belveb\User\ProfileMobPhones;

final class ProfileMobPhonesSaveTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ProfileMobPhones save Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testWithoutPrimary();
        $this->testBitrixFieldValue();
        $this->testFromRequest();
        $this->testCap();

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

    private function phoneField(string $raw, string $stored): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if ($raw === $stored) {
            return $stored;
        }
        if (preg_match('/^\+375 \(\d{2}\) \d{3}-\d{2}-\d{2}$/', $raw) === 1) {
            return $raw;
        }

        return null;
    }

    private function testWithoutPrimary(): void
    {
        $primary = '+375 (29) 111-11-11';
        $list = ['+375 (29) 222-22-22', $primary, '+375 (33) 333-33-33'];
        $this->assert(
            ProfileMobPhones::withoutPrimary($list, $primary) === ['+375 (29) 222-22-22', '+375 (33) 333-33-33'],
            'drops primary duplicate'
        );
        $this->assert(
            ProfileMobPhones::withoutPrimary($list, '') === MobPhones::sanitize($list),
            'empty primary keeps list'
        );
    }

    private function testBitrixFieldValue(): void
    {
        $this->assert(ProfileMobPhones::bitrixFieldValue([]) === false, 'empty clears field');
        $this->assert(
            ProfileMobPhones::bitrixFieldValue(['+375 (29) 100-00-01']) === ['+375 (29) 100-00-01'],
            'non-empty array kept'
        );
    }

    private function testFromRequest(): void
    {
        $stored = ['+375 (29) 200-00-00'];
        $primary = '+375 (29) 111-11-11';

        $parsed = ProfileMobPhones::fromRequest(
            ['  +375 (29) 200-00-00 ', '+375 (29) 300-00-00', ''],
            $stored,
            $primary,
            $this->phoneField(...)
        );
        $this->assert(
            $parsed === ['+375 (29) 200-00-00', '+375 (29) 300-00-00'],
            'keeps stored formatting and appends valid new'
        );

        $dropsPrimary = ProfileMobPhones::fromRequest(
            ['+375 (29) 111-11-11', '+375 (29) 400-00-00'],
            [],
            $primary,
            $this->phoneField(...)
        );
        $this->assert(
            $dropsPrimary === ['+375 (29) 400-00-00'],
            'removes number equal to primary mobile'
        );

        $invalid = ProfileMobPhones::fromRequest(
            ['bad-number'],
            [],
            $primary,
            $this->phoneField(...)
        );
        $this->assert($invalid === null, 'invalid input returns null');

        $cleared = ProfileMobPhones::fromRequest(['', '  '], $stored, $primary, $this->phoneField(...));
        $this->assert($cleared === [], 'all empty yields empty list');
    }

    private function testCap(): void
    {
        $phones = [];
        for ($i = 0; $i < 7; $i++) {
            $phones[] = '+375 (29) 100-00-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        }
        $capped = ProfileMobPhones::fromRequest(
            $phones,
            [],
            '',
            $this->phoneField(...)
        );
        $this->assert(is_array($capped) && count($capped) === MobPhones::MAX_COUNT, 'request capped at MAX_COUNT');
    }
}

exit((new ProfileMobPhonesSaveTest())->run());