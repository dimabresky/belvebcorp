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
use Bitrix\Main\GroupTable;
use Bitrix\Main\UserTable;

Catalog::forget();
Groups::resetCache();

$dryRun = in_array('--dry-run', $argv, true);
$verbose = in_array('--verbose', $argv, true);
$writeManagerUf = in_array('--write-manager-uf', $argv, true);

if ($dryRun) {
    fwrite(STDOUT, "DRY-RUN: no writes to groups or users.\n");
}
if ($writeManagerUf && $dryRun) {
    fwrite(STDERR, "--write-manager-uf requires a real run (without --dry-run).\n");
    exit(1);
}

$iblockId = Catalog::iblockId();
fwrite(STDOUT, 'departments_iblock_id=' . ($iblockId ?? 'null') . PHP_EOL);

$deptCount = 0;
foreach (Catalog::plain(false) as $dept) {
    $id = (int) ($dept['id'] ?? 0);
    if ($id < 1) {
        continue;
    }
    ++$deptCount;
    if ($dryRun) {
        fwrite(STDOUT, "ensure dept groups for element {$id} ({$dept['name']})\n");
        continue;
    }
    $pair = Groups::ensureForDepartment($id);
    $staffSid = Groups::staffStringId($id);
    $managerSid = Groups::managerStringId($id);
    fwrite(
        STDOUT,
        "dept {$id}: staff={$pair['staff']} ({$staffSid}), managers={$pair['managers']} ({$managerSid})\n"
    );
    if ($verbose && $pair['managers'] > 0) {
        $subs = Groups::subordinateGroupIds($pair['managers']);
        $planned = Groups::plannedManagerSubordinateGroupIds($pair['staff']);
        $main = Groups::mainModuleLetterForGroup($pair['managers']);
        fwrite(
            STDOUT,
            '  subordinates=' . json_encode($subs)
                . ' planned=' . json_encode($planned)
                . " main={$main}\n"
        );
        if ($subs !== $planned) {
            fwrite(STDOUT, "  note: run setup_access --apply --only=dept_subordinates to align (employer + dept_<ID>)\n");
        }
    }
}

$synced = 0;
$list = UserTable::getList([
    'filter' => ['=ACTIVE' => 'Y'],
    'select' => ['ID', 'LOGIN', 'UF_DEPARTMENT'],
]);
while ($row = $list->fetch()) {
    if (!is_array($row)) {
        continue;
    }
    $userId = (int) $row['ID'];
    if ($userId < 1) {
        continue;
    }
  /** @var array{userId: int, resolvedDepartment: int, added: list<int>, removed: list<int>, skipped: bool} $report */
    $report = Groups::syncUser($userId, [
        'dryRun' => $dryRun,
        'writeManagerUf' => $writeManagerUf,
    ]);
    $synced++;

    if (!$verbose) {
        continue;
    }

    $login = (string) ($row['LOGIN'] ?? '');
    $added = $report['added'];
    $removed = $report['removed'];
    $addLabels = self_groupLabels($added);
    $removeLabels = self_groupLabels($removed);
    fwrite(STDOUT, sprintf(
        "user %d (%s): resolvedDept=%d added=[%s] removed=[%s]\n",
        $userId,
        $login,
        (int) $report['resolvedDepartment'],
        implode(',', $addLabels),
        implode(',', $removeLabels)
    ));
}

fwrite(STDOUT, "departments_catalog={$deptCount}, users_synced={$synced}" . ($dryRun ? ' (dry-run)' : '') . PHP_EOL);

/**
 * @param list<int> $groupIds
 * @return list<string>
 */
function self_groupLabels(array $groupIds): array
{
    if ($groupIds === []) {
        return [];
    }
    $labels = [];
    $rows = GroupTable::getList([
        'filter' => ['@ID' => $groupIds],
        'select' => ['ID', 'STRING_ID'],
    ])->fetchAll();
    $byId = [];
    foreach ($rows as $g) {
        if (is_array($g)) {
            $byId[(int) $g['ID']] = (string) ($g['STRING_ID'] ?? ('G' . $g['ID']));
        }
    }
    foreach ($groupIds as $id) {
        $labels[] = $byId[$id] ?? ('G' . $id);
    }

    return $labels;
}