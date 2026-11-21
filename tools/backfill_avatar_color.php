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

use Belveb\User\Avatar;
use Bitrix\Main\UserTable;

if (!Avatar::storageReady()) {
    fwrite(STDERR, "UF_AVATAR_COLOR is missing. Run create_avatar_color.php first.\n");
    exit(1);
}

$dry = in_array('--dry-run', $argv ?? [], true);
$last = 0;
$assigned = 0;
$skipped = 0;
do {
    $rows = UserTable::getList([
        'filter' => ['>ID' => $last],
        'select' => ['ID', 'UF_AVATAR_COLOR'],
        'order' => ['ID' => 'ASC'],
        'limit' => 500,
    ])->fetchAll();
    foreach ($rows as $row) {
        $id = (int) ($row['ID'] ?? 0);
        if ($id > $last) {
            $last = $id;
        }
        $stored = trim((string) ($row['UF_AVATAR_COLOR'] ?? ''));
        if (isset(Avatar::PALETTE[$stored])) {
            $skipped++;
            continue;
        }
        $assigned++;
        if (!$dry) {
            Avatar::colorCode($id, $stored);
        }
    }
} while (count($rows) === 500);

fwrite(STDOUT, 'assigned / skipped: ' . $assigned . ' / ' . $skipped . PHP_EOL);
