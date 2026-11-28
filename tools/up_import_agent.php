<?php

/**
 * Register or unregister UP Import agent.
 * 
 * Usage:
 *   php tools/up_import_agent.php --register [--dry-run]
 *   php tools/up_import_agent.php --unregister [--dry-run]
 *   php tools/up_import_agent.php --status
 *
 * --dry-run: show what would be done without actually doing it
 * --register: register the agent (idempotent)
 * --unregister: remove the agent
 * --status: show agent status
 */

use Belveb\UpImport\ImportAgent;

if (!isset($_SERVER['DOCUMENT_ROOT'])) {
    $_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/../..');
}
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_NO_ACCELERATOR_RESET', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('CLI only');
}

$options = getopt('', [
    'register',
    'unregister',
    'status',
    'dry-run',
]);

$dryRun = isset($options['dry-run']);

if (isset($options['status'])) {
    showStatus();
    exit(0);
}

if (isset($options['register'])) {
    registerAgent($dryRun);
    exit(0);
}

if (isset($options['unregister'])) {
    unregisterAgent($dryRun);
    exit(0);
}

echo "Usage:\n";
echo "  php tools/up_import_agent.php --register [--dry-run]\n";
echo "  php tools/up_import_agent.php --unregister [--dry-run]\n";
echo "  php tools/up_import_agent.php --status\n";
exit(1);

/**
 * Show agent status.
 */
function showStatus(): void
{
    $call = ImportAgent::getCall();
    $interval = ImportAgent::getInterval();

    $agent = \CAgent::GetList(
        ['ID' => 'DESC'],
        ['NAME' => $call]
    )->Fetch();

    echo "UP Import Agent Status\n";
    echo str_repeat('=', 60) . "\n";
    echo "Call: $call\n";
    echo "Configured interval: $interval seconds (" . formatInterval($interval) . ")\n";
    echo "\n";

    if ($agent === false) {
        echo "Status: NOT REGISTERED\n";
        echo "\n";
        echo "To register:\n";
        echo "  php tools/up_import_agent.php --register\n";
    } else {
        echo "Status: REGISTERED\n";
        echo "Agent ID: " . $agent['ID'] . "\n";
        echo "Active: " . ($agent['ACTIVE'] === 'Y' ? 'Yes' : 'No') . "\n";
        echo "Interval: " . $agent['AGENT_INTERVAL'] . " seconds (" . formatInterval((int) $agent['AGENT_INTERVAL']) . ")\n";
        echo "Next run: " . ($agent['NEXT_EXEC'] ?: 'unknown') . "\n";
        echo "Last run: " . ($agent['LAST_EXEC'] ?: 'never') . "\n";
        echo "\n";
        echo "To unregister:\n";
        echo "  php tools/up_import_agent.php --unregister\n";
    }

    echo "\n";
    echo "Environment:\n";
    echo "  BELVEB_UP_INBOX: " . (defined('BELVEB_UP_INBOX') ? BELVEB_UP_INBOX : '(not set)') . "\n";
    echo "  BELVEB_UP_AGENT_INTERVAL: " . (defined('BELVEB_UP_AGENT_INTERVAL') ? BELVEB_UP_AGENT_INTERVAL : '(not set, using default)') . "\n";
    echo "\n";
    echo "Note: This agent requires BX_CRONTAB=Y and bitrix/modules/main/tools/cron_events.php\n";
    echo "      Alternatively, run 'php tools/up_import.php --local --inbox=...' from cron.\n";
}

/**
 * Register agent (idempotent).
 */
function registerAgent(bool $dryRun): void
{
    $call = ImportAgent::getCall();
    $interval = ImportAgent::getInterval();

    $existing = \CAgent::GetList(
        ['ID' => 'DESC'],
        ['NAME' => $call]
    )->Fetch();

    if ($existing !== false) {
        echo "Agent already registered (ID: {$existing['ID']})\n";
        
        if ((int) $existing['AGENT_INTERVAL'] !== $interval) {
            echo "Updating interval: {$existing['AGENT_INTERVAL']} -> $interval seconds\n";
            
            if (!$dryRun) {
                \CAgent::Update($existing['ID'], [
                    'AGENT_INTERVAL' => $interval,
                ]);
                echo "✓ Interval updated\n";
            } else {
                echo "(dry-run, skipping update)\n";
            }
        } else {
            echo "Interval matches configuration ($interval seconds)\n";
        }
        
        return;
    }

    echo "Registering UP Import agent...\n";
    echo "  Call: $call\n";
    echo "  Interval: $interval seconds (" . formatInterval($interval) . ")\n";
    echo "  First run: +1 minute\n";

    if ($dryRun) {
        echo "(dry-run, skipping registration)\n";
        return;
    }

    $firstRun = (new \DateTime('+1 minute'))->format('d.m.Y H:i:s');

    $id = \CAgent::AddAgent(
        $call,
        '',           // module
        'N',          // period (N = by interval)
        $interval,    // interval
        '',           // date check
        'Y',          // active
        $firstRun,    // next exec
        30            // sort
    );

    if ($id === false) {
        echo "✗ Failed to register agent\n";
        exit(1);
    }

    echo "✓ Agent registered (ID: $id)\n";
    echo "\nAgent will start in 1 minute.\n";
    echo "Check status: php tools/up_import_agent.php --status\n";
}

/**
 * Unregister agent.
 */
function unregisterAgent(bool $dryRun): void
{
    $call = ImportAgent::getCall();

    $existing = \CAgent::GetList(
        ['ID' => 'DESC'],
        ['NAME' => $call]
    )->Fetch();

    if ($existing === false) {
        echo "Agent not registered (nothing to do)\n";
        return;
    }

    echo "Unregistering UP Import agent...\n";
    echo "  ID: {$existing['ID']}\n";
    echo "  Call: $call\n";

    if ($dryRun) {
        echo "(dry-run, skipping deletion)\n";
        return;
    }

    \CAgent::Delete($existing['ID']);
    echo "✓ Agent unregistered\n";
}

/**
 * Format interval in human-readable form.
 */
function formatInterval(int $seconds): string
{
    if ($seconds < 60) {
        return "{$seconds}s";
    }

    $minutes = (int) ($seconds / 60);
    if ($minutes < 60) {
        return "{$minutes}m";
    }

    $hours = (int) ($minutes / 60);
    $remainMinutes = $minutes % 60;
    
    if ($remainMinutes === 0) {
        return "{$hours}h";
    }

    return "{$hours}h {$remainMinutes}m";
}
