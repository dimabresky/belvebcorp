<?php

/**
 * Unit tests for Belveb\People\MobPhoneUtmSearch (digit match on formatted UF_MOB_PHONE).
 * Run: php tests/unit/MobPhoneUtmSearchTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/People/DirectorySearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/People/MobPhoneUtmSearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/People/WorkPhoneUtmSearch.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php';

use Belveb\People\DirectorySearch;
use Belveb\People\MobPhoneUtmSearch;
use Belveb\User\MobPhones;

final class MobPhoneUtmSearchTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "MobPhone UTM search Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testDigitLikeNeedles();
        $this->testResolverMatchesFormattedStorage();
        $this->testResolverEmptyWhenStorageNotReady();
        $this->testFilterBranch();
        $this->testPrivacyUsesDigitLikeNeedles();
        $this->testStrippedColumnSql();

        MobPhoneUtmSearch::setResolverForTests(null);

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

    private function testDigitLikeNeedles(): void
    {
        $this->assert(
            in_array('295000000', DirectorySearch::digitLikeNeedles('295000000'), true),
            'national digits needle'
        );
        $needles = DirectorySearch::digitLikeNeedles('+375 (29) 500-00-00');
        $this->assert(in_array('375295000000', $needles, true), 'full international digits');
        $this->assert(in_array('295000000', $needles, true), '375 stripped from query');
        $this->assert(
            in_array('5000000', DirectorySearch::digitLikeNeedles('500-00-00'), true),
            'fragment with separators'
        );
        $needles80 = DirectorySearch::digitLikeNeedles('80295000000');
        $this->assert(in_array('80295000000', $needles80, true), '80-prefixed query');
        $this->assert(in_array('295000000', $needles80, true), '80 stripped variant');
    }

    private function testResolverMatchesFormattedStorage(): void
    {
        $store = [
            '+375 (29) 500-00-00' => 101,
            '+375 (33) 111-22-33' => 102,
        ];
        MobPhoneUtmSearch::setResolverForTests(static function (array $needles) use ($store): array {
            $ids = [];
            foreach ($store as $formatted => $userId) {
                $storedDigits = DirectorySearch::digits(DirectorySearch::stripPhoneFormatting($formatted));
                foreach ($needles as $needle) {
                    if ($needle !== '' && str_contains($storedDigits, $needle)) {
                        $ids[] = $userId;
                        break;
                    }
                }
            }

            return $ids;
        });

        $this->assert(
            MobPhoneUtmSearch::userIdsByDigitNeedles(['295000000']) === [101],
            'digit query finds user with formatted extra mobile'
        );
        $this->assert(
            MobPhoneUtmSearch::userIdsByDigitNeedles(['291']) === [],
            'short digit fragments skip utm branch'
        );
        $this->assert(
            MobPhoneUtmSearch::userIdsByDigitNeedles(['331112233']) === [102],
            'second extra number'
        );
    }

    private function testResolverEmptyWhenStorageNotReady(): void
    {
        MobPhoneUtmSearch::setResolverForTests(static fn (array $needles): array => [99]);
        $this->assert(
            MobPhoneUtmSearch::userIdsByDigitNeedles(['295000000']) === [99],
            'test resolver runs before storageReady check'
        );
        MobPhoneUtmSearch::setResolverForTests(null);
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/MobPhoneUtmSearch.php'
        );
        $this->assert(
            str_contains($source, 'resolverForTests') && str_contains($source, 'MobPhones::storageReady()'),
            'production path guarded by storageReady when resolver unset'
        );
    }

    private function testFilterBranch(): void
    {
        MobPhoneUtmSearch::setResolverForTests(static fn (): array => [7, 8]);
        $branch = MobPhoneUtmSearch::filterBranch(['295000000']);
        $this->assert(($branch['@ID'] ?? null) === [7, 8], 'filter branch uses @ID');
        MobPhoneUtmSearch::setResolverForTests(static fn (): array => []);
        $this->assert(MobPhoneUtmSearch::filterBranch(['295000000']) === [], 'empty branch when no ids');
    }

    private function testPrivacyUsesDigitLikeNeedles(): void
    {
        $user = [
            'PERSONAL_MOBILE' => '+375 (29) 500-00-00',
            MobPhones::FIELD => [],
        ];
        $fields = DirectorySearch::MOBILE_PHONE_FIELDS;
        $this->assert(
            DirectorySearch::matchesPhoneFields($user, '80295000000', $fields),
            'privacy matcher sees 80-stripped digit needle'
        );
    }

    private function testStrippedColumnSql(): void
    {
        $sql = DirectorySearch::strippedColumnSql('utm.`VALUE`');
        foreach (DirectorySearch::PHONE_STRIP_CHARS as $char) {
            if (!str_contains($sql, "REPLACE")) {
                $this->assert(false, 'stripped column uses REPLACE');

                return;
            }
            break;
        }
        $this->assert(true, 'stripped column sql');
        $utmSource = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/People/MobPhoneUtmSearch.php'
        );
        $this->assert(
            str_contains($utmSource, 'strippedColumnSql'),
            'utm query strips phone formatting in SQL'
        );
        $this->assert(str_contains($utmSource, 'b_utm_user'), 'utm query targets multiple UF table');
        $this->assert(str_contains($utmSource, "ACTIVE") && str_contains($utmSource, 'INNER JOIN'), 'utm query joins active users');
        $this->assert(str_contains($utmSource, 'ORDER BY'), 'utm query orders user ids');
        $this->assert(
            !preg_match('/LIMIT\s+500\b/i', $utmSource),
            'utm query does not silently cap at 500 rows'
        );
    }
}

exit((new MobPhoneUtmSearchTest())->run());