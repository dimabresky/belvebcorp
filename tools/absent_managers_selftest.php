<?php

// Access: CLI only. Writes are marked SELFTEST-ABSENT and removed in finally.
// Schema changes from the installer stay: a second run only adds what is missing.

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

use Belveb\Absence\AbsenceException;
use Belveb\Absence\Access;
use Belveb\Absence\AbsenceService;
use Belveb\Absence\AbsenceTable;
use Belveb\Absence\Absent;
use Belveb\Absence\Board;
use Belveb\Absence\Enums;
use Belveb\Absence\Period;
use Belveb\Absence\Person;
use Belveb\Absence\RecordService;
use Belveb\AbsenceInstaller;
use Belveb\Awards\Employee;
use Belveb\People\Employees;
use Bitrix\Main\Application;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

$failed = false;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'ok' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

$first = (new AbsenceInstaller())->install();
$second = (new AbsenceInstaller())->install();
$blockId = (int) $first['id'];
$check('installer stable', $blockId > 0 && $blockId === (int) $second['id'] && $second['created'] === false);

$fieldNames = [
    'UF_ACTING',
    'UF_SCOPE',
    'UF_SCOPE_TEXT',
    'UF_ORDER_NUM',
    'UF_ORDER_DATE',
    'UF_ORDER_TEXT',
    'UF_TAB_NUMBER',
    'UF_EXTERNAL_ID',
    'UF_TYPE_CODE',
    'UF_TYPE_TITLE',
    'UF_ACTIVE',
];
$userField = new CUserTypeEntity();
foreach ($fieldNames as $name) {
    $found = $userField->GetList([], [
        'ENTITY_ID' => 'HLBLOCK_' . $blockId,
        'FIELD_NAME' => $name,
    ])->Fetch();
    $check('field ' . $name, is_array($found));
}
foreach (['training', 'other'] as $xml) {
    $check('type ' . $xml, Enums::id('UF_TYPE', $xml) > 0);
}
$check('source up', Enums::id('UF_SOURCE', 'up') > 0);
foreach (['full', 'partial'] as $xml) {
    $check('scope ' . $xml, Enums::id('UF_SCOPE', $xml) > 0);
}

$connection = Application::getConnection();
foreach ([
    'dates' => ['UF_DATE_FROM', 'UF_DATE_TO'],
    'source' => ['UF_SOURCE', 'UF_ACTIVE'],
    'external' => ['UF_EXTERNAL_ID'],
] as $label => $columns) {
    $check('index ' . $label, $connection->getIndexName(AbsenceTable::getTableName(), $columns, true) !== null);
}

