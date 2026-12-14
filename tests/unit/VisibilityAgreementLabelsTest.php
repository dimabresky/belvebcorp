<?php

/**
 * Unit tests for visibility UserConsent checkbox label canon (no Bitrix bootstrap).
 * Run: php tests/unit/VisibilityAgreementLabelsTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/VisibilityAgreements.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/VisibilityAgreementLabels.php';

use Belveb\User\VisibilityAgreementLabels;
use Belveb\User\VisibilityAgreements;

final class VisibilityAgreementLabelsTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "VisibilityAgreementLabels Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testSyncRoles();
        $this->testMessageCodes();
        $this->testLangPhrases();
        $this->testNeedsUpdate();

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

    private function testSyncRoles(): void
    {
        $this->assert(
            VisibilityAgreementLabels::SYNC_ROLES === [
                VisibilityAgreements::ROLE_PHONE,
                VisibilityAgreements::ROLE_BIRTHDAY,
            ],
            'only phone and birthday are synced'
        );
    }

    private function testMessageCodes(): void
    {
        $this->assert(
            VisibilityAgreementLabels::messageCode(VisibilityAgreements::ROLE_PHONE)
            === 'BELVEB_VISIBILITY_AGREEMENT_LABEL_PHONE',
            'phone message code'
        );
    }

    private function testLangPhrases(): void
    {
        if (!defined('B_PROLOG_INCLUDED')) {
            define('B_PROLOG_INCLUDED', true);
        }

        $langFile = __DIR__ . '/../../php_interface/include/lang/ru/classes/User/VisibilityAgreementLabels.php';
        /** @var array<string, string> $MESS */
        $MESS = [];
        require $langFile;

        $this->assert(
            ($MESS['BELVEB_VISIBILITY_AGREEMENT_LABEL_PHONE'] ?? '') === 'Согласие на отображение номера телефона',
            'phone label phrase'
        );
        $this->assert(
            ($MESS['BELVEB_VISIBILITY_AGREEMENT_LABEL_BIRTHDAY'] ?? '')
            === 'Согласие на размещение даты рождения на портале',
            'birthday label phrase'
        );
        $this->assert(
            ($MESS['BELVEB_VISIBILITY_AGREEMENT_LABEL_PHOTO'] ?? '')
            === 'Согласие на обработку своего фото на портале',
            'photo reference phrase'
        );
    }

    private function testNeedsUpdate(): void
    {
        $this->assert(
            VisibilityAgreementLabels::needsUpdate('Согласен на отображение номера телефона.', 'Согласие на отображение номера телефона'),
            'detects old phone wording'
        );
        $this->assert(
            !VisibilityAgreementLabels::needsUpdate(
                'Согласие на отображение номера телефона',
                'Согласие на отображение номера телефона'
            ),
            'skips when already canonical'
        );
    }
}

exit((new VisibilityAgreementLabelsTest())->run());