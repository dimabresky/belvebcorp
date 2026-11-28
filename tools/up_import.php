<?php

use Belveb\UpImport\Importer;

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
    'local',
    'dry-run',
    'file:',
    'inbox:',
]);

if (!isset($options['local'])) {
    echo "Error: --local flag is required for safety\n";
    exit(1);
}

$lock = Importer::acquireLock();
if ($lock === null) {
    echo "Error: Import is already running (lock held)\n";
    echo "If you're sure no import is running, remove the lock file: /tmp/belveb_up_import.lock\n";
    exit(1);
}

$dryRun = isset($options['dry-run']);
$file = $options['file'] ?? null;
$inbox = $options['inbox'] ?? (defined('BELVEB_UP_INBOX') ? BELVEB_UP_INBOX : '');

if ($file !== null) {
    if (!is_file($file)) {
        Importer::releaseLock($lock);
        echo "Error: File not found: $file\n";
        exit(1);
    }

    $result = Importer::importFile($file, $dryRun);
    echo "File: " . basename($file) . "\n";
    echo "Type: " . $result['type'] . "\n";
    echo "Success: " . ($result['success'] ? 'yes' : 'no') . "\n";
    if ($result['error'] !== '') {
        echo "Error: " . $result['error'] . "\n";
    }

    $report = $result['report'];
    echo "\nCounters:\n";
    foreach ($report['counters'] as $key => $value) {
        echo "  $key: $value\n";
    }

    if (!empty($report['errors'])) {
        echo "\nErrors:\n";
        foreach ($report['errors'] as $error) {
            echo "  " . $error['tab'] . ": " . $error['error'] . "\n";
        }
    }

    Importer::releaseLock($lock);
    exit($result['success'] ? 0 : 1);
}

if ($inbox === '' || !is_dir($inbox)) {
    Importer::releaseLock($lock);
    echo "Error: Inbox directory not found or not configured\n";
    echo "Set BELVEB_UP_INBOX in .env or use --inbox=/path/to/inbox\n";
    exit(1);
}

echo "Importing from: $inbox\n";
echo "Dry run: " . ($dryRun ? 'yes' : 'no') . "\n\n";

$results = Importer::importInbox($inbox, $dryRun);

echo "\nImport complete\n";
echo "Files processed: " . count($results) . "\n\n";

foreach ($results as $result) {
    echo "File: " . $result['file'] . "\n";
    echo "  Type: " . $result['type'] . "\n";
    echo "  Success: " . ($result['success'] ? 'yes' : 'no') . "\n";

    $report = $result['report'];
    echo "  Created: " . $report['counters']['created'] . "\n";
    echo "  Updated: " . $report['counters']['updated'] . "\n";
    echo "  Deactivated: " . $report['counters']['deactivated'] . "\n";
    echo "  Skipped: " . $report['counters']['skipped'] . "\n";
    echo "  Failed: " . $report['counters']['failed'] . "\n";

    if (!empty($report['errors'])) {
        echo "  Errors: " . count($report['errors']) . "\n";
    }

    echo "\n";
}

Importer::releaseLock($lock);
exit(0);
