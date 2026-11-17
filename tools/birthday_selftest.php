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
use Belveb\Birthday\CongratException;
use Belveb\Birthday\CongratTable;
use Belveb\Birthday\Congratulations;
use Belveb\People\Employees;
use Bitrix\Main\Application;
use Bitrix\Main\Event;
use Bitrix\Main\EventManager;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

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

$expect = static function (string $name, string $code, callable $call) use ($check): void {
    try {
        $call();
        $check($name, false);
    } catch (CongratException $exception) {
        $check($name, $exception->error === $code);
    }
};

if (!Congratulations::storageReady()) {
    $check('storage is installed', false);
    exit(1);
}

$staff = UserTable::getList([
    'filter' => Employees::baseFilter(),
    'select' => ['ID', 'PERSONAL_BIRTHDAY'],
    'limit' => 3,
    'data_doubling' => false,
])->fetchAll();
$check('three employees for the storage check', count($staff) === 3);
if (count($staff) !== 3) {
    exit(1);
}

$author = (int) $staff[0]['ID'];
$celebrant = (int) $staff[1]['ID'];
$later = (int) $staff[2]['ID'];
$original = [];
foreach ($staff as $row) {
    $original[(int) $row['ID']] = $row['PERSONAL_BIRTHDAY'] ?? null;
}

$before = (int) CongratTable::getCount();
$createdIds = [];
$connection = Application::getConnection();
$connection->startTransaction();
try {
    $today = new Date();
    $todayBirthday = new Date('1990-' . $today->format('m-d'), 'Y-m-d');
    $laterBirthday = new Date('1990-' . Calendar::shift($today, 10)->format('m-d'), 'Y-m-d');
    UserTable::update($celebrant, ['PERSONAL_BIRTHDAY' => $todayBirthday]);
    UserTable::update($later, ['PERSONAL_BIRTHDAY' => $laterBirthday]);

    $fired = 0;
    $events = EventManager::getInstance();
    $countKey = $events->addEventHandler('', Congratulations::EVENT, static function (Event $event) use (&$fired): void {
        $fired++;
    });

    $expect('nothing', 'message', static function () use ($author, $celebrant): void {
        Congratulations::congratulate($author, $celebrant, '   ', '');
    });
    $expect('long message', 'message', static function () use ($author, $celebrant): void {
        Congratulations::congratulate($author, $celebrant, str_repeat('а', 2501), 'gift');
    });
    $expect('unknown sticker', 'sticker', static function () use ($author, $celebrant): void {
        Congratulations::congratulate($author, $celebrant, 'selftest', 'missing');
    });
    $expect('unknown preset', 'preset', static function () use ($author, $celebrant): void {
        Congratulations::congratulate($author, $celebrant, 'selftest', 'gift', 'missing');
    });
    $expect('self', 'self', static function () use ($author): void {
        Congratulations::congratulate($author, $author, 'selftest', 'gift');
    });
    $expect('window', 'window', static function () use ($author, $later): void {
        Congratulations::congratulate($author, $later, 'selftest', 'gift');
    });

    $onlySticker = Congratulations::congratulate($author, $celebrant, '   ', 'gift');
    $createdIds[] = $onlySticker['id'];
    $stickerRow = CongratTable::getList([
        'filter' => ['=ID' => $onlySticker['id']],
        'select' => ['UF_MESSAGE', 'UF_STICKER'],
    ])->fetch();
    $check(
        'sticker without text',
        $onlySticker['id'] > 0
            && is_array($stickerRow)
            && ($stickerRow['UF_MESSAGE'] ?? '') === ''
            && ($stickerRow['UF_STICKER'] ?? '') === 'gift'
            && $fired === 1
    );
    CongratTable::delete($onlySticker['id']);
    $fired = 0;

    $onlyText = Congratulations::congratulate($author, $celebrant, 'selftest', '');
    $createdIds[] = $onlyText['id'];
    $textRow = CongratTable::getList([
        'filter' => ['=ID' => $onlyText['id']],
        'select' => ['UF_MESSAGE', 'UF_STICKER'],
    ])->fetch();
    $check(
        'text without sticker',
        $onlyText['id'] > 0
            && is_array($textRow)
            && ($textRow['UF_MESSAGE'] ?? '') === 'selftest'
            && ($textRow['UF_STICKER'] ?? '') === ''
            && $fired === 1
    );
    CongratTable::delete($onlyText['id']);
    $fired = 0;

    $saved = Congratulations::congratulate($author, $celebrant, "selftest\n\n\nline", 'gift', 'birthday');
    $createdIds[] = $saved['id'];
    $check('saved once', $saved['id'] > 0 && $saved['celebrated'] === $today->format('Y-m-d') && $fired === 1);
    $row = CongratTable::getList([
        'filter' => ['=ID' => $saved['id']],
        'select' => ['UF_MESSAGE', 'UF_NOTIFY_STATUS'],
    ])->fetch();
    $check(
        'message collapsed and pending',
        is_array($row) && ($row['UF_MESSAGE'] ?? '') === "selftest\n\nline" && ($row['UF_NOTIFY_STATUS'] ?? '') === 'pending'
    );
    $expect('already', 'already', static function () use ($author, $celebrant): void {
        Congratulations::congratulate($author, $celebrant, 'selftest', 'gift');
    });
    $check('event fired once', $fired === 1);

    CongratTable::delete($saved['id']);
    $events->removeEventHandler('', Congratulations::EVENT, $countKey);
    $events->addEventHandler('', Congratulations::EVENT, static function (Event $event): void {
        throw new RuntimeException('handler failed');
    });
    $again = Congratulations::congratulate($author, $celebrant, 'selftest', 'cake');
    $createdIds[] = $again['id'];
    $check('handler error keeps the row', $again['id'] > 0);
} catch (\Throwable $exception) {
    $check('storage checks threw ' . $exception::class, false);
} finally {
    $connection->rollbackTransaction();
}

foreach ($original as $id => $birthday) {
    $current = UserTable::getList([
        'filter' => ['=ID' => $id],
        'select' => ['PERSONAL_BIRTHDAY'],
        'limit' => 1,
    ])->fetch();
    $now = is_array($current) ? ($current['PERSONAL_BIRTHDAY'] ?? null) : null;
    $same = ($birthday instanceof Date && $now instanceof Date && $birthday->format('Y-m-d') === $now->format('Y-m-d'))
        || ($birthday === null && $now === null);
    if (!$same) {
        UserTable::update($id, ['PERSONAL_BIRTHDAY' => $birthday instanceof Date ? $birthday : null]);
    }
}
foreach ($createdIds as $id) {
    $left = CongratTable::getList([
        'filter' => ['=ID' => $id, '=UF_MESSAGE' => 'selftest'],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    if (!is_array($left)) {
        $left = CongratTable::getList([
            'filter' => ['=ID' => $id, '=UF_MESSAGE' => "selftest\n\nline"],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
    }
    if (is_array($left)) {
        CongratTable::delete($id);
        continue;
    }
    $empty = CongratTable::getList([
        'filter' => ['=ID' => $id, '=UF_MESSAGE' => '', '=UF_STICKER' => 'gift'],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    if (is_array($empty)) {
        CongratTable::delete($id);
    }
}
$check('table unchanged', (int) CongratTable::getCount() === $before);

exit($failed ? 1 : 0);
