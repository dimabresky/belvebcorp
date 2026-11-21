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

try {
    $result = (new Belveb\VacanciesIblockInstaller())->install();
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

foreach ($result['messages'] as $message) {
    fwrite(STDOUT, $message . PHP_EOL);
}
fwrite(STDOUT, 'BELVEB_VACANCY_DEPARTMENTS_IBLOCK_ID=' . $result['departments']['id'] . PHP_EOL);
fwrite(STDOUT, 'BELVEB_VACANCIES_IBLOCK_ID=' . $result['vacancies']['id'] . PHP_EOL);
fwrite(STDOUT, 'departments ' . ($result['departments']['created'] ? 'created' : 'exists') . PHP_EOL);
fwrite(STDOUT, 'vacancies ' . ($result['vacancies']['created'] ? 'created' : 'exists') . PHP_EOL);
if ($result['sections'] === []) {
    fwrite(STDOUT, "sections exist\n");
} else {
    foreach ($result['sections'] as $code) {
        fwrite(STDOUT, 'section created ' . $code . PHP_EOL);
    }
}
if ($result['properties'] === []) {
    fwrite(STDOUT, "properties exist\n");
} else {
    foreach ($result['properties'] as $code) {
        fwrite(STDOUT, 'property created ' . $code . PHP_EOL);
    }
}
