<?php

/**
 * Cron entry for Bitrix agents and background tasks (local/php_interface on the stand).
 *
 * Not bitrix/modules/main/tools/cron_events.php: with BX_CRONTAB_SUPPORT in dbconn.php
 * and check_agents=N, the stock script can run agent checks before BX_CRONTAB is set,
 * so CAgent::CheckAgents() selects the wrong agent subset and due agents are skipped.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

$documentRoot = realpath(__DIR__ . '/../..');
if ($documentRoot === false) {
    fwrite(STDERR, "Cannot resolve DOCUMENT_ROOT from " . __DIR__ . PHP_EOL);
    exit(1);
}

$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
$DOCUMENT_ROOT = $documentRoot;

if (!defined('NO_KEEP_STATISTIC')) {
    define('NO_KEEP_STATISTIC', true);
}
if (!defined('NOT_CHECK_PERMISSIONS')) {
    define('NOT_CHECK_PERMISSIONS', true);
}
if (!defined('BX_NO_ACCELERATOR_RESET')) {
    define('BX_NO_ACCELERATOR_RESET', true);
}
if (!defined('BX_CRONTAB')) {
    define('BX_CRONTAB', true);
}
if (!defined('BX_CRONTAB_SUPPORT')) {
    define('BX_CRONTAB_SUPPORT', true);
}
if (!defined('BX_WITH_ON_AFTER_EPILOG')) {
    define('BX_WITH_ON_AFTER_EPILOG', true);
}

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

@set_time_limit(0);
@ignore_user_abort(true);

CAgent::CheckAgents();
CEvent::CheckEvents();

if (CModule::IncludeModule('sender')) {
    \Bitrix\Sender\MailingManager::checkPeriod(false);
    \Bitrix\Sender\MailingManager::checkSend();
}

$backupScript = $documentRoot . '/bitrix/modules/main/tools/backup.php';
if (is_file($backupScript)) {
    require $backupScript;
}

CMain::FinalActions();