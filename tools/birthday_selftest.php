<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.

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

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\Birthday\Calendar;
use Bitrix\Main\Type\Date;

$failed = false;

$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'OK' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

$day = static function (string $iso): Date {
    return new Date($iso, 'Y-m-d');
};

$leapBirthday = $day('2000-02-29');
$yearEnd = $day('1990-12-31');

$miss = Calendar::occurrence($leapBirthday, 2027);
$check('occurrence 2027-02-29 is absent', $miss === null);

$leap = Calendar::occurrence($leapBirthday, 2028);
$check('occurrence 2028-02-29', $leap !== null && $leap->format('Y-m-d') === '2028-02-29');

$nearest = Calendar::nearestOccurrence($yearEnd, $day('2027-01-02'));
$check('nearest 31.12 on 02.01 is this year', $nearest !== null && $nearest->format('Y-m-d') === '2027-12-31');

$todayBirthday = $day('2026-11-16');
$check('state open on the day', Calendar::state($todayBirthday, $todayBirthday, false, false) === 'open');
$check('state closed the next day', Calendar::state($todayBirthday, $day('2026-11-17'), false, false) === 'closed');
$check('state future', Calendar::state($day('2026-11-17'), $todayBirthday, false, false) === 'future');
$check('state done wins over closed', Calendar::state($todayBirthday, $day('2026-11-20'), true, false) === 'done');
$check('state self', Calendar::state($todayBirthday, $todayBirthday, false, true) === 'self');

$week = Calendar::range('week', $day('2026-12-30'));
$check(
    'range week crosses the year',
    $week[0]->format('Y-m-d') === '2026-12-30' && $week[1]->format('Y-m-d') === '2027-01-05'
);
$february = Calendar::range('month', $day('2027-02-10'));
$check(
    'range month non-leap February',
    $february[0]->format('Y-m-d') === '2027-02-01' && $february[1]->format('Y-m-d') === '2027-02-28'
);
$leapMonth = Calendar::range('month', $day('2028-02-10'));
$check(
    'range month leap February',
    $leapMonth[0]->format('Y-m-d') === '2028-02-01' && $leapMonth[1]->format('Y-m-d') === '2028-02-29'
);

$forms = [1 => 1, 2 => 2, 5 => 5, 11 => 5, 21 => 1, 22 => 2, 25 => 5];
foreach ($forms as $count => $form) {
    $check('colleagues ' . $count, Calendar::colleagues($count) === $form);
}

$check('isToday on the day', Calendar::isToday($day('1991-11-16'), $day('2026-11-16')) === true);
$check('isToday skips 29 February', Calendar::isToday($leapBirthday, $day('2027-02-28')) === false);
$check('isToday leap day', Calendar::isToday($leapBirthday, $day('2028-02-29')) === true);

exit($failed ? 1 : 0);
