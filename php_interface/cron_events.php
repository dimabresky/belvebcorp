<?php

/**
 * Cron entry for Bitrix background tasks (local/php_interface on the stand).
 *
 * Mirrors bitrix/modules/main/tools/cron_events.php and adds an explicit
 * CAgent::CheckAgents(): the stock script never calls it; agents run only
 * via Application::initializeBackgroundJobs when main/check_agents = Y.
 * With check_agents = N (agents on cron), the stock cron does not run agents.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

$_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/../..');
if ($_SERVER['DOCUMENT_ROOT'] === false) {
    fwrite(STDERR, 'Cannot resolve DOCUMENT_ROOT from ' . __DIR__ . PHP_EOL);
    exit(1);
}
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('BX_WITH_ON_AFTER_EPILOG', true);
define('BX_NO_ACCELERATOR_RESET', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

@set_time_limit(0);
@ignore_user_abort(true);

if (CModule::IncludeModule('sender')) {
    \Bitrix\Sender\MailingManager::checkPeriod(false);
    \Bitrix\Sender\MailingManager::checkSend();
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/tools/backup.php';

CAgent::CheckAgents();

CMain::FinalActions();