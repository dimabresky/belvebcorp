<?php

// Access: CLI only. Copies PHOTO files into /upload/media/<album>/ and adds them to the media highload.
// The PHOTO property file is never reused: --clear-property deletes b_file rows of the property,
// so it runs only when every file of the album has a readable copy.
// php tools/migrate_media_photo.php --album=123 [--dry-run] [--clear-property] [--user=ID]
// php tools/migrate_media_photo.php --all [--dry-run] [--clear-property] [--user=ID]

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
$user = 0;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--album=')) {
        $album = (int) substr($arg, 8);
    } elseif ($arg === '--all') {
        $all = true;
    } elseif ($arg === '--dry-run') {
        $dry = true;
    } elseif ($arg === '--clear-property') {
        $clear = true;
    } elseif (str_starts_with($arg, '--user=')) {
        $user = (int) substr($arg, 7);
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
use Belveb\Media\ImageProcessor;
use Belveb\Media\MediaException;
use Belveb\Media\MediaFileRepository;
use Belveb\Media\MediaFileTable;
use Belveb\Media\MediaIblock;
use Belveb\Media\MediaStorage;
use Belveb\Media\UploadLimits;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;

if (!Loader::includeModule('iblock')) {
    fwrite(STDERR, "Module iblock is required\n");
    exit(1);
}

// Skip reasons ("decode", "too_large_pixels") as readable text.
Loc::loadMessages($documentRoot . '/local/components/belveb/media.uploader/class.php');
$reason = static function (MediaException $exception): string {
    $text = (string) Loc::getMessage('BELVEB_MEDIA_SKIP_' . strtoupper($exception->error));

    return $text !== '' ? $text . ' (' . $exception->error . ')' : $exception->error;
};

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
$recalculated = 0;
while ($element = $result->Fetch()) {
    $elementId = (int) $element['ID'];
    $ready = true;
    $wouldPhotos = 0;
    $wouldBytes = 0;
    $plan = [];
    $props = \CIBlockElement::GetProperty($iblockId, $elementId, [], ['CODE' => 'PHOTO']);
    while ($prop = $props->Fetch()) {
        if ((int) ($prop['VALUE'] ?? 0) > 0) {
            $plan[] = $prop;
        }
    }
    // Bitrix keeps multiple values in PROPERTY_VALUE_ID order.
    usort($plan, static fn (array $a, array $b): int => (int) $a['PROPERTY_VALUE_ID'] <=> (int) $b['PROPERTY_VALUE_ID']);

    foreach ($plan as $index => $prop) {
        $fileId = (int) $prop['VALUE'];
        $sort = 10 * ($index + 1);
        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file)) {
            fwrite(STDOUT, "skip {$elementId} {$fileId} missing\n");
            $ready = false;
            continue;
        }
        $mime = (string) ($file['CONTENT_TYPE'] ?? '');
        if (str_starts_with($mime, 'video/')) {
            fwrite(STDOUT, "skip {$elementId} {$file['ORIGINAL_NAME']} video\n");
            $ready = false; // the value stays in PHOTO, --clear-property would delete the file
            continue;
        }
        $name = (string) ($file['ORIGINAL_NAME'] ?: $file['FILE_NAME']);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($extension, UploadLimits::PHOTO_EXT, true)) {
            fwrite(STDOUT, "skip {$elementId} {$name} type\n");
            $ready = false;
            continue;
        }
        $path = rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') . (string) $file['SRC'];
        $hash = is_file($path) ? sha1_file($path) : false;
        if ($hash === false) {
            fwrite(STDOUT, "skip {$elementId} {$name} missing-file\n");
            $ready = false;
            continue;
        }
        $found = MediaFileRepository::findByHash($elementId, $hash);
        // findByHash() selects only ID and UF_TITLE, the file id needs the full row.
        $existing = $found !== null ? MediaFileRepository::get($elementId, (int) $found['ID']) : null;
        if ($existing !== null) {
            // Already imported: the copy must still be readable before the property can be cleared.
            $copy = \CFile::GetFileArray((int) ($existing['UF_FILE_ID'] ?? 0));
            $readable = is_array($copy) && is_file(rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') . (string) $copy['SRC']);
            if (!$readable || (int) $existing['UF_FILE_ID'] === $fileId) {
                $ready = false;
            }
            fwrite(STDOUT, ($readable ? 'exists' : 'broken-copy') . " {$elementId} {$name}\n");
            continue;
        }
        if ($dry) {
            $wouldPhotos++;
            $wouldBytes += (int) $file['FILE_SIZE'];
            fwrite(STDOUT, "would {$elementId} {$name}\n");
            continue;
        }
        $copyId = 0;
        $derived = [];
        try {
            $copyId = MediaStorage::saveOriginal($elementId, $path, $name, $mime);
            $derived = ImageProcessor::derive($elementId, $copyId);
            MediaFileRepository::add([
                'UF_ALBUM_ID' => $elementId,
                'UF_FILE_ID' => $copyId,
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
                'UF_CREATED_BY' => $user,
                'UF_CREATED_AT' => new DateTime(),
                'UF_UPDATED_AT' => new DateTime(),
            ]);
            $added++;
            fwrite(STDOUT, "added {$elementId} {$name}\n");
        } catch (MediaException $exception) {
            // No highload row points at these files, so remove them.
            // shortcut: a derive() failure after the preview was saved leaves that preview, delete it by hand if it shows up.
            foreach ([$copyId, (int) ($derived['previewId'] ?? 0), (int) ($derived['largeId'] ?? 0)] as $orphanId) {
                if ($orphanId > 0) {
                    \CFile::Delete($orphanId);
                }
            }
            $ready = false;
            fwrite(STDOUT, "error {$elementId} {$name} {$reason($exception)}\n");
        }
    }

    if ($dry) {
        $old = AlbumCounters::current($elementId);
        $new = MediaFileRepository::counts($elementId);
        fwrite(STDOUT, sprintf(
            "expected %d photos %d→%d bytes %d→%d\n",
            $elementId,
            $old['photos'],
            $new['photos'] + $wouldPhotos,
            $old['bytes'],
            $new['bytes'] + $wouldBytes
        ));
        continue;
    }
    AlbumCounters::recalc($elementId);
    $recalculated++;
    if ($clear && $ready) {
        fwrite(STDOUT, "clearing {$elementId}: all copies are readable\n");
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, ['PHOTO' => false]);
        fwrite(STDOUT, "cleared {$elementId}\n");
    } elseif ($clear) {
        fwrite(STDOUT, "keep {$elementId}: not every file has a readable copy\n");
    }
}

fwrite(STDOUT, "added={$added}, recalculated={$recalculated}\n");
