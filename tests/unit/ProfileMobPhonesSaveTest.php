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
        $this->testLimitRules();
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

    /**
     * Mirrors ProfileHeaderComponent::phoneField() + normalizePhone().
     */
    private function phoneField(string $raw, string $stored): ?string
    {
        $phone = $this->normalizePhone($raw);
        if ($phone !== null) {
            return $phone;
        }
        if (trim($raw) === $stored) {
            return $stored;
        }

        return null;
    }

    private function normalizePhone(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '375')) {
            $digits = substr($digits, 3);
        }
        if (strlen($digits) !== 9) {
            return null;
        }

        return sprintf(
            '+375 (%s) %s-%s-%s',
            substr($digits, 0, 2),
            substr($digits, 2, 3),
            substr($digits, 5, 2),
            substr($digits, 7, 2)
        );
    }

    private function testWithoutPrimary(): void
    {
        $primary = '+375 (29) 111-11-11';
        $list = ['+375 (29) 222-22-22', $primary, '+375 (33) 333-33-33'];
        $this->assert(
            ProfileMobPhones::withoutPrimary($list, $primary) === ['+375 (29) 222-22-22', '+375 (33) 333-33-33'],
            'drops primary duplicate exact'
        );
        $legacyPrimary = '+375291111111';
        $extras = ['+375 (29) 222-22-22', '+375292222222'];
        $this->assert(
            ProfileMobPhones::withoutPrimary($extras, $legacyPrimary) === ['+375 (29) 222-22-22'],
            'drops primary duplicate across formats'
        );
        $this->assert(
            ProfileMobPhones::withoutPrimary($list, '') === MobPhones::sanitize($list),
            'empty primary keeps list'
        );
    }

    private function testBitrixFieldValue(): void
    {
        $this->assert(ProfileMobPhones::bitrixFieldValue([]) === [], 'empty passes empty array for Bitrix UF clear');
        $this->assert(
            ProfileMobPhones::bitrixFieldValue(['+375 (29) 100-00-01']) === ['+375 (29) 100-00-01'],
            'non-empty array kept'
        );
        $this->assert(
            ProfileMobPhones::bitrixFieldValue(['', '  ']) === [],
            'blank entries sanitize to empty array for UF clear'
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
            $parsed->error === null && $parsed->phones === ['+375 (29) 200-00-00', '+375 (29) 300-00-00'],
            'keeps stored formatting and appends valid new'
        );

        $legacyStored = ProfileMobPhones::fromRequest(
            ['+375292000000'],
            ['+375 (29) 200-00-00'],
            $primary,
            $this->phoneField(...)
        );
        $this->assert(
            $legacyStored->error === null && $legacyStored->phones === ['+375 (29) 200-00-00'],
            'matches stored legacy digit format'
        );

        $dropsPrimary = ProfileMobPhones::fromRequest(
            ['+375 (29) 111-11-11', '+375 (29) 400-00-00'],
            [],
            $primary,
            $this->phoneField(...)
        );
        $this->assert(
            $dropsPrimary->error === null && $dropsPrimary->phones === ['+375 (29) 400-00-00'],
            'removes number equal to primary mobile'
        );

        $invalid = ProfileMobPhones::fromRequest(
            ['bad-number'],
            [],
            $primary,
            $this->phoneField(...)
        );
        $this->assert($invalid->error === ProfileMobPhones::ERROR_INVALID, 'invalid input returns invalid error');

        $cleared = ProfileMobPhones::fromRequest(['', '  '], $stored, $primary, $this->phoneField(...));
        $this->assert($cleared->error === null && $cleared->phones === [], 'all empty yields empty list');

        $twoStored = ['+375 (29) 200-00-00', '+375 (33) 300-00-00'];
        $removeAllRows = ProfileMobPhones::fromRequest([], $twoStored, $primary, $this->phoneField(...));
        $this->assert(
            $removeAllRows->error === null && $removeAllRows->phones === [],
            'missing mobPhones[] with posted flag yields empty list'
        );

        $keepOneOfTwo = ProfileMobPhones::fromRequest(
            ['+375 (29) 200-00-00'],
            $twoStored,
            $primary,
            $this->phoneField(...)
        );
        $this->assert(
            $keepOneOfTwo->error === null && $keepOneOfTwo->phones === ['+375 (29) 200-00-00'],
            'partial removal keeps one of two stored numbers'
        );

        $ufUpdateEmpty = ProfileMobPhones::bitrixFieldValue($removeAllRows->phones ?? []);
        $this->assert($ufUpdateEmpty === [], 'CUser::Update gets [] not false when all extras cleared');

        $dedupeExtras = ProfileMobPhones::fromRequest(
            ['+375 (29) 500-00-00', '+375295000000'],
            [],
            $primary,
            $this->phoneField(...)
        );
        $this->assert(
            $dedupeExtras->error === null && $dedupeExtras->phones === ['+375 (29) 500-00-00'],
            'dedupes extras by digit key in one save'
        );
    }

    private function testLimitRules(): void
    {
        $primary = '+375 (29) 111-11-11';
        $six = [];
        for ($i = 0; $i < 6; $i++) {
            $six[] = '+375 (29) 10' . $i . '-00-0' . $i;
        }

        $overNew = ProfileMobPhones::fromRequest($six, [], $primary, $this->phoneField(...));
        $this->assert(
            $overNew->error === ProfileMobPhones::ERROR_LIMIT,
            'six new numbers exceed max with limit error'
        );

        $adminSeven = [];
        for ($i = 0; $i < 7; $i++) {
            $adminSeven[] = '+375 (29) 20' . $i . '-00-0' . $i;
        }
        $preserve = ProfileMobPhones::fromRequest($adminSeven, $adminSeven, $primary, $this->phoneField(...));
        $this->assert(
            $preserve->error === null && $preserve->phones !== null && count($preserve->phones) === 7,
            'seven admin numbers preserved on unrelated save'
        );

        $addToSeven = ProfileMobPhones::fromRequest(
            array_merge($adminSeven, ['+375 (29) 999-99-99']),
            $adminSeven,
            $primary,
            $this->phoneField(...)
        );
        $this->assert(
            $addToSeven->error === ProfileMobPhones::ERROR_LIMIT,
            'cannot grow admin list beyond prior count when over max'
        );
    }

    private function testProfileHeaderGuards(): void
    {
        $header = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/class.php');
        $mob = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/User/MobPhones.php');

        $this->assert(str_contains($mob, 'function storageReady'), 'MobPhones storageReady exists');
        $this->assert(str_contains($header, 'mobPhonesStorageReady'), 'profile header checks mob phone storage');
        $this->assert(str_contains($header, 'MOB_PHONES_READY'), 'card exposes mob phone readiness');
        $this->assert(
            !preg_match('/' . preg_quote('MobPhones::FIELD', '/') . '\s*,\s*\n\s*\]/', $header),
            'UF_MOB_PHONE not unconditionally in FIELDS'
        );
    }
}

exit((new ProfileMobPhonesSaveTest())->run());