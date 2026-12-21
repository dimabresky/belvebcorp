<?php

/**
 * Unit tests for Belveb\User\ProfileWorkPhones (profile UF_WORK_PHONE save prep).
 * Run: php tests/unit/ProfileWorkPhonesSaveTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileWorkPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileConsent.php';

use Belveb\User\ProfileConsent;
use Belveb\User\ProfileWorkPhones;
use Belveb\User\WorkPhones;

final class ProfileWorkPhonesSaveTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ProfileWorkPhones save Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testWithoutPrimary();
        $this->testFromRequest();
        $this->testLimitRules();
        $this->testPostedExtrasFromPost();
        $this->testWorkExtrasChanged();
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
        $primary = '+375 (17) 111-11-11';
        $list = ['+375 (17) 222-22-22', $primary, '+375 (17) 333-33-33'];
        $this->assert(
            ProfileWorkPhones::withoutPrimary($list, $primary) === ['+375 (17) 222-22-22', '+375 (17) 333-33-33'],
            'drops primary work duplicate'
        );
    }

    private function testFromRequest(): void
    {
        $stored = ['+375 (17) 200-00-00'];
        $primary = '+375 (17) 111-11-11';

        $parsed = ProfileWorkPhones::fromRequest(
            ['+375 (17) 200-00-00', '+375 (17) 300-00-00'],
            $stored,
            $primary,
            $this->phoneField(...)
        );
        $this->assert(
            $parsed->error === null && $parsed->phones === ['+375 (17) 200-00-00', '+375 (17) 300-00-00'],
            'appends valid new work extras'
        );

        $dropsPrimary = ProfileWorkPhones::fromRequest(
            ['+375 (17) 111-11-11', '+375 (17) 400-00-00'],
            [],
            $primary,
            $this->phoneField(...)
        );
        $this->assert(
            $dropsPrimary->error === null && $dropsPrimary->phones === ['+375 (17) 400-00-00'],
            'removes number equal to primary work phone'
        );

        $invalid = ProfileWorkPhones::fromRequest(['bad'], [], $primary, $this->phoneField(...));
        $this->assert($invalid->error === ProfileWorkPhones::ERROR_INVALID, 'invalid work extra rejected');
    }

    private function testLimitRules(): void
    {
        $primary = '+375 (17) 111-11-11';
        $six = [];
        for ($i = 0; $i < 6; $i++) {
            $six[] = '+375 (17) 10' . $i . '-00-0' . $i;
        }

        $overNew = ProfileWorkPhones::fromRequest($six, [], $primary, $this->phoneField(...));
        $this->assert(
            $overNew->error === ProfileWorkPhones::ERROR_LIMIT,
            'six new work numbers exceed max'
        );
        $this->assert(WorkPhones::MAX_COUNT === 5, 'WorkPhones max is five');
    }

    private function testPostedExtrasFromPost(): void
    {
        $with = ProfileWorkPhones::postedExtrasFromPost([
            'workPhonesPosted' => 'Y',
            'workPhones' => ['+375 (17) 400-00-01'],
        ]);
        $this->assert($with['posted'] && !$with['invalid'] && is_array($with['raw']), 'workPhonesPosted parses POST');

        $bad = ProfileWorkPhones::postedExtrasFromPost([
            'workPhonesPosted' => 'Y',
            'workPhones' => '+375 (17) 400-00-01',
        ]);
        $this->assert($bad['posted'] && $bad['invalid'], 'scalar workPhones invalid');
    }

    private function testWorkExtrasChanged(): void
    {
        $primary = '+375 (17) 111-11-11';
        $stored = ['+375 (17) 200-00-00'];
        $parsed = ['+375 (17) 300-00-00'];
        $this->assert(
            ProfileConsent::workExtrasChanged($primary, $primary, true, $stored, $parsed),
            'workExtrasChanged when UF extras change'
        );
        $this->assert(
            !ProfileConsent::workExtrasChanged($primary, $primary, false, $stored, null),
            'workExtrasChanged false when extras not posted'
        );
    }

    private function testProfileHeaderGuards(): void
    {
        $header = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/class.php');
        $work = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php');

        $this->assert(str_contains($work, 'UF_WORK_PHONE'), 'WorkPhones uses UF_WORK_PHONE');
        $this->assert(str_contains($header, 'workPhonesStorageReady'), 'profile header checks work phone storage');
        $this->assert(str_contains($header, 'ProfileWorkPhones::postedExtrasFromPost'), 'save reads work phones from POST');
        $this->assert(str_contains($header, 'ProfileConsent::workExtrasChanged'), 'save writes UF_WORK_PHONE on change');
        $this->assert(str_contains($header, 'WORK_PHONES_READY'), 'card exposes work phone readiness');

        $mobileBlock = (string) preg_replace('/if\s*\(\s*!\s*\$mobileAllowed\s*\).*?^\s*\}/ms', '', $header, 1);
        $this->assert(
            str_contains($mobileBlock, 'ProfileWorkPhones::postedExtrasFromPost')
            || str_contains($header, 'workPhonesPosted'),
            'work phones block present before mobile consent rollback'
        );

        $workPos = strpos($header, 'ProfileWorkPhones::postedExtrasFromPost');
        $mobileRollback = strpos($header, 'if (!$mobileAllowed)');
        $this->assert(
            $workPos !== false && $mobileRollback !== false && $workPos < $mobileRollback,
            'work extras save runs before mobile consent rollback'
        );

        $card = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/templates/.default/ui/card.php');
        $this->assert(str_contains($card, 'workPhonesBaseline'), 'edit form uses stored work baseline');
        $this->assert(
            str_contains($card, 'workPhonesReady && canEdit') && !str_contains($card, 'workPhonesReady && canEditMobile'),
            'work extras editable without personal phone consent'
        );
    }
}

exit((new ProfileWorkPhonesSaveTest())->run());