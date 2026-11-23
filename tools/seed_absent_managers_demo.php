<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// Demo rows only. Refuses to run without --local so a shared stand is not seeded by accident.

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

use Belveb\Absence\AbsenceException;
use Belveb\Absence\AbsenceTable;
use Belveb\Absence\RecordService;
use Belveb\AbsenceInstaller;
use Belveb\Departments\Catalog;
use Belveb\People\Employees;
use Belveb\People\Search;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

try {
    (new AbsenceInstaller())->install();
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

$admin = UserTable::getList([
    'filter' => ['=ACTIVE' => 'Y', '=GROUPS.GROUP_ID' => 1],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
$adminId = is_array($admin) ? (int) $admin['ID'] : 0;
if ($adminId < 1) {
    fwrite(STDERR, "Administrator was not found\n");
    exit(1);
}

$staff = [];
$list = UserTable::getList([
    'filter' => Employees::baseFilter(),
    'select' => ['ID'],
    'order' => ['LAST_NAME' => 'ASC', 'NAME' => 'ASC', 'ID' => 'ASC'],
    'data_doubling' => false,
    'limit' => 40,
]);
while ($row = $list->fetch()) {
    $staff[] = (int) $row['ID'];
}
$heads = [];
foreach (Catalog::visible() as $element) {
    foreach ($element['headIds'] ?? [] as $headId) {
        $headId = (int) $headId;
        if (in_array($headId, $staff, true)) {
            $heads[] = $headId;
        }
    }
}
$heads = array_values(array_unique($heads));
if (count($heads) >= 4) {
    $staff = $heads;
}
if (count($staff) < 4) {
    fwrite(STDERR, "Need at least 4 active employees\n");
    exit(1);
}

$day = static function (int $offset): string {
    $date = new Date();
    if ($offset !== 0) {
        $date->add(($offset > 0 ? '+' : '') . $offset . ' days');
    }

    return $date->format('Y-m-d');
};

$today = $day(0);
$specs = [
    [
        'external' => 'demo-absent-1',
        'type' => 'vacation',
        'start' => $today,
        'end' => $day(5),
        'substitute' => true,
        'acting' => false,
        'scope' => 'full',
        'scopeText' => '',
        'orderNum' => '12-О',
        'orderText' => 'о предоставлении отпуска',
        'orderDate' => $today,
    ],
    [
        'external' => 'demo-absent-2',
        'type' => 'trip',
        'start' => $today,
        'end' => $day(4),
        'substitute' => true,
        'acting' => true,
        'scope' => 'partial',
        'scopeText' => 'согласование документов',
        'orderNum' => '45-К',
        'orderText' => 'о направлении в командировку',
        'orderDate' => $today,
    ],
    [
        'external' => 'demo-absent-3',
        'type' => 'other',
        'start' => $today,
        'end' => $day(2),
        'substitute' => false,
        'acting' => false,
        'scope' => '',
        'scopeText' => '',
        'orderNum' => '',
        'orderText' => '',
        'orderDate' => '',
    ],
    [
        'external' => 'demo-absent-4',
        'type' => 'training',
        'start' => $day(1),
        'end' => $day(6),
        'substitute' => false,
        'acting' => false,
        'scope' => '',
        'scopeText' => '',
        'orderNum' => '',
        'orderText' => '',
        'orderDate' => '',
    ],
];

$existing = [];
$found = AbsenceTable::getList([
    'filter' => ['@UF_EXTERNAL_ID' => array_column($specs, 'external')],
    'select' => ['ID', 'UF_EXTERNAL_ID', 'UF_USER_ID'],
])->fetchAll();
foreach ($found as $row) {
    $existing[(string) $row['UF_EXTERNAL_ID']] = $row;
}

$used = [];
foreach ($specs as $spec) {
    $current = $existing[$spec['external']] ?? null;
    $userId = is_array($current) ? (int) $current['UF_USER_ID'] : 0;
    if ($userId < 1 || !Search::isStaff($userId) || isset($used[$userId])) {
        $userId = 0;
        foreach ($staff as $candidate) {
            if (!isset($used[$candidate])) {
                $userId = $candidate;
                break;
            }
        }
    }
    if ($userId < 1) {
        fwrite(STDERR, "No employee for {$spec['external']}\n");
        exit(1);
    }
    $used[$userId] = true;
    $substitute = 0;
    if ($spec['substitute'] === true) {
        foreach ($staff as $candidate) {
            if ($candidate !== $userId) {
                $substitute = $candidate;
                break;
            }
        }
    }
    $input = [
        'userId' => $userId,
        'type' => $spec['type'],
        'start' => $spec['start'],
        'end' => $spec['end'],
        'substitute' => $substitute,
        'acting' => $spec['acting'],
        'scope' => $spec['scope'],
        'scopeText' => $spec['scopeText'],
        'orderNum' => $spec['orderNum'],
        'orderDate' => $spec['orderDate'],
        'orderText' => $spec['orderText'],
        'active' => true,
    ];
    try {
        if (is_array($current)) {
            RecordService::update($adminId, (int) $current['ID'], $input);
            $id = (int) $current['ID'];
            echo 'updated ' . $spec['external'] . ' #' . $id . PHP_EOL;
        } else {
            $id = RecordService::create($adminId, $input);
            AbsenceTable::update($id, ['UF_EXTERNAL_ID' => $spec['external']]);
            echo 'created ' . $spec['external'] . ' #' . $id . PHP_EOL;
        }
    } catch (AbsenceException $exception) {
        fwrite(STDERR, $spec['external'] . ': ' . $exception->getMessage() . PHP_EOL);
        exit(1);
    }
}
