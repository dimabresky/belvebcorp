<?php

/**
 * Unit tests for colleague profile URLs and visibility sanitization.
 * Run: php tests/unit/ProfileColleagueViewTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhonesDisplay.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhonesDisplay.php';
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
        $this->testPrepareColleagueInstructionCard();
        $this->testProfileHeaderColleaguePhones();
        $this->testColleagueCabinetHidden();
        $this->testColleagueInstructionDownload();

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
            'MOB_PHONES' => ['+375 (33) 222-22-22'],
            'MOB_PHONES_HREFS' => ['tel:+375332222222'],
            'WORK_PHONES' => ['+375 (17) 201-01-01'],
            'WORK_PHONES_HREFS' => ['tel:+375172010101'],
        ];

        $hidden = ProfilePage::sanitizeColleagueCard($card, [
            'avatar' => false,
            'phone' => false,
            'workPhone' => true,
            'mobile' => false,
            'birthday' => false,
        ]);
        $this->assert($hidden['PHONE'] !== '' && $hidden['MOBILE'] === '', 'only mobile cleared without consent');
        $this->assert(($hidden['MOB_PHONES'] ?? ['x']) === [], 'extras cleared without mobile consent');
        $this->assert(($hidden['WORK_PHONES'] ?? ['x']) === ['+375 (17) 201-01-01'], 'work extras kept when work visible');

        $noWork = ProfilePage::sanitizeColleagueCard($card, [
            'avatar' => true,
            'phone' => false,
            'workPhone' => false,
            'mobile' => true,
            'birthday' => false,
        ]);
        $this->assert($noWork['PHONE'] === '' && ($noWork['WORK_PHONES'] ?? ['x']) === [], 'work and extras cleared together');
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
        $this->assert($partial['BIRTHDAY'] === '', 'birthday always cleared on colleague card');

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

        $workDuplicateExtra = ProfilePage::sanitizeColleagueCard([
            'PHONE' => '+375 (29) 123-45-67',
            'PHONE_HREF' => 'tel:+375291234567',
            'MOBILE' => '+375 (29) 123-45-67',
            'MOBILE_HREF' => 'tel:+375291234567',
            'MOB_PHONES' => ['+375 (29) 123-45-67', '+375 (33) 200-00-02'],
            'MOB_PHONES_HREFS' => [],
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
        $this->assert(
            $workDuplicateExtra['MOB_PHONES'] === ['+375 (33) 200-00-02'],
            'extras deduped against work when primary mobile collapsed'
        );
    }

    private function testPrepareColleagueInstructionCard(): void
    {
        $own = ProfilePage::prepareColleagueInstructionCard([
            'IS_COLLEAGUE_VIEW' => false,
            'INSTRUCTION' => ['FILE' => '/upload/a.pdf', 'NAME' => 'X'],
        ]);
        $this->assert(($own['INSTRUCTION']['FILE'] ?? '') === '/upload/a.pdf', 'own profile keeps file path');

        $colleague = ProfilePage::prepareColleagueInstructionCard([
            'IS_COLLEAGUE_VIEW' => true,
            'INSTRUCTION' => ['FILE' => '/upload/a.pdf', 'NAME' => 'X'],
        ]);
        $this->assert(($colleague['INSTRUCTION']['FILE'] ?? 'x') === '', 'colleague card drops public path');
        $this->assert(!empty($colleague['INSTRUCTION']['HAS_FILE']), 'colleague card flags attached file');

        $noFile = ProfilePage::prepareColleagueInstructionCard([
            'IS_COLLEAGUE_VIEW' => true,
            'INSTRUCTION' => ['FILE' => '', 'NAME' => 'X'],
        ]);
        $this->assert(empty($noFile['INSTRUCTION']['HAS_FILE']), 'no file flag when path empty');
    }

    private function testColleagueInstructionDownload(): void
    {
        $header = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/class.php');
        $this->assert(str_contains($header, 'function instructionDownloadAction'), 'secured instruction download action');
        $this->assert(str_contains($header, 'ProfilePage::isVisibleEmployee'), 'download uses employee visibility');
        $this->assert(str_contains($header, 'JobInstruction::filePayload'), 'download reads file via JobInstruction');
        $this->assert(str_contains($header, 'prepareColleagueInstructionCard'), 'colleague card hides raw upload path');

        $user = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.user/class.php');
        $this->assert(str_contains($user, 'ProfilePage::isVisibleEmployee'), 'profile.user shares visibility helper');
        $this->assert(!str_contains($user, 'private function isVisibleEmployee'), 'duplicate visibility helper removed');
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
        $this->assert(
            str_contains($source, "'BIRTHDAY' => \$colleagueView"),
            'colleague person() omits birthday before sanitize'
        );
        $this->assert(
            str_contains($source, 'WorkPhonesDisplay::profileCardExtras'),
            'colleague person() fills work phone extras for display'
        );

        $pageSource = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/User/ProfilePage.php'
        );
        $this->assert(
            str_contains($pageSource, "\$card['BIRTHDAY'] = '';"),
            'sanitizeColleagueCard always strips birthday'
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

        $userTemplate = (string) file_get_contents(
            __DIR__ . '/../../components/belveb/profile.user/templates/.default/template.php'
        );
        $this->assert(
            str_contains($userTemplate, 'mt-[30px]'),
            'colleague profile template adds breadcrumb gap'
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
    }
}

exit((new ProfileColleagueViewTest())->run());