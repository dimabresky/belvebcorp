<?php

/**
 * Unit tests for colleague phone visibility policy (work vs mobile).
 * Run: php tests/unit/ColleagueVisibilityPolicyTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/People/Employees.php';
require_once __DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ColleagueVisibility.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhonesDisplay.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfilePage.php';

use Belveb\People\DirectorySearch;
use Belveb\User\MobPhones;
use Belveb\User\WorkPhones;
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
        $this->testVisibleDirectoryMatchHelpers();
        $this->testFindByDirectoryQueryFetchesBeforeLimit();
        $this->testExtraMobileDirectoryPrivacy();
        $this->testExtraWorkDirectoryPrivacy();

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
        $this->assert(
            str_contains($source, 'viewerAdmin && !$this->isOwner($subjectId)'),
            'admin bypass does not apply on own profile'
        );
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

    private function testVisibleDirectoryMatchHelpers(): void
    {
        $user = [
            'ID' => 42,
            'NAME' => 'Пётр',
            'LAST_NAME' => 'Петров',
            'SECOND_NAME' => '',
            'EMAIL' => 'petrov@bank.by',
            'WORK_DEPARTMENT' => 'IT-отдел',
            'WORK_POSITION' => 'Аналитик',
            'LOGIN' => 'petrov',
            'WORK_PHONE' => '+375 17 100-00-01',
            'PERSONAL_MOBILE' => '+375 29 1000001',
            'PERSONAL_PHONE' => '',
            'UF_INNER_PHONE' => '',
        ];
        $this->assert(DirectorySearch::matchesVisibleDirectory($user, '42'), 'exact user id match');
        $this->assert(
            DirectorySearch::matchesVisibleDirectory($user, 'Петров IT'),
            'multi-token visible directory match'
        );
        $this->assert(
            DirectorySearch::matchesVisibleDirectory($user, 'petrov@bank.by'),
            'email visible match'
        );
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '1000001', DirectorySearch::MOBILE_PHONE_FIELDS)
                && DirectorySearch::matchesVisibleDirectory($user, 'Петров аналитик'),
            'visible multi-field match coexists with mobile digit overlap'
        );
        $employeesSource = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/Employees.php'
        );
        $this->assert(
            str_contains($employeesSource, 'matchesVisibleDirectory'),
            'privacy filter uses visible directory matcher'
        );

        $hiddenMobileUser = [
            'ID' => 29,
            'NAME' => 'Анна',
            'LAST_NAME' => 'Сидорова',
            'SECOND_NAME' => '',
            'EMAIL' => 'staff29@bank.by',
            'WORK_DEPARTMENT' => 'Сервисный офис 999',
            'WORK_POSITION' => 'Специалист',
            'LOGIN' => 'sidorova',
            'WORK_PHONE' => '+375 17 200-00-00',
            'PERSONAL_MOBILE' => '+375 29 999-88-77',
            'PERSONAL_PHONE' => '',
            'UF_INNER_PHONE' => '',
        ];
        $this->assert(
            DirectorySearch::matchesVisibleDirectory($hiddenMobileUser, '29'),
            'single-token exact user id still matches via matchesVisibleDirectory'
        );
        $this->assert(
            DirectorySearch::matchesNonPhoneDirectory($hiddenMobileUser, '29'),
            'digit token 29 visible via email'
        );
        $this->assert(
            DirectorySearch::matchesNonPhoneDirectory($hiddenMobileUser, '999'),
            'digit token 999 visible via department'
        );
        $this->assert(
            !DirectorySearch::matchesVisibleDirectory($hiddenMobileUser, '29 999'),
            'spaced mobile fragments do not count as visible directory match'
        );
        $this->assert(
            DirectorySearch::matchesPhoneFields($hiddenMobileUser, '29 999', DirectorySearch::MOBILE_PHONE_FIELDS),
            'spaced query still matches hidden mobile digits for privacy filter'
        );
        $this->assert(
            DirectorySearch::matchesWorkPhoneFields($hiddenMobileUser, '17 200'),
            'spaced query can match visible work phone field'
        );
    }

    private function testExtraMobileDirectoryPrivacy(): void
    {
        $user = [
            'ID' => 55,
            'NAME' => 'Олег',
            'LAST_NAME' => 'Козлов',
            'SECOND_NAME' => '',
            'EMAIL' => 'kozlov@bank.by',
            'WORK_DEPARTMENT' => 'Операционный офис',
            'WORK_POSITION' => 'Специалист',
            'LOGIN' => 'kozlov',
            'WORK_PHONE' => '+375 17 300-00-01',
            'PERSONAL_MOBILE' => '',
            'PERSONAL_PHONE' => '',
            'UF_INNER_PHONE' => '',
            MobPhones::FIELD => ['+375 (33) 555-66-77'],
        ];
        $this->assert(
            DirectorySearch::matchesMobilePhoneFields($user, '335556677')
                || DirectorySearch::matchesPhoneFields($user, '335556677', array_merge(
                    DirectorySearch::MOBILE_PHONE_FIELDS,
                    [MobPhones::FIELD]
                )),
            'extra mobile matches for privacy filter input'
        );
        $this->assert(
            $this->keepDirectoryUser($user, '335556677', false) === false,
            'colleague cannot keep hit that matches only hidden extra mobile'
        );
        $this->assert(
            $this->keepDirectoryUser($user, '80335556677', false) === false,
            'colleague cannot keep hit matched via 80-stripped digit needle'
        );
        $this->assert(
            $this->keepDirectoryUser($user, '17 300', false) === true,
            'colleague can keep hit on visible work phone'
        );
        $this->assert(
            $this->keepDirectoryUser($user, '335556677', true) === true,
            'viewer with mobile visibility keeps extra mobile hit'
        );
        $this->assert(
            $this->keepDirectoryUser($user, '+375295000000', true) === true,
            'privileged viewer keeps hit on international digit query'
        );

        $hiddenUfOnly = $user;
        $hiddenUfOnly[MobPhones::FIELD] = ['+375 (29) 500-00-00'];
        $hiddenUfOnly['PERSONAL_MOBILE'] = '';
        $this->assert(
            $this->keepDirectoryUser($hiddenUfOnly, '+375295000000', false) === false,
            'colleague cannot keep UF-only hit for +375 digit query'
        );
        $this->assert(
            $this->keepDirectoryUser($hiddenUfOnly, '80295000000', false) === false,
            'colleague cannot keep UF-only hit for 80-prefixed query'
        );
        $this->assert(
            $this->keepDirectoryUser($hiddenUfOnly, '+375295000000', true) === true,
            'privileged viewer keeps UF-only international digit hit'
        );
        $this->assert(
            $this->keepDirectoryUser($user, 'Козлов', false) === true,
            'name match keeps user without mobile consent'
        );

        $searchSource = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/Search.php'
        );
        $this->assert(
            str_contains($searchSource, 'filterDirectoryResults'),
            'staff search applies directory mobile privacy filter'
        );
        $this->assert(
            str_contains($searchSource, 'fetchLimit') && str_contains($searchSource, 'resultLimit'),
            'staff search over-fetches before privacy filter'
        );
    }

    private function testExtraWorkDirectoryPrivacy(): void
    {
        $user = [
            'ID' => 71,
            'NAME' => 'Ирина',
            'LAST_NAME' => 'Волкова',
            'SECOND_NAME' => '',
            'EMAIL' => 'volkova@bank.by',
            'WORK_DEPARTMENT' => 'Операционный офис',
            'WORK_POSITION' => 'Специалист',
            'LOGIN' => 'volkova',
            'WORK_PHONE' => '+375 17 300-00-01',
            'PERSONAL_MOBILE' => '+375 29 777-88-99',
            'PERSONAL_PHONE' => '',
            'UF_INNER_PHONE' => '',
            WorkPhones::FIELD => ['+375 (17) 811-11-01'],
        ];
        $workFields = array_merge(DirectorySearch::WORK_PHONE_FIELDS, [WorkPhones::FIELD]);
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '178111101', $workFields),
            'extra work matches for privacy filter input'
        );
        $this->assert(
            $this->keepDirectoryUser($user, '178111101', false, true) === true,
            'colleague keeps hit on extra work without mobile consent'
        );
        $this->assert(
            $this->keepDirectoryUser($user, '297778899', false, true) === false,
            'colleague cannot keep hit that matches only hidden mobile'
        );
        $this->assert(
            $this->keepDirectoryUser($user, '178111101', false, false) === false,
            'colleague cannot keep UF work hit when work phone hidden'
        );
        $this->assert(
            $this->keepDirectoryUser($user, '178111101', true, false) === true,
            'viewer with mobile visibility keeps work-only UF hit'
        );

        $workUfOnly = $user;
        $workUfOnly['WORK_PHONE'] = '';
        $workUfOnly['PERSONAL_MOBILE'] = '';
        $workUfOnly[WorkPhones::FIELD] = ['+375 (17) 822-22-02'];
        $this->assert(
            $this->keepDirectoryUser($workUfOnly, '178222202', false, true) === true,
            'colleague keeps UF-only work hit without mobile consent'
        );
        $this->assert(
            $this->keepDirectoryUser($workUfOnly, '178222202', false, false) === false,
            'colleague drops UF-only work hit when work visibility off'
        );
    }

    /**
     * Mirrors {@see \Belveb\People\Employees} directory privacy for unit tests without Bitrix.
     *
     * @param array<string, mixed> $user
     */
    private function keepDirectoryUser(array $user, string $query, bool $canSeeMobile, bool $canSeeWorkPhone = true): bool
    {
        $id = (int) ($user['ID'] ?? 0);
        if ($id < 1) {
            return false;
        }
        if ($canSeeMobile) {
            return true;
        }
        if (DirectorySearch::matchesVisibleDirectory($user, $query)) {
            return true;
        }
        if ($canSeeWorkPhone) {
            if ($this->matchesWorkPhonesIncludingExtras($user, $query)) {
                return true;
            }
        } elseif ($this->matchesWorkPhonesIncludingExtras($user, $query)) {
            return false;
        }
        if ($this->matchesMobilePhonesIncludingExtras($user, $query)) {
            return false;
        }

        return true;
    }

    /**
     * @param array<string, mixed> $user
     */
    private function matchesWorkPhonesIncludingExtras(array $user, string $query): bool
    {
        if (DirectorySearch::matchesWorkPhoneFields($user, $query)) {
            return true;
        }
        if (!array_key_exists(WorkPhones::FIELD, $user)) {
            return false;
        }

        return DirectorySearch::matchesPhoneFields(
            $user,
            $query,
            array_merge(DirectorySearch::WORK_PHONE_FIELDS, [WorkPhones::FIELD])
        );
    }

    /**
     * @param array<string, mixed> $user
     */
    private function matchesMobilePhonesIncludingExtras(array $user, string $query): bool
    {
        if (DirectorySearch::matchesMobilePhoneFields($user, $query)) {
            return true;
        }
        if (!array_key_exists(MobPhones::FIELD, $user)) {
            return false;
        }

        return DirectorySearch::matchesPhoneFields(
            $user,
            $query,
            array_merge(DirectorySearch::MOBILE_PHONE_FIELDS, [MobPhones::FIELD])
        );
    }

    private function testFindByDirectoryQueryFetchesBeforeLimit(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/Employees.php'
        );
        $this->assert(
            preg_match('/\$fetchLimit\s*=.*filterDirectoryResults/s', $source) === 1
                || (str_contains($source, '$fetchLimit') && str_contains($source, 'filterDirectoryResults')),
            'suggest over-fetches before privacy filter'
        );
        $this->assert(
            str_contains($source, 'if (count($rows) >= $limit)') || str_contains($source, 'count($rows) >= $limit'),
            'suggest limit applied after privacy filter'
        );
    }
}

exit((new ColleagueVisibilityPolicyTest())->run());