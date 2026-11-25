<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// Checks the pure day assembly. It does not read or write site data.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
if ($script === '' || realpath($script) !== realpath(__FILE__)) {
    fwrite(STDERR, "Run this file directly.\n");
    exit(1);
}

require dirname(__DIR__) . '/php_interface/include/classes/LeisureDates.php';
require dirname(__DIR__) . '/php_interface/include/classes/Home/EventsCalendar.php';

use Belveb\Home\EventsCalendar;

$failed = false;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'OK' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

$from = '2026-11-01';
$to = '2026-11-30';

$span = EventsCalendar::spanDays('2026-11-13', '2026-11-15', $from, $to);
$check('span inside the month', $span === ['2026-11-13', '2026-11-14', '2026-11-15']);

$edges = EventsCalendar::spanDays('2026-10-30', '2026-11-02', $from, $to);
$check('span clipped to the month', $edges === ['2026-11-01', '2026-11-02']);

$one = EventsCalendar::spanDays('13.11.2026 10:00', '', $from, $to);
$check('span one day without an end', $one === ['2026-11-13']);

$outside = EventsCalendar::spanDays('2026-12-01', '2026-12-02', $from, $to);
$check('span outside the month is empty', $outside === []);

$days = EventsCalendar::days([
    ['date' => '2026-10-31', 'title' => 'October', 'href' => '/leisure/a/'],
    ['date' => '2026-11-01', 'title' => 'First', 'href' => '/leisure/first/'],
    ['date' => '2026-11-13', 'title' => 'Leisure', 'href' => '/leisure/show/'],
    ['date' => '2026-11-13', 'title' => 'Room', 'href' => '/booking/my/'],
    ['date' => '2026-11-13', 'title' => 'Birthday', 'href' => '/employers/birthdays/', 'kind' => 'birthday'],
    ['date' => '2026-11-13', 'title' => 'Second', 'href' => '/employers/birthdays/', 'kind' => 'birthday'],
    ['date' => '2026-11-13', 'title' => '   ', 'href' => '/leisure/blank/'],
    ['date' => '2026-11-20', 'title' => 'Bad link', 'href' => '/leisure/../admin/'],
    ['date' => '2026-11-30', 'title' => 'Last', 'href' => '/leisure/last/'],
    ['date' => '2026-12-01', 'title' => 'December', 'href' => '/leisure/dec/'],
], $from, $to);

$check('first and last day of the month stay', isset($days['2026-11-01'], $days['2026-11-30']));
$check('days outside the month are dropped', !isset($days['2026-10-31'], $days['2026-12-01']));
$check('an empty day has no mark', !isset($days['2026-11-02']));
$check(
    'any source marks the day and a blank title is dropped',
    isset($days['2026-11-13'])
        && count($days['2026-11-13']) === 4
        && $days['2026-11-13'][0]['title'] === 'Leisure'
        && !isset($days['2026-11-13'][0]['kind'])
        && $days['2026-11-13'][2]['kind'] === 'birthday'
        && $days['2026-11-13'][3]['title'] === 'Second'
);
$check('a link that leaves the site path is cleared', ($days['2026-11-20'][0]['href'] ?? 'missing') === '');

exit($failed ? 1 : 0);
