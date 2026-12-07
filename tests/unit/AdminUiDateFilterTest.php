<?php

/**
 * Run: php tests/unit/AdminUiDateFilterTest.php
 */

namespace Bitrix\Main;

class ObjectException extends \Exception
{
}

require_once __DIR__ . '/stubs/BitrixDate.php';
require_once __DIR__ . '/../../php_interface/include/classes/Admin/AdminUiDateFilter.php';

use Belveb\Admin\AdminUiDateFilter;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;

final class AdminUiDateFilterTest
{
    private int $passed = 0;

    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "AdminUiDateFilter Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testReadFrom();
        $this->testReadTo();
        $this->testParseDate();
        $this->testBoundsAsDates();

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

    private function testReadFrom(): void
    {
        $values = [
            '>=CREATED_AT' => '2024-02-01',
            '>CREATED_AT' => '2024-02-02',
            'CREATED_AT_from' => '2024-02-03',
        ];
        $this->assert(AdminUiDateFilter::readFrom($values, 'CREATED_AT') === '2024-02-01', 'readFrom prefers >=');
        unset($values['>=CREATED_AT']);
        $this->assert(AdminUiDateFilter::readFrom($values, 'CREATED_AT') === '2024-02-02', 'readFrom falls back to >');
        unset($values['>CREATED_AT']);
        $this->assert(AdminUiDateFilter::readFrom($values, 'CREATED_AT') === '2024-02-03', 'readFrom falls back to _from');
        $this->assert(AdminUiDateFilter::readFrom([], 'CREATED_AT') === null, 'readFrom empty');
    }

    private function testReadTo(): void
    {
        $values = [
            '<=CREATED_AT' => '2024-03-01',
            '<CREATED_AT' => '2024-03-02',
            'CREATED_AT_to' => '2024-03-03',
        ];
        $this->assert(AdminUiDateFilter::readTo($values, 'CREATED_AT') === '2024-03-01', 'readTo prefers <=');
        unset($values['<=CREATED_AT']);
        $this->assert(AdminUiDateFilter::readTo($values, 'CREATED_AT') === '2024-03-02', 'readTo falls back to <');
        unset($values['<CREATED_AT']);
        $this->assert(AdminUiDateFilter::readTo($values, 'CREATED_AT') === '2024-03-03', 'readTo falls back to _to');
    }

    private function testParseDate(): void
    {
        $date = new Date('2024-04-10', 'Y-m-d');
        $this->assert(AdminUiDateFilter::parseDate($date)?->format('Y-m-d') === '2024-04-10', 'parseDate keeps Date');
        $this->assert(
            AdminUiDateFilter::parseDate(new DateTime('15.04.2024 12:00:00', 'd.m.Y H:i:s'))?->format('Y-m-d') === '2024-04-15',
            'parseDate from DateTime'
        );
        $this->assert(AdminUiDateFilter::parseDate('2024-05-20')?->format('Y-m-d') === '2024-05-20', 'parseDate Y-m-d');
        $this->assert(AdminUiDateFilter::parseDate('21.05.2024')?->format('Y-m-d') === '2024-05-21', 'parseDate d.m.Y');
        $this->assert(AdminUiDateFilter::parseDate('') === null, 'parseDate empty');
        $this->assert(AdminUiDateFilter::parseDate('not-a-date') === null, 'parseDate junk');
    }

    private function testBoundsAsDates(): void
    {
        $bounds = AdminUiDateFilter::boundsAsDates([
            '>=PERIOD' => '01.06.2024',
            '<=PERIOD' => '2024-06-30',
        ], 'PERIOD');
        $this->assert($bounds['from']?->format('Y-m-d') === '2024-06-01', 'bounds from');
        $this->assert($bounds['to']?->format('Y-m-d') === '2024-06-30', 'bounds to');
    }
}

exit((new AdminUiDateFilterTest())->run());