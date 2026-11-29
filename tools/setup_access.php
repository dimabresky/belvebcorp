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

$repoRoot = dirname(__DIR__);

require_once $repoRoot . '/php_interface/include/classes/Access/SetupAccessCli.php';

use Belveb\Access\SetupAccessCli;
use Belveb\Access\SetupAccessRunner;

$parsed = SetupAccessCli::parseArgv($argv, $repoRoot);
if ($parsed['error'] !== null) {
    fwrite(STDERR, $parsed['error'] . PHP_EOL);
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

$matrixPath = $repoRoot . '/config/access_matrix.json';

try {
    $runner = new SetupAccessRunner(
        $matrixPath,
        $parsed['apply'],
        $parsed['only'],
        $parsed['dumpIdsPath']
    );
    $code = $runner->run();
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

exit($code);