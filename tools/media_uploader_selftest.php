<?php

use Belveb\Media\MediaFileRepository;
use Belveb\Media\MediaHl;
use Belveb\Media\MediaIblock;
use Belveb\Media\UploadLimits;
use Bitrix\Main\Application;
use Bitrix\Main\Loader;

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// Stage 1 checks the highload, the album properties and the PHP limits.
// The synthetic zip run is added with the extractor.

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

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

$fail = static function (string $message): void {
    fwrite(STDOUT, 'FAIL ' . $message . PHP_EOL);
    exit(1);
};
$ok = static function (string $message): void {
    fwrite(STDOUT, 'OK ' . $message . PHP_EOL);
};
$warn = static function (string $message): void {
    fwrite(STDOUT, 'WARN ' . $message . PHP_EOL);
};

if (!Loader::includeModule('iblock') || !Loader::includeModule('highloadblock')) {
    $fail('modules iblock and highloadblock');
}
$ok('modules');

$iblockId = MediaIblock::id();
if ($iblockId < 1 || !is_array(\CIBlock::GetByID($iblockId)->Fetch())) {
    $fail('BELVEB_MEDIA_IBLOCK_ID');
}
$ok('iblock ' . $iblockId);

$properties = [
    'GALLERY' => ['S', 'belveb_media_gallery'],
    'FILES_COUNT_PHOTO' => ['N', ''],
    'FILES_SIZE' => ['N', ''],
];
foreach ($properties as $code => $expect) {
    $property = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => $code])->Fetch();
    if (!is_array($property)) {
        $fail('property ' . $code);
    }
    $type = (string) ($property['PROPERTY_TYPE'] ?? '');
    $userType = (string) ($property['USER_TYPE'] ?? '');
    if ($type !== $expect[0] || ($expect[1] !== '' && $userType !== $expect[1])) {
        $fail('property ' . $code . ' type');
    }
}
$ok('properties');

if (\Belveb\Media\AlbumCounters::recalc(0) !== null) {
    $fail('AlbumCounters invalid album');
}
$ok('album counters guard');

$hlId = MediaHl::id();
if ($hlId < 1) {
    $fail('highload BelvebMediaFile');
}
$ok('highload ' . $hlId);

$expected = [
    'UF_ALBUM_ID' => ['iblock_element', 'Y'],
    'UF_FILE_ID' => ['file', 'Y'],
    'UF_STATUS' => ['string', 'Y'],
    'UF_ERROR' => ['string', 'N'],
    'UF_SORT' => ['integer', 'Y'],
    'UF_TITLE' => ['string', 'Y'],
    'UF_ORIGINAL_NAME' => ['string', 'Y'],
    'UF_MIME' => ['string', 'Y'],
    'UF_SIZE' => ['integer', 'Y'],
    'UF_WIDTH' => ['integer', 'Y'],
    'UF_HEIGHT' => ['integer', 'Y'],
    'UF_ORIG_WIDTH' => ['integer', 'N'],
    'UF_ORIG_HEIGHT' => ['integer', 'N'],
    'UF_PREVIEW_ID' => ['file', 'N'],
    'UF_LARGE_ID' => ['file', 'N'],
    'UF_HASH' => ['string', 'Y'],
    'UF_JOB_ID' => ['string', 'N'],
    'UF_CREATED_AT' => ['datetime', 'Y'],
    'UF_UPDATED_AT' => ['datetime', 'N'],
    'UF_CREATED_BY' => ['integer', 'N'],
];
$foundFields = [];
$userField = new CUserTypeEntity();
$result = $userField->GetList([], ['ENTITY_ID' => 'HLBLOCK_' . $hlId]);
while ($row = $result->Fetch()) {
    $foundFields[(string) $row['FIELD_NAME']] = $row;
}
foreach ($expected as $name => $expect) {
    $row = $foundFields[$name] ?? null;
    if (!is_array($row)) {
        $fail('field ' . $name);
    }
    if ((string) $row['USER_TYPE_ID'] !== $expect[0] || (string) $row['MANDATORY'] !== $expect[1]) {
        $fail('field ' . $name . ' type');
    }
}
$ok('fields');

$indexes = [];
$indexRows = Application::getConnection()->query('SHOW INDEX FROM `' . MediaFileRepository::tableName() . '`');
while ($row = $indexRows->fetch()) {
    $indexes[(string) ($row['Key_name'] ?? '')] = true;
}
foreach (['ix_belveb_media_file_list', 'ux_belveb_media_file_hash', 'ix_belveb_media_file_job'] as $name) {
    if (!isset($indexes[$name])) {
        $fail('index ' . $name);
    }
}
$ok('indexes');

