<?php

/**
 * Unit tests for colleague phone visibility policy (work vs mobile).
 * Run: php tests/unit/ColleagueVisibilityPolicyTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/ColleagueVisibility.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfilePage.php';
require_once __DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php';

use Belveb\People\DirectorySearch;
use Belveb\User\ProfilePage;

final class ColleagueVisibilityPolicyTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "Colleague visibility policy Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testColleagueVisibilitySource();
        $this->testSanitizeWorkPhoneKept();
        $this->testDirectoryMobileMatchHelpers();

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

    private function testColleagueVisibilitySource(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/User/ColleagueVisibility.php'
        );
        $this->assert(
            str_contains($source, 'if (!$this->canSeeMobile($subjectId))'),
            'phones() clears mobile separately'
        );
        $this->assert(
            !preg_match('/if\s*\(\s*!\$this->canSeePhone\(\$subjectId\)\s*\)\s*\{\s*\$work\s*=/s', $source),
            'phones() does not clear work when mobile consent is off'
        );
        $this->assert(str_contains($source, "'workPhone' => true,"), 'colleagues see work phone by default');
    }

    private function testSanitizeWorkPhoneKept(): void
    {
        $card = ProfilePage::sanitizeColleagueCard([
            'PHONE' => '+375 (17) 215-61-15',
            'PHONE_HREF' => 'tel:+375172156115',
            'MOBILE' => '+375 (29) 123-45-67',
            'MOBILE_HREF' => 'tel:+375291234567',
            'PHOTO' => '',
            'AVATAR' => ['photo' => ''],
            'BIRTHDAY' => '',
            'CONSENTS' => ['items' => [], 'codes' => [], 'checked' => []],
            'COLLEAGUE_HINTS' => ['avatar' => false, 'phone' => false],
        ], [
            'avatar' => true,
            'phone' => false,
            'workPhone' => true,
            'mobile' => false,
            'birthday' => true,
        ]);
        $this->assert($card['PHONE'] === '+375 (17) 215-61-15', 'work phone visible to colleagues');
        $this->assert($card['MOBILE'] === '', 'mobile hidden without consent');
    }

    private function testDirectoryMobileMatchHelpers(): void
    {
        $user = [
            'ID' => 10,
            'NAME' => 'Иван',
            'LAST_NAME' => 'Иванов',
            'WORK_PHONE' => '+375 17 234-56-78',
            'PERSONAL_MOBILE' => '+375 29 999-88-77',
            'PERSONAL_PHONE' => '',
            'UF_INNER_PHONE' => '',
        ];
        $this->assert(DirectorySearch::isPhoneLikeQuery('291234567'), 'digit query is phone-like');
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '9998877', DirectorySearch::MOBILE_PHONE_FIELDS),
            'matches hidden mobile field'
        );
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '172345678', DirectorySearch::WORK_PHONE_FIELDS),
            'matches work phone field'
        );
        $this->assert(
            DirectorySearch::matchesNonPhoneDirectory($user, 'Иванов'),
            'matches name branch'
        );
    }
}

exit((new ColleagueVisibilityPolicyTest())->run());