<?php

/**
 * Unit tests for Belveb\User\WorkPhonesDisplay (read-only display helpers).
 * Run: php tests/unit/WorkPhonesDisplayTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileWorkPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhonesDisplay.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/WorkPhonesDisplay.php';

use Belveb\User\MobPhonesDisplay;
use Belveb\User\WorkPhonesDisplay;

final class WorkPhonesDisplayTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "WorkPhonesDisplay Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testVisibleNumbers();
        $this->testDedupPrimary();
        $this->testDirectoryLinksWithMobile();
        $this->testProfileExtrasWithoutPrimary();
        $this->testStorageReadySafe();
        $this->testClearProfileCardExtras();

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
        $primary = '+375 (17) 200-00-00';
        $extras = ['+375 (17) 201-01-01', '+375 (17) 202-02-02'];
        $lines = WorkPhonesDisplay::visibleNumbers($primary, $extras);
        $this->assert(
            $lines === [$primary, '+375 (17) 201-01-01', '+375 (17) 202-02-02'],
            'primary then extras stacked'
        );

        $onlyExtras = WorkPhonesDisplay::visibleNumbers('', $extras);
        $this->assert(
            $onlyExtras === ['+375 (17) 201-01-01', '+375 (17) 202-02-02'],
            'extras without primary still shown'
        );
    }

    private function testDedupPrimary(): void
    {
        $primary = '+375 (17) 200-00-00';
        $extras = ['+375172000000', '+375 (17) 201-01-01'];
        $lines = WorkPhonesDisplay::visibleNumbers($primary, $extras);
        $this->assert(
            $lines === [$primary, '+375 (17) 201-01-01'],
            'duplicate of primary removed from extras'
        );
    }

    private function testDirectoryLinksWithMobile(): void
    {
        $links = WorkPhonesDisplay::directoryContactLinks(
            '+375 (17) 200-00-00',
            ['+375 (17) 201-01-01'],
            '+375 (29) 111-11-11',
            ['+375 (33) 222-22-22'],
            true,
        );
        $this->assert(count($links) === 4, 'work lines then mobile lines');
        $this->assert($links[0]['text'] === '+375 (17) 200-00-00', 'first work primary');
        $this->assert($links[1]['text'] === '+375 (17) 201-01-01', 'work extra');
        $this->assert(str_starts_with($links[0]['href'], 'tel:'), 'href on work');

        $mobileHidden = WorkPhonesDisplay::directoryContactLinks(
            '+375 (17) 200-00-00',
            ['+375 (17) 201-01-01'],
            '+375 (29) 111-11-11',
            ['+375 (33) 222-22-22'],
            false,
        );
        $this->assert(count($mobileHidden) === 2, 'work shown when mobile consent off');
        $this->assert(
            $mobileHidden === WorkPhonesDisplay::visibleLinks('+375 (17) 200-00-00', ['+375 (17) 201-01-01']),
            'only work links without mobile consent'
        );
    }

    private function testProfileExtrasWithoutPrimary(): void
    {
        $card = WorkPhonesDisplay::profileCardExtras(
            '+375 (17) 200-00-00',
            ['+375 (17) 200-00-00', '+375 (17) 201-01-01'],
        );
        $this->assert($card['WORK_PHONES'] === ['+375 (17) 201-01-01'], 'profile extras skip primary duplicate');
        $this->assert(count($card['WORK_PHONES_HREFS']) === 1, 'hrefs for extras');
        $this->assert(
            $card['WORK_PHONES_HREFS'][0] === MobPhonesDisplay::telHref('+375 (17) 201-01-01'),
            'tel href matches MobPhonesDisplay rules'
        );
    }

    private function testStorageReadySafe(): void
    {
        $select = WorkPhonesDisplay::appendSelect(['ID', 'NAME']);
        $this->assert(in_array('ID', $select, true), 'appendSelect keeps fields');
        $numbers = WorkPhonesDisplay::visibleNumbers('+375 (17) 200-00-00', null);
        $this->assert($numbers === ['+375 (17) 200-00-00'], 'primary only when storage unavailable');
        $withArray = WorkPhonesDisplay::visibleNumbers(
            '+375 (17) 200-00-00',
            ['+375 (17) 201-01-01'],
        );
        $this->assert(
            $withArray === ['+375 (17) 200-00-00', '+375 (17) 201-01-01'],
            'in-memory extras work without UF storage'
        );
    }

    private function testClearProfileCardExtras(): void
    {
        $cleared = WorkPhonesDisplay::clearProfileCardExtras([
            'WORK_PHONES' => ['+375 (17) 201-01-01'],
            'WORK_PHONES_HREFS' => ['tel:+375172010101'],
            'PHONE' => '+375 (17) 200-00-00',
        ]);
        $this->assert($cleared['WORK_PHONES'] === [], 'extras cleared');
        $this->assert($cleared['WORK_PHONES_HREFS'] === [], 'hrefs cleared');
        $this->assert($cleared['PHONE'] === '+375 (17) 200-00-00', 'other fields untouched');
    }
}

exit((new WorkPhonesDisplayTest())->run());