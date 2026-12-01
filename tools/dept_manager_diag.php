<?php

// Read-only DeptManager access diagnostics for one user (login or numeric ID).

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

if ($argc < 2) {
    fwrite(STDERR, "Usage: php dept_manager_diag.php <login|userId>\n");
    fwrite(STDERR, "       php dept_manager_diag.php --employer-without-dept\n");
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

use Belveb\Departments\Diagnostics;
use Belveb\Departments\Groups;

$target = (string) $argv[1];
if ($target === '--employer-without-dept') {
    echo json_encode(
        Groups::employerUsersWithoutDeptStaffGroup(),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;
    exit(0);
}
if (ctype_digit($target)) {
    $payload = Diagnostics::forUserId((int) $target);
} else {
    $payload = Diagnostics::forLogin($target);
}

echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;