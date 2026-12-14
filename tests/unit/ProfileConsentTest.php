<?php

/**
 * Unit tests for Belveb\User\ProfileConsent purge and mobile change detection.
 * Run: php tests/unit/ProfileConsentTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileConsent.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/VisibilityAgreements.php';

use Belveb\User\MobPhones;
use Belveb\User\ProfileConsent;
use Belveb\User\VisibilityAgreements;

final class ProfileConsentTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ProfileConsent Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testPurgePhoto();
        $this->testPurgeMobile();
        $this->testPurgeBirthday();
        $this->testMobileChanged();
        $this->testRolesNeedingPurgeForPostedChoice();
        $this->testProfileHeaderWiring();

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

    private function testPurgePhoto(): void
    {
        $fields = ProfileConsent::purgeFieldsForRoles(
            [VisibilityAgreements::ROLE_PHOTO],
            ['PERSONAL_PHOTO' => 42]
        );
        $this->assert(
            is_array($fields['PERSONAL_PHOTO'] ?? null)
            && ($fields['PERSONAL_PHOTO']['del'] ?? '') === 'Y'
            && (int) ($fields['PERSONAL_PHOTO']['old_file'] ?? 0) === 42,
            'photo purge deletes file'
        );
        $this->assert(
            ProfileConsent::purgeFieldsForRoles([VisibilityAgreements::ROLE_PHOTO], ['PERSONAL_PHOTO' => 0]) === [],
            'no purge when photo missing'
        );
    }

    private function testPurgeMobile(): void
    {
        $fields = ProfileConsent::purgeFieldsForRoles(
            [VisibilityAgreements::ROLE_PHONE],
            ['PERSONAL_MOBILE' => '+375 (29) 111-11-11']
        );
        $this->assert(($fields['PERSONAL_MOBILE'] ?? null) === '', 'mobile primary cleared');
        $this->assert(($fields['PERSONAL_PHONE'] ?? null) === '', 'legacy personal phone cleared');
    }

    private function testPurgeBirthday(): void
    {
        $fields = ProfileConsent::purgeFieldsForRoles(
            [VisibilityAgreements::ROLE_BIRTHDAY],
            ['PERSONAL_BIRTHDAY' => '1990-01-01']
        );
        $this->assert(array_key_exists('PERSONAL_BIRTHDAY', $fields), 'birthday field in purge');
        $this->assert(($fields['PERSONAL_BIRTHDAY'] ?? null) === '', 'birthday cleared');
    }

    private function testMobileChanged(): void
    {
        $stored = ['+375 (29) 222-22-22'];
        $this->assert(
            !ProfileConsent::mobileChanged(
                '+375 (29) 222-22-22',
                '+375 (29) 222-22-22',
                false,
                $stored,
                null,
            ),
            'unchanged mobile without mob post'
        );
        $this->assert(
            ProfileConsent::mobileChanged(
                '+375 (33) 333-33-33',
                '+375 (29) 222-22-22',
                false,
                $stored,
                null,
            ),
            'primary mobile change detected'
        );
        $this->assert(
            !ProfileConsent::mobileChanged(
                '+375 (29) 222-22-22',
                '+375 (29) 222-22-22',
                true,
                $stored,
                $stored,
            ),
            'same extras after post is not a change'
        );
        $this->assert(
            ProfileConsent::mobileChanged(
                '+375 (29) 222-22-22',
                '+375 (29) 222-22-22',
                true,
                $stored,
                ['+375 (29) 333-33-33'],
            ),
            'extras change detected'
        );
    }

    private function testRolesNeedingPurgeForPostedChoice(): void
    {
        $map = VisibilityAgreements::map();
        $photoId = $map[VisibilityAgreements::ROLE_PHOTO] ?? 0;
        $phoneId = $map[VisibilityAgreements::ROLE_PHONE] ?? 0;
        if ($photoId < 1 || $phoneId < 1) {
            $this->assert(false, 'visibility agreement map configured');

            return;
        }
        $chosenWithoutPhoto = array_values(array_filter(
            [$phoneId, $map[VisibilityAgreements::ROLE_BIRTHDAY] ?? 0],
            static fn (int $id): bool => $id > 0,
        ));
        $roles = ProfileConsent::rolesNeedingPurgeForPostedChoice(
            $chosenWithoutPhoto,
            ['PERSONAL_PHOTO' => 7, 'PERSONAL_MOBILE' => ''],
        );
        $this->assert(in_array(VisibilityAgreements::ROLE_PHOTO, $roles, true), 'photo purge when not in posted choice');
        $this->assert(
            !in_array(VisibilityAgreements::ROLE_PHONE, $roles, true),
            'phone not purged when empty and not in choice'
        );
        $this->assert(
            ProfileConsent::rolesNeedingPurgeForPostedChoice(
                $chosenWithoutPhoto,
                ['PERSONAL_PHOTO' => 0],
            ) === [],
            'no roles when nothing left to purge'
        );
    }

    private function testProfileHeaderWiring(): void
    {
        $header = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/class.php');
        $visibility = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/User/ColleagueVisibility.php');

        $this->assert(str_contains($header, 'ProfileConsent::allowsRoleEdit'), 'save checks consent roles with same-save grant');
        $this->assert(
            str_contains($header, 'ProfileConsent::rolesNeedingPurgeForPostedChoice'),
            'save purges on consent revoke'
        );
        $this->assert(
            preg_match('/syncConsents\(\$userId\).*Update\(\$userId, \$consentPurge\)/s', $header) === 1,
            'purge runs after consent sync'
        );
        $this->assert(str_contains($header, 'consent_data'), 'consent_data error code');
        $this->assert(
            !preg_match('/isOwner\(\$subjectId\)\s*\|\|\s*\$this->viewerAdmin/s', $visibility),
            'owner no longer bypasses visibility flags'
        );
    }
}

exit((new ProfileConsentTest())->run());