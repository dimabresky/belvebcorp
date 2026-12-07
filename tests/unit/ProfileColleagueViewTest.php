<?php

/**
 * Unit tests for colleague profile URLs and visibility sanitization.
 * Run: php tests/unit/ProfileColleagueViewTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/ProfilePage.php';

use Belveb\User\ProfilePage;

final class ProfileColleagueViewTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "Profile colleague view Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testUrl();
        $this->testParseUserId();
        $this->testSanitizeColleagueCard();
        $this->testProfileHeaderColleaguePhones();
        $this->testColleagueCabinetHidden();
        $this->testLegacyColleagueIndexDetection();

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

    private function testUrl(): void
    {
        $this->assert(ProfilePage::url(0) === '/profile/', 'zero -> own profile');
        $this->assert(ProfilePage::url(42) === '/profile/42/', 'numeric id');
    }

    private function testParseUserId(): void
    {
        $this->assert(ProfilePage::parseUserId('15') === 15, 'string id');
        $this->assert(ProfilePage::parseUserId(0) === 0, 'zero');
        $this->assert(ProfilePage::parseUserId('-3') === 0, 'negative');
        $this->assert(ProfilePage::parseUserId('abc') === 0, 'non-numeric');
    }

    private function testSanitizeColleagueCard(): void
    {
        $card = [
            'PHONE' => '+375 (29) 123-45-67',
            'PHONE_HREF' => 'tel:+375291234567',
            'MOBILE' => '+375 (29) 123-45-67',
            'MOBILE_HREF' => 'tel:+375291234567',
            'PHOTO' => '/upload/avatar.jpg',
            'AVATAR' => ['photo' => '/upload/avatar.jpg'],
            'BIRTHDAY' => '12 марта',
            'CONSENTS' => ['items' => [['id' => 1]], 'codes' => ['photo' => 1], 'checked' => [1]],
            'COLLEAGUE_HINTS' => ['avatar' => true, 'phone' => true],
        ];

        $hidden = ProfilePage::sanitizeColleagueCard($card, [
            'avatar' => false,
            'phone' => false,
            'birthday' => false,
        ]);
        $this->assert($hidden['PHONE'] === '' && $hidden['MOBILE'] === '', 'phones cleared');
        $this->assert($hidden['PHOTO'] === '' && ($hidden['AVATAR']['photo'] ?? 'x') === '', 'photo cleared');
        $this->assert($hidden['BIRTHDAY'] === '', 'birthday cleared');
        $this->assert(($hidden['CONSENTS']['items'] ?? null) === [], 'consents stripped');
        $this->assert(($hidden['COLLEAGUE_HINTS']['avatar'] ?? true) === false, 'hints cleared');

        $cardPhones = [
            'PHONE' => '+375 (29) 123-45-67',
            'PHONE_HREF' => 'tel:+375291234567',
            'MOBILE' => '+375 (33) 111-11-11',
            'MOBILE_HREF' => 'tel:+375331111111',
            'PHOTO' => '',
            'AVATAR' => ['photo' => ''],
            'BIRTHDAY' => '1 января',
            'CONSENTS' => ['items' => [], 'codes' => [], 'checked' => []],
            'COLLEAGUE_HINTS' => ['avatar' => false, 'phone' => false],
        ];
        $partial = ProfilePage::sanitizeColleagueCard($cardPhones, [
            'avatar' => true,
            'phone' => true,
            'birthday' => true,
        ]);
        $this->assert($partial['PHONE'] !== '' && $partial['MOBILE'] !== '', 'phones kept when allowed');

        $duplicate = ProfilePage::sanitizeColleagueCard([
            'PHONE' => '+375 (29) 123-45-67',
            'PHONE_HREF' => 'tel:+375291234567',
            'MOBILE' => '+375 (29) 123-45-67',
            'MOBILE_HREF' => 'tel:+375291234567',
            'PHOTO' => '',
            'AVATAR' => ['photo' => ''],
            'BIRTHDAY' => '',
            'CONSENTS' => ['items' => [], 'codes' => [], 'checked' => []],
            'COLLEAGUE_HINTS' => ['avatar' => false, 'phone' => false],
        ], [
            'avatar' => true,
            'phone' => true,
            'birthday' => true,
        ]);
        $this->assert($duplicate['MOBILE'] === '', 'duplicate mobile dropped when same as work');
    }

    private function testProfileHeaderColleaguePhones(): void
    {
        $path = __DIR__ . '/../../components/belveb/profile.header/class.php';
        $source = (string) file_get_contents($path);
        $this->assert(str_contains($source, "'PERSONAL_PHONE'"), 'profile FIELDS include PERSONAL_PHONE');
        $this->assert(
            str_contains($source, "\$this->text(\$row['PERSONAL_PHONE'] ?? '')"),
            'colleague person() passes PERSONAL_PHONE into phones()'
        );
    }

    private function testColleagueCabinetHidden(): void
    {
        $this->assert(ProfilePage::isColleagueProfilePath('/profile/42/'), 'numeric colleague path');
        $this->assert(ProfilePage::isColleagueProfilePath('/profile/42'), 'numeric colleague path no slash');
        $this->assert(!ProfilePage::isColleagueProfilePath('/profile/'), 'own profile root is not colleague');
        $this->assert(!ProfilePage::isColleagueProfilePath('/profile/bookings/'), 'bookings tab is not colleague path');
        $this->assert(!ProfilePage::isColleagueProfilePath('/profile/notifications/'), 'notifications tab is not colleague');

        $userSource = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.user/class.php');
        $this->assert(
            str_contains($userSource, 'ProfilePage::markColleagueView'),
            'profile.user marks colleague cabinet hidden'
        );

        $headerSource = (string) file_get_contents(__DIR__ . '/../../templates/belvebcorp/header.php');
        $this->assert(
            str_contains($headerSource, 'ProfilePage::shouldHidePersonalCabinet'),
            'header skips personal cabinet include on colleague profile'
        );

        $profilePageSource = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/User/ProfilePage.php');
        $this->assert(
            str_contains($profilePageSource, '/profile/user/index.php'),
            'shouldHidePersonalCabinet checks colleague script path'
        );

        $installSource = (string) file_get_contents(__DIR__ . '/../../tools/install_profile_colleague_route.php');
        $this->assert(!str_contains($installSource, 'pages/profile-colleague.php'), 'installer does not ship legacy page path');
        $this->assert(!str_contains($installSource, 'file_put_contents'), 'installer does not write index.php');
        $this->assert(str_contains($installSource, 'colleagueIndexReferencesLegacyPage'), 'installer detects legacy index');
        $this->assert(str_contains($installSource, 'exit(2)'), 'installer fails apply when legacy index remains');
    }

    private function testLegacyColleagueIndexDetection(): void
    {
        $legacy = "require '/local/templates/belvebcorp/pages/profile-colleague.php';";
        $modern = ProfilePage::recommendedColleagueIndexPhp();
        $this->assert(ProfilePage::colleagueIndexReferencesLegacyPage($legacy), 'legacy require detected');
        $this->assert(!ProfilePage::colleagueIndexReferencesLegacyPage($modern), 'recommended index is not legacy');
        $this->assert(str_contains($modern, "IncludeComponent('belveb:profile.user'"), 'recommended index uses profile.user');
    }
}

exit((new ProfileColleagueViewTest())->run());