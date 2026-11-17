<?php

namespace Belveb\Home;

use Belveb\Absence\Absent;
use Belveb\Birthday\Birthdays;
use Belveb\Birthday\Calendar;
use Belveb\People\Employees;
use Bitrix\Main\Type\Date;

/**
 * Counts for the home “Events” tab.
 */
final class EventsSummary
{
    /**
     * @return array{birthdays: int, newcomers: int, vacation: int}
     */
    public static function forViewer(int $viewerId, Date $today): array
    {
        [$from, $to] = Calendar::range('month', $today);

        return [
            'birthdays' => count(Birthdays::todayFor($viewerId, $today)),
            'newcomers' => Employees::countStartedBetween($from, $to),
            'vacation' => Absent::countOn($today),
        ];
    }
}
