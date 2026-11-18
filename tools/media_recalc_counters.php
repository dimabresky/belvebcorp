<?php

// Access: CLI only. Sets FILES_COUNT_PHOTO / FILES_SIZE of media albums from the highload (status=ready).
// php tools/media_recalc_counters.php --album=409 [--dry-run]
// php tools/media_recalc_counters.php --all [--dry-run]
// Exit code: 0 on success, 1 on bad arguments or a missing iblock.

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

$album = 0;
$all = false;
$dry = false;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--album=')) {
        $album = (int) substr($arg, 8);
    } elseif ($arg === '--all') {
        $all = true;
    } elseif ($arg === '--dry-run') {
        $dry = true;
    }
}
if (($album <= 0 && !$all) || ($album > 0 && $all)) {
    fwrite(STDERR, "Pass --album=<ID> or --all.\n");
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

use Belveb\Media\AlbumCounters;
use Belveb\Media\MediaIblock;
use Bitrix\Main\Loader;

if (!Loader::includeModule('iblock') || MediaIblock::id() < 1) {
    fwrite(STDERR, "Module iblock and BELVEB_MEDIA_IBLOCK_ID are required\n");
    exit(1);
}

$total = 0;
$progress = static function (int $id, array $old, array $new) use (&$total): void {
    $total++;
    fwrite(STDOUT, sprintf(
        "album=%d photos %d→%d bytes %d→%d\n",
        $id,
        $old['photos'],
        $new['photos'],
        $old['bytes'],
        $new['bytes']
    ));
};

$changed = $all
    ? AlbumCounters::recalcAll($progress, $dry)
    : AlbumCounters::recalcMany([$album], $progress, $dry);

fwrite(STDOUT, sprintf("albums=%d changed=%d%s\n", $total, $changed, $dry ? ' (dry-run)' : ''));
exit(0);
