<?php

// Access: CLI only. One-off: makes FILES_COUNT_PHOTO and FILES_SIZE read-only (user type belveb_media_counter).
// Stored values are kept. Safe to run twice.
// php tools/media_counter_type.php [--dry-run]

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

$dry = in_array('--dry-run', $argv, true);

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\Media\MediaIblock;
use Bitrix\Main\Loader;

if (!Loader::includeModule('iblock') || MediaIblock::id() < 1) {
    fwrite(STDERR, "Module iblock and BELVEB_MEDIA_IBLOCK_ID are required\n");
    exit(1);
}

$exit = 0;
$gateway = new \CIBlockProperty();
foreach (['FILES_COUNT_PHOTO', 'FILES_SIZE'] as $code) {
    $property = \CIBlockProperty::GetList([], ['IBLOCK_ID' => MediaIblock::id(), 'CODE' => $code])->Fetch();
    if (!is_array($property)) {
        fwrite(STDOUT, "missing {$code}\n");
        $exit = 1;
        continue;
    }
    if ($property['USER_TYPE'] === 'belveb_media_counter') {
        fwrite(STDOUT, "ok {$code}\n");
        continue;
    }
    if ($dry) {
        fwrite(STDOUT, "would update {$code}\n");
        continue;
    }
    if ($gateway->Update((int) $property['ID'], ['USER_TYPE' => 'belveb_media_counter'])) {
        fwrite(STDOUT, "updated {$code}\n");
    } else {
        fwrite(STDOUT, "error {$code} {$gateway->LAST_ERROR}\n");
        $exit = 1;
    }
}

exit($exit);
