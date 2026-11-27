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

$sync = in_array('--sync', $argv, true);
$cleanup = in_array('--cleanup', $argv, true);
$dryRun = in_array('--dry-run', $argv, true);

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

$installer = new Belveb\ProfileCoverInstaller();

if ($cleanup) {
    try {
        $deleted = $installer->cleanup($dryRun);
    } catch (RuntimeException $exception) {
        fwrite(STDERR, $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    if ($dryRun) {
        fwrite(STDOUT, 'DRY-RUN: Would delete ' . count($deleted) . ' rows:' . PHP_EOL);
    } else {
        fwrite(STDOUT, 'DELETED=' . count($deleted) . PHP_EOL);
    }
    foreach ($deleted as $line) {
        fwrite(STDOUT, $line . PHP_EOL);
    }
    exit(0);
}

try {
    $result = $installer->install(['sync' => $sync]);
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'ID=' . $result['id'] . PHP_EOL);
$created = $result['created'];
$updated = $result['updated'];
fwrite(STDOUT, 'CREATED=' . ($created === [] ? '0' : implode(',', $created)) . PHP_EOL);
if ($updated !== []) {
    fwrite(STDOUT, 'UPDATED=' . implode(',', $updated) . PHP_EOL);
}
