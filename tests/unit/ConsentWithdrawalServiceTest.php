<?php

/**
 * Unit tests for ConsentWithdrawalService order and failure handling (gateways, no Bitrix).
 * Run: php tests/unit/ConsentWithdrawalServiceTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/VisibilityAgreements.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileConsent.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ConsentWithdrawalOutcome.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ConsentWithdrawalService.php';

use Belveb\User\ConsentWithdrawalService;
use Belveb\User\VisibilityAgreements;

final class ConsentWithdrawalServiceTest
{
    private const AGREEMENT_PHOTO = 101;

    private const AGREEMENT_PHONE = 102;

    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    /** @var list<string> */
    private array $callLog = [];

    /** @var list<array<string, mixed>> */
    private array $records = [];

    public function run(): int
    {
        echo "ConsentWithdrawalService Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testApplyConsentFailureNoJournal();
        $this->testOrderConsentBeforeRecordAndUpdate();
        $this->testPhotoUpdateFailureStillRevokes();
        $this->testPhotoSuccessRecorded();
        $this->testPhoneRevokePurgesMobileFields();
        $this->testBirthdayRevokePurgesBirthdayField();
        $this->testPhonePurgeFailureQueuesDataDeletion();
        $this->testBirthdayPurgeFailureQueuesDataDeletion();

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

    private function agreementResolver(): callable
    {
        return static function (string $role): int {
            return match ($role) {
                VisibilityAgreements::ROLE_PHOTO => self::AGREEMENT_PHOTO,
                VisibilityAgreements::ROLE_PHONE => self::AGREEMENT_PHONE,
                VisibilityAgreements::ROLE_BIRTHDAY => 103,
                default => 0,
            };
        };
    }

    private function resetMocks(): void
    {
        $this->callLog = [];
        $this->records = [];
        ConsentWithdrawalService::resetGatewaysForTests();
    }

    private function mockGateways(
        bool $applyResult,
        bool $updateResult,
        array $userRow,
        bool $accepted = true,
    ): void {
        ConsentWithdrawalService::setGatewaysForTests(
            function (
                int $userId,
                string $role,
                int $agreementId,
                bool $consentRevoked,
                ?bool $photoFileRemoved,
                bool $photoDeletionQueued,
            ): void {
                $this->records[] = [
                    'userId' => $userId,
                    'role' => $role,
                    'agreementId' => $agreementId,
                    'consentRevoked' => $consentRevoked,
                    'photoFileRemoved' => $photoFileRemoved,
                    'photoDeletionQueued' => $photoDeletionQueued,
                ];
                $this->callLog[] = 'record';
            },
            function (int $userId, array $chosen, string $url) use ($applyResult): bool {
                $this->callLog[] = 'apply';

                return $applyResult;
            },
            static fn (): array => $userRow,
            function (int $userId, array $fields) use ($updateResult): bool {
                $this->callLog[] = 'update';

                return $updateResult;
            },
            static fn (): bool => $accepted,
            static fn (): array => [self::AGREEMENT_PHOTO, self::AGREEMENT_PHONE, 103],
            $this->agreementResolver(),
        );
    }

    private function testApplyConsentFailureNoJournal(): void
    {
        $this->resetMocks();
        $this->mockGateways(false, true, ['PERSONAL_PHOTO' => 1]);
        $outcome = ConsentWithdrawalService::revoke(1, VisibilityAgreements::ROLE_PHOTO, '/profile/');
        $this->assert(!$outcome->isSuccess(), 'apply failure returns false outcome');
        $this->assert($this->records === [], 'no journal when apply fails');
        $this->assert(!in_array('record', $this->callLog, true), 'record not called');
    }

    private function testOrderConsentBeforeRecordAndUpdate(): void
    {
        $this->resetMocks();
        $this->mockGateways(true, true, ['PERSONAL_PHOTO' => 5]);
        ConsentWithdrawalService::revoke(1, VisibilityAgreements::ROLE_PHOTO, '/profile/');
        $applyPos = array_search('apply', $this->callLog, true);
        $updatePos = array_search('update', $this->callLog, true);
        $recordPos = array_search('record', $this->callLog, true);
        $this->assert($applyPos !== false && $recordPos !== false && $applyPos < $recordPos, 'apply before record');
        $this->assert($updatePos !== false && $updatePos < $recordPos, 'photo update before record');
    }

    private function testPhotoUpdateFailureStillRevokes(): void
    {
        $this->resetMocks();
        $this->mockGateways(true, false, ['PERSONAL_PHOTO' => 7]);
        $outcome = ConsentWithdrawalService::revoke(1, VisibilityAgreements::ROLE_PHOTO, '/profile/');
        $this->assert($outcome->isSuccess(), 'consent revoke succeeds when photo purge fails');
        $this->assert($outcome->photoDeletionQueued, 'photo queued for retry');
        $this->assert(!$outcome->photoFileRemoved, 'photo not marked removed');
        $last = $this->records[count($this->records) - 1] ?? [];
        $this->assert(($last['photoDeletionQueued'] ?? false) === true, 'journal notes photo retry');
        $this->assert(($last['photoFileRemoved'] ?? null) === false, 'journal photoFileRemoved false');
    }

    private function testPhotoSuccessRecorded(): void
    {
        $this->resetMocks();
        $this->mockGateways(true, true, ['PERSONAL_PHOTO' => 3]);
        $outcome = ConsentWithdrawalService::revoke(1, VisibilityAgreements::ROLE_PHOTO, '/profile/');
        $this->assert($outcome->photoFileRemoved, 'photo removed flag');
        $last = $this->records[count($this->records) - 1] ?? [];
        $this->assert(($last['photoFileRemoved'] ?? null) === true, 'journal photoFileRemoved true');
    }

    private function testPhoneRevokePurgesMobileFields(): void
    {
        $this->resetMocks();
        $updated = false;
        ConsentWithdrawalService::setGatewaysForTests(
            function (
                int $userId,
                string $role,
                int $agreementId,
                bool $consentRevoked,
                ?bool $photoFileRemoved,
                bool $photoDeletionQueued,
            ): void {
                $this->records[] = [
                    'role' => $role,
                    'photoFileRemoved' => $photoFileRemoved,
                    'photoDeletionQueued' => $photoDeletionQueued,
                ];
                $this->callLog[] = 'record';
            },
            static fn (): bool => true,
            static fn (): array => ['PERSONAL_MOBILE' => '+375'],
            function () use (&$updated): bool {
                $updated = true;

                return true;
            },
            static fn (): bool => true,
            static fn (): array => [self::AGREEMENT_PHONE],
            $this->agreementResolver(),
        );
        ConsentWithdrawalService::applyEffectsForRoles(
            1,
            [VisibilityAgreements::ROLE_PHONE],
            ['PERSONAL_MOBILE' => '+375'],
        );
        $this->assert($updated, 'phone revoke clears stored mobile fields');
        $this->assert($this->records !== [], 'phone revoke journaled');
        $this->assert(array_key_exists('photoFileRemoved', $this->records[0]) && $this->records[0]['photoFileRemoved'] === null, 'phone journal has null photo flag');
    }

    private function testBirthdayRevokePurgesBirthdayField(): void
    {
        $this->resetMocks();
        $updated = false;
        ConsentWithdrawalService::setGatewaysForTests(
            function (
                int $userId,
                string $role,
                int $agreementId,
                bool $consentRevoked,
                ?bool $photoFileRemoved,
                bool $photoDeletionQueued,
            ): void {
                $this->records[] = ['role' => $role];
            },
            static fn (): bool => true,
            static fn (): array => ['PERSONAL_BIRTHDAY' => '1990-01-01'],
            function () use (&$updated): bool {
                $updated = true;

                return true;
            },
            static fn (): bool => true,
            static fn (): array => [103],
            $this->agreementResolver(),
        );
        ConsentWithdrawalService::applyEffectsForRoles(
            1,
            [VisibilityAgreements::ROLE_BIRTHDAY],
            ['PERSONAL_BIRTHDAY' => '1990-01-01'],
        );
        $this->assert($updated, 'birthday revoke clears PERSONAL_BIRTHDAY');
    }

    private function testPhonePurgeFailureQueuesDataDeletion(): void
    {
        $this->resetMocks();
        $this->mockGateways(true, false, ['PERSONAL_MOBILE' => '+375']);
        $outcome = ConsentWithdrawalService::revoke(1, VisibilityAgreements::ROLE_PHONE, '/profile/');
        $this->assert($outcome->isSuccess(), 'consent revoke succeeds when phone purge fails');
        $this->assert($outcome->dataDeletionQueued, 'phone purge failure sets dataDeletionQueued');
        $this->assert(!$outcome->photoDeletionQueued, 'phone failure does not set photo queue flag');
    }

    private function testBirthdayPurgeFailureQueuesDataDeletion(): void
    {
        $this->resetMocks();
        $this->mockGateways(true, false, ['PERSONAL_BIRTHDAY' => '1990-01-01']);
        $outcome = ConsentWithdrawalService::revoke(1, VisibilityAgreements::ROLE_BIRTHDAY, '/profile/');
        $this->assert($outcome->isSuccess(), 'consent revoke succeeds when birthday purge fails');
        $this->assert($outcome->dataDeletionQueued, 'birthday purge failure sets dataDeletionQueued');
    }
}

exit((new ConsentWithdrawalServiceTest())->run());