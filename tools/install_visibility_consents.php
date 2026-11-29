<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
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

$result = (new Belveb\User\VisibilityConsentsInstaller())->install();
foreach ($result['created'] as $code) {
    fwrite(STDOUT, 'created ' . $code . PHP_EOL);
}
fwrite(STDOUT, "OK\n");