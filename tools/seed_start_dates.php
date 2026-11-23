<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// Usage from the site root: php local/tools/seed_start_dates.php --local
// Sets UF_START_DATE on 10 random employees who have no hire date yet:
// 5 to today, 5 to three days earlier. Does not create users or greetings.
// Skips anyone who already has a date, so a real hire date is not overwritten.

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
use Belveb\Welcome\Board;
use Belveb\Welcome\Period;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

if (!UserTable::getEntity()->hasField('UF_START_DATE')) {
    fwrite(STDERR, "UF_START_DATE is missing. Run tools/create_welcome_hlblock.php first.\n");
    exit(1);
}

$pool = [];
$list = UserTable::getList([
    'filter' => Employees::baseFilter(),
    'select' => ['ID', 'NAME', 'LAST_NAME', 'UF_START_DATE'],
    'order' => ['ID' => 'ASC'],
    'data_doubling' => false,
]);
while ($row = $list->fetch()) {
    $current = $row['UF_START_DATE'] ?? null;
    if ($current instanceof Date || (is_string($current) && trim($current) !== '')) {
        continue;
    }
    $id = (int) $row['ID'];
    $groups = array_map('intval', \CUser::GetUserGroup($id));
    if (in_array(1, $groups, true)) {
        continue;
    }
    $pool[] = [
        'id' => $id,
        'name' => trim((string) ($row['LAST_NAME'] ?? '') . ' ' . (string) ($row['NAME'] ?? '')),
    ];
}

if (count($pool) < 10) {
    fwrite(STDERR, 'Need 10 employees without a hire date, found ' . count($pool) . PHP_EOL);
    exit(1);
}

shuffle($pool);
$picked = array_slice($pool, 0, 10);
$today = Period::today();
$user = new \CUser();
foreach ($picked as $index => $person) {
    $start = Period::shift($today, $index < 5 ? 0 : -3);
    // UserTable::update throws NotImplementedException for b_user.
    if (!$user->Update($person['id'], ['UF_START_DATE' => $start->format('d.m.Y')])) {
        fwrite(STDERR, 'user ' . $person['id'] . ' was not updated: ' . $user->LAST_ERROR . PHP_EOL);
        exit(1);
    }
    fwrite(STDOUT, 'user ' . $person['id'] . ' ' . $person['name'] . ' start ' . $start->format('Y-m-d') . PHP_EOL);
}

Board::forget();
