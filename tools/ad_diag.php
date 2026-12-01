<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// Usage: php local/tools/ad_diag.php <login> [--debug]
// The password is read from the terminal without echo. It is not stored or logged.
// --debug sets LDAP_OPT_DEBUG_LEVEL 7. That trace stays on this terminal and is not written to ad_logs.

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

$login = '';
$debug = false;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if ($arg === '--debug') {
        $debug = true;
        continue;
    }
    if ($arg === '--help' || $arg === '-h') {
        fwrite(STDOUT, "Usage: php local/tools/ad_diag.php <login> [--debug]\n");
        exit(0);
    }
    if ($login !== '') {
        fwrite(STDERR, "Usage: php local/tools/ad_diag.php <login> [--debug]\n");
        exit(1);
    }
    $login = $arg;
}
if ($login === '') {
    fwrite(STDERR, "Usage: php local/tools/ad_diag.php <login> [--debug]\n");
    exit(1);
}

fwrite(STDOUT, 'Password: ');
$restore = '';
$hidden = false;
if (function_exists('shell_exec') && function_exists('posix_isatty') && posix_isatty(STDIN)) {
    $current = shell_exec('stty -g 2>/dev/null');
    if (is_string($current) && trim($current) !== '') {
        $restore = trim($current);
        shell_exec('stty -echo 2>/dev/null');
        $hidden = true;
    }
}
try {
    $line = fgets(STDIN);
} finally {
    if ($hidden) {
        shell_exec('stty ' . escapeshellarg($restore) . ' 2>/dev/null');
        fwrite(STDOUT, PHP_EOL);
    }
}
$password = rtrim((string) $line, "\r\n");

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

if ($debug && function_exists('ldap_set_option')) {
    fwrite(STDERR, "LDAP trace (level 7) goes to this terminal only.\n");
    $option = defined('LDAP_OPT_DEBUG_LEVEL') ? LDAP_OPT_DEBUG_LEVEL : 0x5001;
    ldap_set_option(null, $option, 7);
}

try {
    $rows = Belveb\Auth\Directory::diagnose($login, $password);
} catch (Throwable $exception) {
    $password = '';
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
$password = '';

$failed = false;
foreach ($rows as $row) {
    if ($row['ok'] !== true) {
        $failed = true;
    }
    $mark = $row['ok'] ? 'ok' : 'FAIL';
    fwrite(STDOUT, $mark . ' ' . $row['step'] . ' ' . $row['ms'] . "ms\n");
    fwrite(STDOUT, '  ' . $row['text'] . "\n");
    if ((int) $row['errno'] !== 0 || (string) $row['diag'] !== '') {
        fwrite(STDOUT, '  errno=' . $row['errno'] . ' diag=' . $row['diag'] . "\n");
    }
}

if ($failed) {
    exit(1);
}

fwrite(STDOUT, "OK\n");
