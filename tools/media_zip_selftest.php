<?php

// Access: CLI only. Checks the archive request parser, the file names and the ZIP writer. No Bitrix needed.
// php tools/media_zip_selftest.php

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

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
foreach (['ZipException', 'Selection', 'ArchiveNames', 'ZipPacker'] as $class) {
    require $root . '/php_interface/include/classes/Media/' . $class . '.php';
}

use Belveb\Media\ArchiveNames;
use Belveb\Media\Selection;
use Belveb\Media\ZipException;
use Belveb\Media\ZipPacker;

$fail = 0;
$check = static function (string $name, bool $ok) use (&$fail): void {
    fwrite(STDOUT, ($ok ? 'OK ' : 'FAIL ') . $name . PHP_EOL);
    $fail += $ok ? 0 : 1;
};
$reason = static function (callable $call): string {
    try {
        $call();
    } catch (ZipException $exception) {
        return $exception->reason;
    }

    return '';
};

// Selection
$check('all', Selection::fromInput(['all' => 'Y'])->all === true);
$check('ids: strings, duplicates and order', Selection::fromInput(['ids' => ['3', 2, '3']])->ids === [3, 2]);
$check('no ids', $reason(static fn () => Selection::fromInput([])) === 'invalid');
$check('empty ids', $reason(static fn () => Selection::fromInput(['ids' => []])) === 'invalid');
$check('ids as a string', Selection::fromInput(['ids' => '4,5,4'])->ids === [4, 5]);
$check('ids as a broken string', $reason(static fn () => Selection::fromInput(['ids' => '4,,5'])) === 'invalid');
$check('ids as an empty string', $reason(static fn () => Selection::fromInput(['ids' => ''])) === 'invalid');
$check('ids is not a list', $reason(static fn () => Selection::fromInput(['ids' => 5])) === 'invalid');
$check('5001 ids as a string', $reason(static fn () => Selection::fromInput(['ids' => implode(',', range(1, 5001))])) === 'invalid');
$check('zero id', $reason(static fn () => Selection::fromInput(['ids' => [0]])) === 'invalid');
$check('negative id', $reason(static fn () => Selection::fromInput(['ids' => ['-1']])) === 'invalid');
$check('text id', $reason(static fn () => Selection::fromInput(['ids' => ['1; DROP']])) === 'invalid');
$check('5000 ids', count(Selection::fromInput(['ids' => range(1, 5000)])->ids) === 5000);
$check('5001 ids', $reason(static fn () => Selection::fromInput(['ids' => range(1, 5001)])) === 'invalid');
$check('all must be Y', $reason(static fn () => Selection::fromInput(['all' => 'N'])) === 'invalid');

// Names
$check('archive name', ArchiveNames::archive('summer-day', '2026-08-15') === 'summer-day_2026-08-15.zip');
$check('archive name of a selection', ArchiveNames::archive('summer-day', '2026-08-15', 3) === 'summer-day_2026-08-15_выбрано-3.zip');
$check('archive name without a date', ArchiveNames::archive('summer-day', '') === 'summer-day.zip');
$used = [];
$item = static fn (string $title, string $original = 'IMG.JPG', string $mime = 'image/jpeg'): array => ['id' => 1, 'title' => $title, 'originalName' => $original, 'mime' => $mime];
$check('entry: title and extension', ArchiveNames::entry($item('Сцена'), 'a', 1, $used) === 'Сцена.jpg');
$check('entry: duplicate', ArchiveNames::entry($item('Сцена'), 'a', 2, $used) === 'Сцена (2).jpg');
$check('entry: duplicate without regard to case', ArchiveNames::entry($item('СЦЕНА'), 'a', 3, $used) === 'СЦЕНА (3).jpg');
$check('entry: empty title', ArchiveNames::entry($item(' '), 'day', 7, $used) === 'day-0007.jpg');
$check('entry: no extension, by mime', ArchiveNames::entry($item('x', 'noext', 'image/webp'), 'a', 1, $used) === 'x.webp');
$check('entry: forbidden characters', ArchiveNames::entry($item('a/b:c*?'), 'a', 1, $used) === 'abc.jpg');

// Writer: Content-Length from the simulation must be the size of the real archive.
$dir = sys_get_temp_dir() . '/media_zip_selftest_' . getmypid();
mkdir($dir);
$files = [];
foreach (['Сцена.jpg' => 3000, 'Зал.jpg' => 70000, 'empty.jpg' => 0] as $name => $size) {
    $path = $dir . '/' . md5($name);
    file_put_contents($path, $size > 0 ? random_bytes($size) : '');
    $files[] = ['name' => $name, 'path' => $path, 'size' => $size];
}
$missing = "Не удалось:\r\nфото-1\r\n";

$sim = ZipPacker::create(fopen('php://memory', 'w+b'), true);
ZipPacker::fill($sim, $files, $missing);
$length = $sim->finish();

$memory = fopen('php://memory', 'w+b');
$zip = ZipPacker::create($memory, false);
ZipPacker::fill($zip, $files, $missing);
$zip->finish();
$real = stream_get_contents($memory, -1, 0);
$check('simulated size equals real size', $length === strlen($real));

$memory = fopen('php://memory', 'w+b');
$sim = ZipPacker::create($memory, true);
ZipPacker::fill($sim, $files, $missing);
$sim->finish();
$sim->executeSimulation();
$check('executeSimulation writes the same bytes count', strlen((string) stream_get_contents($memory, -1, 0)) === $length);

$archive = new ZipArchive();
$file = $dir . '/test.zip';
file_put_contents($file, $real);
$check('zip opens', $archive->open($file, ZipArchive::CHECKCONS) === true);
$names = [];
for ($i = 0; $i < $archive->numFiles; $i++) {
    $names[] = $archive->getNameIndex($i);
}
$check('flat list with the missing list', $names === ['Сцена.jpg', 'Зал.jpg', 'empty.jpg', ZipPacker::MISSING_NAME]);
$check('content of a file', $archive->getFromName('Зал.jpg') === file_get_contents($files[1]['path']));
$check('content of the missing list', $archive->getFromName(ZipPacker::MISSING_NAME) === $missing);
$archive->close();

$memory = fopen('php://memory', 'w+b');
$zip = ZipPacker::create($memory, false);
ZipPacker::fill($zip, $files, '');
$zip->finish();
$check('no missing list when nothing is missing', substr_count((string) stream_get_contents($memory, -1, 0), ZipPacker::MISSING_NAME) === 0);

array_map('unlink', glob($dir . '/*') ?: []);
rmdir($dir);

exit($fail > 0 ? 1 : 0);