$group = GroupTable::getList([
    'filter' => ['=STRING_ID' => 'editor_absence'],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
$check('group editor_absence', is_array($group));

$map = [];
foreach (AbsenceTable::getMap() as $field) {
    $map[] = $field->getName();
}
$check('map fields', array_diff($fieldNames, $map) === []);

$today = Period::today();
$window = Period::window($today, 'today');
$week = Period::window($today, 'week');
$check('window today', Period::iso($window['from']) === Period::iso($window['to']));
$weekEnd = new Date(Period::iso($week['from']), 'Y-m-d');
$weekEnd->add('6 days');
$check('window week', Period::iso($week['to']) === Period::iso($weekEnd));
$tomorrow = new Date(Period::iso($today), 'Y-m-d');
$tomorrow->add('1 day');
$check('today misses tomorrow', Period::overlaps($tomorrow, $tomorrow, $window['from'], $window['to']) === false);
$check('week includes tomorrow', Period::overlaps($tomorrow, $tomorrow, $week['from'], $week['to']) === true);
$open = Period::caption($today, $today, null);
$check('caption open', $open['kind'] === 'open' && $open['text'] === 'Дата выхода неизвестна');
$same = Period::caption($today, $today, $today);
$check('caption today', $same['kind'] === 'until' && $same['days'] === 0 && $same['text'] === 'Выйдет сегодня');
$later = new Date(Period::iso($today), 'Y-m-d');
$later->add('3 days');
$until = Period::caption($today, $today, $later);
$check('caption until', $until['kind'] === 'until' && $until['days'] === 3 && $until['text'] === 'Выйдет через 3 дня');
$starts = Period::caption($today, $tomorrow, $later);
$check('caption starts', $starts['kind'] === 'starts' && $starts['days'] === 1 && $starts['text'] === 'Начнётся через 1 день');
$check('plural', Period::daysWord(1) === 'день' && Period::daysWord(2) === 'дня' && Period::daysWord(5) === 'дней' && Period::daysWord(11) === 'дней' && Period::daysWord(21) === 'день');
$dismissField = Employee::dismissField();
if ($dismissField !== null) {
    $check('dismissed past', Person::left([$dismissField => '2000-01-01']) === true);
    $check('dismissed future', Person::left([$dismissField => '2099-01-01']) === false);
}

$admin = UserTable::getList([
    'filter' => ['=ACTIVE' => 'Y', '=GROUPS.GROUP_ID' => 1],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
$adminId = is_array($admin) ? (int) $admin['ID'] : 0;
$check('administrator', $adminId > 0);

$staff = [];
if ($adminId > 0) {
    $people = UserTable::getList([
        'filter' => Employees::baseFilter(),
        'select' => ['ID', 'LAST_NAME', 'NAME'],
        'order' => ['ID' => 'ASC'],
        'data_doubling' => false,
        'limit' => 30,
    ]);
    while ($row = $people->fetch()) {
        $staff[(int) $row['ID']] = $row;
    }
}
$check('employees', $staff !== []);

if ($staff !== []) {
    $sample = (int) array_key_first($staff);
    $listed = true;
    try {
        AbsenceService::listFor($sample);
    } catch (Throwable) {
        $listed = false;
    }
    $check('profile listFor', $listed);
}

$denied = false;
try {
    Board::list(['userId' => 0]);
} catch (AbsenceException) {
    $denied = true;
}
$check('guest denied', $denied);

if ($adminId > 0) {
    $empty = Board::list(['userId' => $adminId, 'date' => '1900-01-01', 'period' => 'today']);
    $check('empty board', ($empty['ready'] ?? false) === true && ($empty['total'] ?? -1) === 0 && ($empty['items'] ?? null) === []);
}

$trash = [];
$cleanup = static function () use (&$trash): void {
    foreach ($trash as $id) {
        try {
            AbsenceTable::delete((int) $id);
        } catch (Throwable) {
        }
    }
    $rows = AbsenceTable::getList([
        'filter' => ['%UF_EXTERNAL_ID' => 'SELFTEST-ABSENT'],
        'select' => ['ID', 'UF_EXTERNAL_ID'],
    ])->fetchAll();
    foreach ($rows as $row) {
        if (!str_starts_with((string) ($row['UF_EXTERNAL_ID'] ?? ''), 'SELFTEST-ABSENT')) {
            continue;
        }
        try {
            AbsenceTable::delete((int) $row['ID']);
        } catch (Throwable) {
        }
    }
    Board::forget();
};

$busy = static function (int $userId, string $from, string $to) use (&$trash): bool {
    $start = Period::fromMixed($from);
    $end = Period::fromMixed($to);
    if ($start === null) {
        return true;
    }
    $rows = AbsenceTable::getList([
        'filter' => ['=UF_USER_ID' => $userId],
        'select' => ['ID', 'UF_DATE_FROM', 'UF_DATE_TO'],
    ])->fetchAll();
    foreach ($rows as $row) {
        if (in_array((int) $row['ID'], $trash, true)) {
            continue;
        }
        $otherFrom = Period::fromMixed($row['UF_DATE_FROM'] ?? null);
        if ($otherFrom === null) {
            continue;
        }
        $otherTo = Period::fromMixed($row['UF_DATE_TO'] ?? null);
        $beforeOtherEnd = $otherTo === null || $start->getTimestamp() <= $otherTo->getTimestamp();
        $otherBeforeEnd = $end === null || $otherFrom->getTimestamp() <= $end->getTimestamp();
        if ($beforeOtherEnd && $otherBeforeEnd) {
            return true;
        }
    }

    return false;
};

try {
    if ($adminId > 0 && $staff !== []) {
        $iso = static function (int $offset): string {
            $date = Period::today();
            if ($offset !== 0) {
                $date->add(($offset > 0 ? '+' : '') . $offset . ' days');
            }

            return $date->format('Y-m-d');
        };
        $free = static function (string $from, string $to) use ($staff, $busy): int {
            foreach (array_keys($staff) as $userId) {
                if (!$busy($userId, $from, $to)) {
                    return $userId;
                }
            }

            return 0;
        };
        $mark = static function (int $id, string $external) use (&$trash): void {
            $trash[] = $id;
            AbsenceTable::update($id, ['UF_EXTERNAL_ID' => $external]);
        };
        $input = static function (int $userId, string $type, string $start, string $end, array $extra = []): array {
            return array_merge([
                'userId' => $userId,
                'type' => $type,
                'start' => $start,
                'end' => $end,
                'substitute' => 0,
                'active' => true,
            ], $extra);
        };

        $todayIso = $iso(0);
        $owner = $free($todayIso, $iso(6));
        $check('free employee', $owner > 0);
        if ($owner > 0) {
            $order = false;
            try {
                RecordService::create($adminId, $input($owner, 'vacation', '2099-05-05', '2099-05-01'));
            } catch (AbsenceException $exception) {
                $order = str_contains($exception->getMessage(), 'не раньше');
            }
            $check('end before start', $order);

            $samePerson = false;
            try {
                RecordService::create($adminId, $input($owner, 'vacation', '2099-05-10', '2099-05-12', [
                    'substitute' => $owner,
                ]));
            } catch (AbsenceException $exception) {
                $samePerson = str_contains($exception->getMessage(), 'другого сотрудника');
            }
            $check('substitute is owner', $samePerson);

            $vacationBefore = Absent::countOn(Period::today());
            $searchId = RecordService::create($adminId, $input($owner, 'vacation', $todayIso, $todayIso, [
                'orderNum' => 'SELFTEST',
                'orderDate' => $todayIso,
                'orderText' => 'проверка',
            ]));
            $mark($searchId, 'SELFTEST-ABSENT-SEARCH');
            $last = trim((string) ($staff[$owner]['LAST_NAME'] ?? ''));
            if ($last === '') {
                $last = trim((string) ($staff[$owner]['NAME'] ?? ''));
            }
            $found = Board::list(['userId' => $adminId, 'date' => $todayIso, 'period' => 'today', 'q' => mb_substr($last, 0, 40)]);
            $ids = array_map(static fn (array $item): int => (int) $item['id'], $found['items'] ?? []);
            $check('search finds', in_array($searchId, $ids, true));
            $card = null;
            foreach ($found['items'] ?? [] as $item) {
                if ((int) $item['id'] === $searchId) {
                    $card = $item;
                }
            }
            $person = is_array($card) ? ($card['person'] ?? []) : [];
            $check('public card', is_array($person) && !array_key_exists('email', $person) && !array_key_exists('phones', $person) && !array_key_exists('tabNumber', $person));
            $miss = Board::list([
                'userId' => $adminId,
                'date' => $todayIso,
                'period' => 'today',
                'q' => 'zzz-selftest-absent-nomatch',
            ]);
            $check('search misses', ($miss['total'] ?? -1) === 0);

            $weekId = RecordService::create($adminId, $input($owner, 'training', $iso(1), $iso(3)));
            $mark($weekId, 'SELFTEST-ABSENT-WEEK');
            $todayItems = Board::list(['userId' => $adminId, 'date' => $todayIso, 'period' => 'today']);
            $todayIds = array_map(static fn (array $item): int => (int) $item['id'], $todayItems['items'] ?? []);
            $weekItems = Board::list(['userId' => $adminId, 'date' => $todayIso, 'period' => 'week']);
            $weekIds = array_map(static fn (array $item): int => (int) $item['id'], $weekItems['items'] ?? []);
            $check('today hides future', !in_array($weekId, $todayIds, true) && in_array($weekId, $weekIds, true));
            $check('vacation count includes hr', Absent::countOn(Period::today()) === $vacationBefore + 1);
            $selfUser = 0;
            foreach (array_keys($staff) as $userId) {
                if ($userId !== $owner && !$busy($userId, $todayIso, $todayIso)) {
                    $selfUser = $userId;
                    break;
                }
            }
            if ($selfUser > 0) {
                $selfVacation = (int) AbsenceTable::add([
                    'UF_USER_ID' => $selfUser,
                    'UF_TYPE' => Enums::id('UF_TYPE', 'vacation'),
                    'UF_DATE_FROM' => new Date($todayIso, 'Y-m-d'),
                    'UF_DATE_TO' => new Date($todayIso, 'Y-m-d'),
                    'UF_SOURCE' => Enums::id('UF_SOURCE', 'self'),
                    'UF_CREATED_BY' => $adminId,
                    'UF_DATE_CREATE' => new DateTime(),
                    'UF_ACTIVE' => 1,
                    'UF_NOTIFY' => 0,
                    'UF_EXTERNAL_ID' => 'SELFTEST-ABSENT-SELFVAC',
                ])->getId();
                $trash[] = $selfVacation;
                $check('vacation count skips self', $selfVacation > 0 && Absent::countOn(Period::today()) === $vacationBefore + 1);
                AbsenceTable::delete($selfVacation);
            }

            RecordService::update($adminId, $searchId, $input($owner, 'vacation', $todayIso, $todayIso, [
                'active' => false,
            ]));
            $check('vacation count skips inactive', Absent::countOn(Period::today()) === $vacationBefore);

            RecordService::delete($adminId, $searchId);
            $after = Board::list(['userId' => $adminId, 'date' => $todayIso, 'period' => 'today', 'q' => mb_substr($last, 0, 40)]);
            $afterIds = array_map(static fn (array $item): int => (int) $item['id'], $after['items'] ?? []);
            $check('delete leaves board', !in_array($searchId, $afterIds, true));

            $other = 0;
            foreach (array_keys($staff) as $userId) {
                if ($userId !== $owner && !$busy($userId, $todayIso, $todayIso)) {
                    $other = $userId;
                    break;
                }
            }
            $check('second employee', $other > 0);
            if ($other > 0) {
                $firstId = RecordService::create($adminId, $input($other, 'trip', $todayIso, $todayIso));
                $mark($firstId, 'SELFTEST-ABSENT-OVERLAP');
                $overlap = false;
                try {
                    $extra = RecordService::create($adminId, $input($other, 'vacation', $todayIso, $iso(1)));
                    $trash[] = $extra;
                } catch (AbsenceException $exception) {
                    $overlap = str_contains($exception->getMessage(), 'пересека');
                }
                $check('overlap refused', $overlap);
            }

            $selfId = (int) AbsenceTable::add([
                'UF_USER_ID' => $owner,
                'UF_TYPE' => Enums::id('UF_TYPE', 'sick'),
                'UF_DATE_FROM' => new Date('2099-03-01', 'Y-m-d'),
                'UF_DATE_TO' => new Date('2099-03-01', 'Y-m-d'),
                'UF_SOURCE' => Enums::id('UF_SOURCE', 'self'),
                'UF_CREATED_BY' => $adminId,
                'UF_DATE_CREATE' => new DateTime(),
                'UF_ACTIVE' => 1,
                'UF_NOTIFY' => 0,
                'UF_EXTERNAL_ID' => 'SELFTEST-ABSENT-SELF',
            ])->getId();
            $trash[] = $selfId;
            $hidden = RecordService::create($adminId, $input($owner, 'vacation', '2099-03-02', '2099-03-03', [
                'active' => false,
            ]));
            $mark($hidden, 'SELFTEST-ABSENT-HIDDEN');
            Board::forget();
            $selfBoard = Board::list(['userId' => $adminId, 'date' => '2099-03-01', 'period' => 'today']);
            $hiddenBoard = Board::list(['userId' => $adminId, 'date' => '2099-03-02', 'period' => 'today']);
            $selfIds = array_map(static fn (array $item): int => (int) $item['id'], $selfBoard['items'] ?? []);
            $hiddenIds = array_map(static fn (array $item): int => (int) $item['id'], $hiddenBoard['items'] ?? []);
            $check('board skips self and inactive', !in_array($selfId, $selfIds, true) && !in_array($hidden, $hiddenIds, true));

            $hrId = RecordService::create($adminId, $input($owner, 'vacation', '2099-06-01', '2099-06-05'));
            $mark($hrId, 'SELFTEST-ABSENT-HR');
            AbsenceTable::update($hrId, ['UF_TAB_NUMBER' => 'SELFTEST-ABSENT-TAB', 'UF_ORDER_TEXT' => '']);
            $imported = RecordService::upsertFromUp([[
                'userId' => $owner,
                'tabNumber' => 'SELFTEST-ABSENT-TAB',
                'start' => '2099-06-01',
                'end' => '2099-06-05',
                'type' => 'vacation',
                'orderText' => 'imported',
            ]]);
            $afterHr = AbsenceTable::getByPrimary($hrId)->fetch();
            $upId = (int) ($imported['created'][0] ?? 0);
            if ($upId > 0) {
                $trash[] = $upId;
            }
            $upRow = $upId > 0 ? AbsenceTable::getByPrimary($upId)->fetch() : null;
            $check('upsert keeps hr', is_array($afterHr) && Enums::xml((int) ($afterHr['UF_SOURCE'] ?? 0)) === 'hr' && trim((string) ($afterHr['UF_ORDER_TEXT'] ?? '')) === '');
            $check('upsert creates up', is_array($upRow) && Enums::xml((int) $upRow['UF_SOURCE']) === 'up' && trim((string) ($upRow['UF_ORDER_TEXT'] ?? '')) === 'imported');

            $upExternal = RecordService::upsertFromUp([[
                'externalId' => 'SELFTEST-ABSENT-UP',
                'userId' => $owner,
                'start' => '2099-07-01',
                'end' => '2099-07-04',
                'type' => 'vacation',
                'active' => true,
                'orderText' => 'до',
            ]]);
            $liveId = (int) ($upExternal['created'][0] ?? 0);
            if ($liveId > 0) {
                $trash[] = $liveId;
                RecordService::update($adminId, $liveId, $input($owner, 'vacation', '2099-07-01', '2099-07-04', [
                    'active' => false,
                ]));
                RecordService::upsertFromUp([[
                    'externalId' => 'SELFTEST-ABSENT-UP',
                    'userId' => $owner,
                    'start' => '2099-07-01',
                    'end' => '2099-07-04',
                    'type' => 'vacation',
                    'active' => true,
                    'orderText' => 'после деактива',
                ]]);
                $live = AbsenceTable::getByPrimary($liveId)->fetch();
                $check('upsert does not reactivate', is_array($live) && (int) ($live['UF_ACTIVE'] ?? 1) === 0 && trim((string) ($live['UF_ORDER_TEXT'] ?? '')) === 'после деактива');
            } else {
                $check('upsert does not reactivate', false);
            }

            $missing = RecordService::upsertFromUp([[
                'externalId' => 'SELFTEST-ABSENT-NONE',
                'tabNumber' => 'SELFTEST-ABSENT-NO-SUCH-TAB',
                'start' => '2099-08-01',
                'end' => '2099-08-02',
                'type' => 'vacation',
            ]]);
            $check('upsert skips unknown user', ($missing['created'] ?? []) === [] && ($missing['skipped'][0]['reason'] ?? '') === 'user');

            $duplicate = RecordService::upsertFromUp([[
                'externalId' => 'SELFTEST-ABSENT-DUP',
                'userId' => $owner,
                'start' => '2099-09-01',
                'end' => '2099-09-03',
                'type' => 'vacation',
                'orderText' => 'первая',
            ]]);
            $duplicateId = (int) ($duplicate['created'][0] ?? 0);
            if ($duplicateId > 0) {
                $trash[] = $duplicateId;
                $copy = AbsenceTable::add([
                    'UF_USER_ID' => $owner,
                    'UF_TYPE' => Enums::id('UF_TYPE', 'vacation'),
                    'UF_DATE_FROM' => new Date('2099-09-01', 'Y-m-d'),
                    'UF_DATE_TO' => new Date('2099-09-03', 'Y-m-d'),
                    'UF_SOURCE' => Enums::id('UF_SOURCE', 'up'),
                    'UF_CREATED_BY' => 0,
                    'UF_DATE_CREATE' => new DateTime(),
                    'UF_ACTIVE' => 1,
                    'UF_NOTIFY' => 0,
                    'UF_EXTERNAL_ID' => 'SELFTEST-ABSENT-DUP',
                    'UF_ORDER_TEXT' => 'копия',
                ])->getId();
                $trash[] = (int) $copy;
                RecordService::upsertFromUp([[
                    'externalId' => 'SELFTEST-ABSENT-DUP',
                    'userId' => $owner,
                    'start' => '2099-09-01',
                    'end' => '2099-09-03',
                    'type' => 'vacation',
                    'orderText' => 'вторая',
                ]]);
                $left = AbsenceTable::getList([
                    'filter' => [
                        '=UF_EXTERNAL_ID' => 'SELFTEST-ABSENT-DUP',
                        '=UF_SOURCE' => Enums::id('UF_SOURCE', 'up'),
                    ],
                    'select' => ['ID', 'UF_ORDER_TEXT'],
                ])->fetchAll();
                $check('upsert collapses external id', (int) $copy > 0 && count($left) === 1 && trim((string) ($left[0]['UF_ORDER_TEXT'] ?? '')) === 'вторая');
            } else {
                $check('upsert collapses external id', false);
            }

            $activeUser = $free('2099-11-01', '2099-11-05');
            if ($activeUser > 0) {
                $activeId = RecordService::create($adminId, $input($activeUser, 'vacation', '2099-11-01', '2099-11-05', [
                    'orderText' => 'приказ',
                ]));
                $trash[] = $activeId;
                RecordService::setActive($adminId, $activeId, false);
                $stored = AbsenceTable::getByPrimary($activeId)->fetch();
                $check(
                    'setActive keeps order',
                    is_array($stored)
                    && (int) ($stored['UF_ACTIVE'] ?? 1) === 0
                    && trim((string) ($stored['UF_ORDER_TEXT'] ?? '')) === 'приказ'
                );
            } else {
                $check('setActive keeps order', false);
            }
            $editor = 0;
            foreach (array_keys($staff) as $userId) {
                if (!Access::isAdmin($userId)) {
                    $editor = $userId;
                    break;
                }
            }
            $selfOwner = $free('2099-12-01', '2099-12-02');
            if ($editor > 0 && $selfOwner > 0) {
                $selfId = (int) AbsenceTable::add([
                    'UF_USER_ID' => $selfOwner,
                    'UF_TYPE' => Enums::id('UF_TYPE', 'sick'),
                    'UF_DATE_FROM' => new Date('2099-12-01', 'Y-m-d'),
                    'UF_DATE_TO' => new Date('2099-12-02', 'Y-m-d'),
                    'UF_SOURCE' => Enums::id('UF_SOURCE', 'self'),
                    'UF_CREATED_BY' => $selfOwner,
                    'UF_DATE_CREATE' => new DateTime(),
                    'UF_ACTIVE' => 1,
                    'UF_NOTIFY' => 0,
                    'UF_EXTERNAL_ID' => 'SELFTEST-ABSENT-SELFLOCK',
                ])->getId();
                $trash[] = $selfId;
                $denied = false;
                try {
                    RecordService::setActive($editor, $selfId, false);
                } catch (AbsenceException) {
                    $denied = true;
                }
                $still = AbsenceTable::getByPrimary($selfId)->fetch();
                $check('setActive self denied', $selfId > 0 && $denied && is_array($still) && (int) ($still['UF_ACTIVE'] ?? 0) === 1);
            } else {
                $check('setActive self denied', false);
            }
        }
    }
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    $failed = true;
} finally {
    $cleanup();
}

if ($failed) {
    fwrite(STDERR, "Self-test failed\n");
    exit(1);
}

echo "ok\n";
exit(0);
