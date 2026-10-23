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
require dirname(__DIR__) . '/php_interface/include/classes/ResourcesIblockInstaller.php';
require dirname(__DIR__) . '/php_interface/include/classes/ResourcesCatalogSeeder.php';

try {
    $result = (new Belveb\ResourcesIblockInstaller())->install();
    $seed = (new Belveb\ResourcesCatalogSeeder())->seed();
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, $result['message'] . PHP_EOL);
fwrite(STDOUT, 'CODE=belveb_resources' . PHP_EOL);
fwrite(STDOUT, 'ID=' . $result['id'] . PHP_EOL);
fwrite(STDOUT, $seed['message'] . PHP_EOL);
fwrite(STDOUT, 'CREATED=' . $seed['created'] . PHP_EOL);
fwrite(STDOUT, 'SKIPPED=' . $seed['skipped'] . PHP_EOL);
