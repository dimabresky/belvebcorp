<?php

// Access: CLI only. Creates the e2e-* folder and albums with generated photos for the media pages.
// php tools/seed_media.php            adds what is missing, a second run adds nothing twice
// php tools/seed_media.php --purge    deletes only the e2e-* folders, albums and their photos
// A server whose name has no "dev" refuses to run without --force.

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

$purge = in_array('--purge', $argv, true);
$force = in_array('--force', $argv, true);

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\Media\MediaCatalogSeeder;
use Bitrix\Main\Config\Option;

$server = strtolower((string) Option::get('main', 'server_name', ''));
if (!$force && !str_contains($server, 'dev')) {
    fwrite(STDERR, "The server name \"{$server}\" does not look like dev. Pass --force to run here.\n");
    exit(1);
}

$log = static function (string $message): void {
    fwrite(STDOUT, $message . PHP_EOL);
};

try {
    $seeder = new MediaCatalogSeeder();
    if ($purge) {
        $log('removed albums: ' . $seeder->purge($log));
    } else {
        $result = $seeder->seed($log);
        $log('albums=' . $result['albums'] . ', photos added=' . $result['photos']);
    }
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
