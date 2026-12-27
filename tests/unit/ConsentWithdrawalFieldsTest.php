<?php

/**
 * Unit tests for consent withdrawal field policy (no Bitrix bootstrap).
 * Run: php tests/unit/ConsentWithdrawalFieldsTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/VisibilityAgreements.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileConsent.php';

use Belveb\User\ProfileConsent;
use Belveb\User\VisibilityAgreements;

final class ConsentWithdrawalFieldsTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ConsentWithdrawalFields Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testImmediateWithdrawalPhotoOnly();
        $this->testLegacyPurgeClearsMobile();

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

    private function testImmediateWithdrawalPhotoOnly(): void
    {
        $row = [
            'PERSONAL_PHOTO' => 99,
            'PERSONAL_MOBILE' => '+375 (29) 111-11-11',
            'PERSONAL_BIRTHDAY' => '1990-01-01',
        ];
        $fields = ProfileConsent::immediateWithdrawalFieldsForRoles(
            [
                VisibilityAgreements::ROLE_PHOTO,
                VisibilityAgreements::ROLE_PHONE,
                VisibilityAgreements::ROLE_BIRTHDAY,
            ],
            $row
        );
        $this->assert(isset($fields['PERSONAL_PHOTO']['del']), 'photo marked for delete');
        $this->assert(($fields['PERSONAL_MOBILE'] ?? null) === '', 'mobile cleared on immediate withdraw');
        $this->assert(($fields['PERSONAL_BIRTHDAY'] ?? null) === '', 'birthday cleared on immediate withdraw');
    }

    private function testLegacyPurgeClearsMobile(): void
    {
        $fields = ProfileConsent::purgeFieldsForRoles(
            [VisibilityAgreements::ROLE_PHONE],
            ['PERSONAL_MOBILE' => '+375 (29) 111-11-11']
        );
        $this->assert(($fields['PERSONAL_MOBILE'] ?? null) === '', 'legacy purge still clears mobile');
    }
}

exit((new ConsentWithdrawalFieldsTest())->run());