$columns = [];
$columnRows = Application::getConnection()->query('SHOW COLUMNS FROM `' . MediaFileRepository::tableName() . '`');
while ($row = $columnRows->fetch()) {
    $columns[] = (string) ($row['Field'] ?? '');
}
sort($columns);
if ($columns !== MediaFileRepository::columnNames()) {
    $fail('getMap columns');
}
$ok('columns');

if (!class_exists(ZipArchive::class)) {
    $fail('ext-zip');
}
if (!function_exists('finfo_open')) {
    $fail('ext-fileinfo');
}
$gd = function_exists('gd_info') ? gd_info() : [];
foreach (['JPEG Support', 'PNG Support', 'WebP Support'] as $feature) {
    if (empty($gd[$feature])) {
        $fail('gd ' . $feature);
    }
}
$ok('php extensions');

if (extension_loaded('imagick') && class_exists(Imagick::class)) {
    $heic = \Imagick::queryFormats('HEIC');
    $ok('imagick HEIC ' . (is_array($heic) && $heic !== [] ? 'yes' : 'no'));
} else {
    $ok('imagick absent');
}

$memory = UploadLimits::iniBytes('memory_limit');
if ($memory < 536870912) {
    $warn('memory_limit is below 512M');
} else {
    $ok('memory_limit');
}
$ok('max_execution_time=' . ini_get('max_execution_time') . ' (php-fpm value is not visible from CLI; keep it at 60 or more)');
$ok('upload_max_filesize=' . ini_get('upload_max_filesize') . ' post_max_size=' . ini_get('post_max_size') . ' chunk=' . UploadLimits::chunkBytes());

$tmp = UploadLimits::tmpDir();
$configured = defined('BELVEB_MEDIA_TMP_DIR') && trim((string) BELVEB_MEDIA_TMP_DIR) !== '';
if (!is_dir($tmp) || !is_writable($tmp)) {
    $fail('tmp dir ' . $tmp);
}
$doc = realpath((string) $_SERVER['DOCUMENT_ROOT']);
$realTmp = realpath($tmp);
$inside = $doc !== false && $realTmp !== false && str_starts_with($realTmp, rtrim($doc, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
if ($inside && $configured) {
    $fail('tmp dir is inside DOCUMENT_ROOT');
}
if ($inside && !$configured) {
    $warn('BELVEB_MEDIA_TMP_DIR is empty, tmp falls back inside DOCUMENT_ROOT');
}
$free = @disk_free_space($tmp);
if ($free !== false && $free < 21474836480) {
    $warn('tmp free space is below 20G');
}
$ok('tmp ' . $tmp);

synthetic($fail, $ok);
exit(0);

/**
 * Three GD images, a zip-slip name and a compressible 11MB entry. Nothing is written to the highload.
 *
 * @param callable(string): void $fail
 * @param callable(string): void $ok
 */
function synthetic(callable $fail, callable $ok): void
{
    $dir = sys_get_temp_dir() . '/belveb-media-selftest-' . getmypid();
    if (!mkdir($dir) && !is_dir($dir)) {
        $fail('synthetic dir');
    }

    $zipPath = $dir . '/sample.zip';
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
        $fail('synthetic zip');
    }
    for ($i = 1; $i <= 3; $i++) {
        $image = imagecreatetruecolor(32, 32);
        if ($image === false) {
            $fail('synthetic gd');
        }
        $path = $dir . '/photo-' . $i . '.png';
        imagepng($image, $path);
        unset($image);
        $zip->addFile($path, 'photo-' . $i . '.png');
    }
    $zip->addFromString('../evil.txt', '<?php echo 1;');
    $zip->addFromString('bomb.jpg', str_repeat("\0", 11 * 1024 * 1024));
    $zip->close();

    $plan = \Belveb\Media\ArchiveExtractor::plan($zipPath);
    if ($plan['error'] !== null) {
        $fail('synthetic plan ' . $plan['error']);
    }
    $names = array_column($plan['entries'], 'name');
    if (!in_array('photo-1.png', $names, true) || count($plan['entries']) !== 3) {
        $fail('synthetic photos');
    }
    $evil = false;
    $bomb = false;
    foreach ($plan['skipped'] as $row) {
        if (str_contains((string) $row['name'], 'evil')) {
            $evil = true;
        }
        if ($row['reason'] === 'bomb') {
            $bomb = true;
        }
    }
    if (!$evil || !$bomb) {
        $fail('synthetic skips');
    }

    $dest = $dir . '/out.png';
    \Belveb\Media\ArchiveExtractor::extract(
        $zipPath,
        (int) $plan['entries'][0]['index'],
        (int) $plan['entries'][0]['size'],
        $dest
    );
    if (!is_file($dest) || is_file(dirname($dir) . '/evil.txt')) {
        $fail('synthetic extract');
    }

    $ok('synthetic zip');
}
