<?php

/**
 * Unit tests for Belveb\User\MobPhonesDisplay (read-only display helpers).
 * Run: php tests/unit/MobPhonesDisplayTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhonesDisplay.php';

use Belveb\User\MobPhonesDisplay;

final class MobPhonesDisplayTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "MobPhonesDisplay Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testVisibleNumbers();
        $this->testDedupPrimary();
        $this->testConsentHidden();
        $this->testDirectoryLinks();
        $this->testProfileExtrasWithoutPrimary();
        $this->testExtrasExcludeWork();
        $this->testStorageReadySafe();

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

    private function testVisibleNumbers(): void
    {
        $primary = '+375 (29) 111-11-11';
        $extras = ['+375 (33) 222-22-22', '+375 (29) 333-33-33'];
        $lines = MobPhonesDisplay::visibleNumbers($primary, $extras, true);
        $this->assert(
            $lines === [$primary, '+375 (33) 222-22-22', '+375 (29) 333-33-33'],
            'primary then extras stacked'
        );

        $onlyExtras = MobPhonesDisplay::visibleNumbers('', $extras, true);
        $this->assert(
            $onlyExtras === ['+375 (33) 222-22-22', '+375 (29) 333-33-33'],
            'extras without primary still shown'
        );
    }

    private function testDedupPrimary(): void
    {
        $primary = '+375 (29) 111-11-11';
        $extras = ['+375291111111', '+375 (33) 222-22-22'];
        $lines = MobPhonesDisplay::visibleNumbers($primary, $extras, true);
        $this->assert(
            $lines === [$primary, '+375 (33) 222-22-22'],
            'duplicate of primary removed from extras'
        );
    }

    private function testConsentHidden(): void
    {
        $this->assert(
            MobPhonesDisplay::visibleNumbers('+375 (29) 111-11-11', ['+375 (33) 222-22-22'], false) === [],
            'no numbers without mobile consent'
        );
        $work = '+375 (17) 200-00-00';
        $links = MobPhonesDisplay::directoryContactLinks(
            $work,
            '+375 (29) 111-11-11',
            ['+375 (33) 222-22-22'],
            false,
        );
        $this->assert(count($links) === 1 && $links[0]['text'] === $work, 'work phone kept when mobile hidden');
    }

    private function testDirectoryLinks(): void
    {
        $links = MobPhonesDisplay::directoryContactLinks(
            '+375 (17) 200-00-00',
            '+375 (29) 111-11-11',
            ['+375 (33) 222-22-22'],
            true,
        );
        $this->assert(count($links) === 3, 'work plus two mobile links');
        $this->assert(str_starts_with($links[0]['href'], 'tel:'), 'href on work');
        $this->assert(str_starts_with($links[1]['href'], 'tel:'), 'href on mobile');
    }

    private function testProfileExtrasWithoutPrimary(): void
    {
        $card = MobPhonesDisplay::profileCardExtras(
            '+375 (29) 100-00-01',
            ['+375 (29) 100-00-01', '+375 (33) 200-00-02'],
            true,
        );
        $this->assert($card['MOB_PHONES'] === ['+375 (33) 200-00-02'], 'profile extras skip primary duplicate');
        $this->assert(count($card['MOB_PHONES_HREFS']) === 1, 'hrefs for extras');
    }

    private function testExtrasExcludeWork(): void
    {
        $work = '+375 (17) 200-00-00';
        $extras = MobPhonesDisplay::profileCardExtras(
            '',
            [$work, '+375 (33) 222-22-22'],
            true,
            $work,
        );
        $this->assert($extras['MOB_PHONES'] === ['+375 (33) 222-22-22'], 'extra matching work phone removed');

        $links = MobPhonesDisplay::directoryContactLinks(
            $work,
            '+375 (29) 111-11-11',
            [$work, '+375 (33) 333-33-33'],
            true,
        );
        $texts = array_column($links, 'text');
        $this->assert(count($texts) === 3 && !in_array($work, array_slice($texts, 1), true), 'directory extras skip work duplicate');
    }

    private function testStorageReadySafe(): void
    {
        $select = MobPhonesDisplay::appendSelect(['ID', 'NAME']);
        $this->assert(in_array('ID', $select, true), 'appendSelect keeps fields');
        $numbers = MobPhonesDisplay::visibleNumbers('+375 (29) 111-11-11', null, true);
        $this->assert($numbers === ['+375 (29) 111-11-11'], 'primary only when storage unavailable');
        $withArray = MobPhonesDisplay::visibleNumbers(
            '+375 (29) 111-11-11',
            ['+375 (33) 222-22-22'],
            true,
        );
        $this->assert(
            $withArray === ['+375 (29) 111-11-11', '+375 (33) 222-22-22'],
            'in-memory extras work without UF storage'
        );
    }
}

exit((new MobPhonesDisplayTest())->run());