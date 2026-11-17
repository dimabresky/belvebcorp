<?php

// Access: CLI only. Copies PHOTO file ids into the media highload. Files stay in b_file.
// php tools/migrate_media_photo.php --album=123 [--dry-run] [--clear-property]
// php tools/migrate_media_photo.php --all [--dry-run] [--clear-property]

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
$clear = false;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--album=')) {
        $album = (int) substr($arg, 8);
    } elseif ($arg === '--all') {
        $all = true;
    } elseif ($arg === '--dry-run') {
        $dry = true;
    } elseif ($arg === '--clear-property') {
        $clear = true;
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

use Belveb\Media\ImageProcessor;
use Belveb\Media\MediaFileRepository;
use Belveb\Media\MediaFileTable;
use Belveb\Media\MediaIblock;
use Belveb\Media\UploadLimits;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;

if (!Loader::includeModule('iblock')) {
    fwrite(STDERR, "Module iblock is required\n");
    exit(1);
}

$iblockId = MediaIblock::id();
if ($iblockId < 1) {
    fwrite(STDERR, "BELVEB_MEDIA_IBLOCK_ID is empty\n");
    exit(1);
}

$filter = ['IBLOCK_ID' => $iblockId];
if ($album > 0) {
    $filter['ID'] = $album;
}
$result = \CIBlockElement::GetList(['ID' => 'ASC'], $filter, false, false, ['ID']);
$added = 0;
while ($element = $result->Fetch()) {
    $elementId = (int) $element['ID'];
    $ready = true;
    $sort = 0;
    $props = \CIBlockElement::GetProperty($iblockId, $elementId, ['sort' => 'asc'], ['CODE' => 'PHOTO']);
    while ($prop = $props->Fetch()) {
        $fileId = (int) ($prop['VALUE'] ?? 0);
        if ($fileId <= 0) {
            continue;
        }
        $sort = (int) ($prop['VALUE_SORT'] ?? $prop['SORT'] ?? 0);
        if ($sort <= 0) {
            $sort += 1000;
        }
        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file)) {
            fwrite(STDOUT, "skip {$elementId} {$fileId} missing\n");
            $ready = false;
            continue;
        }
        $mime = (string) ($file['CONTENT_TYPE'] ?? '');
        if (str_starts_with($mime, 'video/')) {
            fwrite(STDOUT, "skip {$elementId} {$file['ORIGINAL_NAME']} video\n");
            continue;
        }
        $name = (string) ($file['ORIGINAL_NAME'] ?: $file['FILE_NAME']);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($extension, UploadLimits::PHOTO_EXT, true)) {
            fwrite(STDOUT, "skip {$elementId} {$name} type\n");
            continue;
        }
        $path = rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') . (string) $file['SRC'];
        $hash = is_file($path) ? sha1_file($path) : false;
        if ($hash === false) {
            fwrite(STDOUT, "skip {$elementId} {$name} missing-file\n");
            $ready = false;
            continue;
        }
        if (MediaFileRepository::existsHash($elementId, $hash)) {
            fwrite(STDOUT, "exists {$elementId} {$name}\n");
            continue;
        }
        if ($dry) {
            fwrite(STDOUT, "would {$elementId} {$name}\n");
            continue;
        }
        try {
            $derived = ImageProcessor::derive($elementId, $fileId);
            MediaFileRepository::add([
                'UF_ALBUM_ID' => $elementId,
                'UF_FILE_ID' => $fileId,
                'UF_STATUS' => MediaFileTable::STATUS_READY,
                'UF_SORT' => $sort,
                'UF_TITLE' => \Belveb\Media\FileNameCodec::title($name),
                'UF_ORIGINAL_NAME' => $name,
                'UF_MIME' => $mime,
                'UF_SIZE' => (int) $file['FILE_SIZE'],
                'UF_WIDTH' => $derived['width'],
                'UF_HEIGHT' => $derived['height'],
                'UF_ORIG_WIDTH' => $derived['origWidth'],
                'UF_ORIG_HEIGHT' => $derived['origHeight'],
                'UF_PREVIEW_ID' => $derived['previewId'],
                'UF_LARGE_ID' => $derived['largeId'],
                'UF_HASH' => $hash,
                'UF_CREATED_AT' => new DateTime(),
            ]);
            $added++;
            fwrite(STDOUT, "added {$elementId} {$name}\n");
        } catch (RuntimeException $exception) {
            $ready = false;
            fwrite(STDOUT, "error {$elementId} {$name} {$exception->getMessage()}\n");
        }
    }
    if ($clear && !$dry && $ready) {
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, ['PHOTO' => false]);
        fwrite(STDOUT, "cleared {$elementId}\n");
    }
}

fwrite(STDOUT, "added={$added}\n");
