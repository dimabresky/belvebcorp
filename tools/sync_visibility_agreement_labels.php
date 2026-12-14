<?php

// Idempotently sync LABEL_TEXT for phone/birthday visibility UserConsent agreements (env agreement IDs).
// php tools/sync_visibility_agreement_labels.php [--dry-run]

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

$dryRun = in_array('--dry-run', $argv, true);

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

try {
    $result = (new Belveb\User\VisibilityAgreementLabelSync())->sync($dryRun);
} catch (\Throwable $exception) {
    $message = $exception->getMessage();
    if ($message !== '') {
        fwrite(STDERR, $message . PHP_EOL);
        AddMessage2Log($message, 'belveb.consent');
    }
    fwrite(STDERR, "FAIL\n");
    exit(1);
}

foreach ($result['updated'] as $role) {
    fwrite(STDOUT, 'updated ' . $role . PHP_EOL);
}
foreach ($result['skipped'] as $role) {
    fwrite(STDOUT, 'skipped ' . $role . PHP_EOL);
}
foreach ($result['missing'] as $role) {
    fwrite(STDOUT, 'missing ' . $role . PHP_EOL);
}
fwrite(STDOUT, "OK\n");