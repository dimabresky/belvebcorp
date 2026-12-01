<?php

// CLI: align dept_<ID> / dept_manager_<ID> groups with UF_DEPARTMENT (TZ-1).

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

$repoRoot = dirname(__DIR__);
$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\Departments\Catalog;
use Belveb\Departments\Groups;
use Bitrix\Main\UserTable;

$dryRun = in_array('--dry-run', $argv, true);

foreach (Catalog::plain(false) as $dept) {
    $id = (int) ($dept['id'] ?? 0);
    if ($id < 1) {
        continue;
    }
    if ($dryRun) {
        fwrite(STDOUT, "ensure dept groups for element {$id}\n");
        continue;
    }
    $pair = Groups::ensureForDepartment($id);
    fwrite(STDOUT, "dept {$id}: staff={$pair['staff']}, managers={$pair['managers']}\n");
}

$synced = 0;
$list = UserTable::getList([
    'filter' => ['=ACTIVE' => 'Y'],
    'select' => ['ID'],
]);
while ($row = $list->fetch()) {
    if (!is_array($row)) {
        continue;
    }
    $userId = (int) $row['ID'];
    if ($userId < 1) {
        continue;
    }
    if ($dryRun) {
        fwrite(STDOUT, "sync user {$userId}\n");
        $synced++;
        continue;
    }
    Groups::syncUser($userId);
    $synced++;
}

fwrite(STDOUT, 'Users synced: ' . $synced . ($dryRun ? ' (dry-run)' : '') . PHP_EOL);