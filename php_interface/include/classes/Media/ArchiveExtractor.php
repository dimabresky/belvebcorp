<?php

namespace Belveb\Media;

/**
 * Reads a zip by index. Entry names are never used as filesystem paths.
 */
final class ArchiveExtractor
{
    /**
     * @return array{entries: list<array{index: int, name: string, size: int}>, skipped: list<array{name: string, reason: string}>, error: ?string}
     */
    public static function plan(string $path): array
    {
        $zip = new \ZipArchive();
        $opened = $zip->open($path, \ZipArchive::RDONLY | \ZipArchive::CHECKCONS);
        if ($opened !== true) {
            return ['entries' => [], 'skipped' => [], 'error' => 'corrupt'];
        }

        try {
            if ($zip->numFiles > UploadLimits::MAX_ENTRIES) {
                return ['entries' => [], 'skipped' => [], 'error' => 'limit'];
            }

            $unpacked = 0;
            $rows = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index, \ZipArchive::FL_ENC_RAW);
                if (!is_array($stat)) {
                    continue;
                }
                $unpacked += (int) ($stat['size'] ?? 0);
                $rows[] = ['index' => $index, 'stat' => $stat];
            }
            if ($unpacked > UploadLimits::MAX_UNPACKED_BYTES) {
                return ['entries' => [], 'skipped' => [], 'error' => 'bomb'];
            }

            $entries = [];
            $skipped = [];
            foreach ($rows as $row) {
                $decision = self::classify($zip, $row['index'], $row['stat']);
                if ($decision['keep']) {
                    $entries[] = [
                        'index' => $row['index'],
                        'name' => $decision['name'],
                        'size' => (int) ($row['stat']['size'] ?? 0),
                    ];
                    continue;
                }
                if ($decision['reason'] !== '') {
                    $skipped[] = ['name' => $decision['name'], 'reason' => $decision['reason']];
                }
            }

            usort($entries, static function (array $left, array $right): int {
                return strnatcasecmp($left['name'], $right['name']);
            });

            return ['entries' => $entries, 'skipped' => $skipped, 'error' => null];
        } finally {
            $zip->close();
        }
    }

    /**
     * Streams one entry into $dest and stops if the bytes exceed the declared size.
     */
    public static function extract(string $path, int $index, int $declared, string $dest): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            throw new MediaException('invalid');
        }

        try {
            $stat = $zip->statIndex($index, \ZipArchive::FL_ENC_RAW);
            if (!is_array($stat)) {
                throw new MediaException('invalid');
            }
            $stream = $zip->getStream((string) $stat['name']);
            if ($stream === false && method_exists($zip, 'getStreamIndex')) {
                $stream = $zip->getStreamIndex($index);
            }
            if ($stream === false) {
                throw new MediaException('invalid');
            }
            $output = fopen($dest, 'wb');
            if ($output === false) {
                fclose($stream);
                throw new MediaException('storage');
            }
            $written = 0;
            $limit = max($declared, 0);
            while (!feof($stream)) {
                $chunk = fread($stream, 1048576);
                if ($chunk === false) {
                    break;
                }
                $written += strlen($chunk);
                if ($written > $limit) {
                    fclose($stream);
                    fclose($output);
                    @unlink($dest);
                    throw new MediaException('bomb');
                }
                fwrite($output, $chunk);
            }
            fclose($stream);
            fclose($output);
        } finally {
            $zip->close();
        }
    }

    /**
     * @param array<string, mixed> $stat
     * @return array{keep: bool, name: string, reason: string}
     */
    private static function classify(\ZipArchive $zip, int $index, array $stat): array
    {
        $flags = (int) ($stat['flags'] ?? 0);
        $raw = (string) $zip->getNameIndex($index, \ZipArchive::FL_ENC_RAW);
        if ($raw === '') {
            $raw = (string) ($stat['name'] ?? '');
        }
        $name = FileNameCodec::fromZip($raw, $flags);
        $stored = str_replace('\\', '/', $raw);
        if (self::ignored($stored, $name)) {
            return ['keep' => false, 'name' => $name, 'reason' => ''];
        }
        if ((int) ($stat['encryption_method'] ?? 0) !== 0) {
            return ['keep' => false, 'name' => $name, 'reason' => 'encrypted'];
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (in_array($extension, ['zip', 'rar', '7z'], true)) {
            return ['keep' => false, 'name' => $name, 'reason' => 'nested_archive'];
        }
        if (!in_array($extension, UploadLimits::PHOTO_EXT, true)) {
            return ['keep' => false, 'name' => $name, 'reason' => 'type'];
        }

        $size = (int) ($stat['size'] ?? 0);
        $compressed = (int) ($stat['comp_size'] ?? 0);
        if ($size > UploadLimits::MAX_PHOTO_BYTES) {
            return ['keep' => false, 'name' => $name, 'reason' => 'size'];
        }
        if ($compressed > 0 && $size > 10485760 && ($size / $compressed) > UploadLimits::MAX_RATIO) {
            return ['keep' => false, 'name' => $name, 'reason' => 'bomb'];
        }

        return ['keep' => true, 'name' => $name, 'reason' => ''];
    }

    private static function ignored(string $stored, string $name): bool
    {
        if (str_ends_with($stored, '/')) {
            return true;
        }
        $base = basename($stored);
        if ($base === '' || str_starts_with($base, '.')) {
            return true;
        }
        if (str_starts_with($stored, '__MACOSX/') || str_contains($stored, '/__MACOSX/')) {
            return true;
        }
        if (str_starts_with($base, '._')) {
            return true;
        }

        return in_array($base, ['.DS_Store', 'Thumbs.db'], true) || in_array($name, ['.DS_Store', 'Thumbs.db'], true);
    }
}
