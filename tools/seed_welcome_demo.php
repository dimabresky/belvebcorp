<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// Demo start dates only. Refuses to run without --local so a shared stand is not seeded by accident.
// Not part of the production rollout: do not run it on the shared dev stand.
// Optional numeric arguments are existing user ids. The script does not create users or greetings.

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

if (!in_array('--local', $argv ?? [], true)) {
    fwrite(STDERR, "Refusing to run without --local\n");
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

use Belveb\People\Employees;
use Belveb\Welcome\Period;
use Bitrix\Main\UserTable;

$entity = UserTable::getEntity();
if (!$entity->hasField('UF_START_DATE')) {
    fwrite(STDERR, "UF_START_DATE is missing. Run tools/create_welcome_hlblock.php first.\n");
    exit(1);
}

$asked = [];
foreach ($argv ?? [] as $arg) {
    if (is_string($arg) && ctype_digit($arg)) {
        $asked[] = (int) $arg;
    }
}

$ids = [];
if ($asked !== []) {
    $list = UserTable::getList([
        'filter' => ['@ID' => $asked, '=ACTIVE' => 'Y'],
        'select' => ['ID'],
    ]);
    while ($row = $list->fetch()) {
        $ids[] = (int) $row['ID'];
    }
} else {
    $list = UserTable::getList([
        'filter' => Employees::baseFilter(),
        'select' => ['ID'],
        'order' => ['ID' => 'ASC'],
        'limit' => 40,
        'data_doubling' => false,
    ]);
    while ($row = $list->fetch()) {
        $id = (int) $row['ID'];
        $groups = array_map('intval', \CUser::GetUserGroup($id));
        if (in_array(1, $groups, true)) {
            continue;
        }
        $ids[] = $id;
        if (count($ids) === 4) {
            break;
        }
    }
}

if ($ids === []) {
    fwrite(STDERR, "No employees to update\n");
    exit(1);
}

$today = Period::today();
$shifts = [0, -1, -3, -6];
$duties = $entity->hasField('UF_DUTIES');
foreach ($ids as $index => $id) {
    $start = Period::shift($today, $shifts[$index] ?? 0);
    $fields = ['UF_START_DATE' => $start];
    if ($duties) {
        $current = UserTable::getList([
            'filter' => ['=ID' => $id],
            'select' => ['UF_DUTIES'],
            'limit' => 1,
        ])->fetch();
        $text = is_array($current) ? trim((string) ($current['UF_DUTIES'] ?? '')) : '';
        if ($text === '') {
            $fields['UF_DUTIES'] = 'Знакомство с командой';
        }
    }
    $updated = UserTable::update($id, $fields);
    if (!$updated->isSuccess()) {
        fwrite(STDERR, 'user ' . $id . ' was not updated' . PHP_EOL);
        exit(1);
    }
    fwrite(STDOUT, 'user ' . $id . ' start ' . $start->format('Y-m-d') . PHP_EOL);
}
