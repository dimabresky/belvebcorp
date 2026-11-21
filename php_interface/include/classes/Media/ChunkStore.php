<?php

namespace Belveb\Media;

use Bitrix\Main\IO\Directory;

/**
 * Chunks and unpacked entries live under BELVEB_MEDIA_TMP_DIR, never under a zip entry path.
 */
final class ChunkStore
{
    public static function id(): string
    {
        $alphabet = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $bytes = random_bytes(16);
        $id = '';
        for ($i = 0; $i < 16; $i++) {
            $id .= $alphabet[ord($bytes[$i]) % 36];
        }

        return $id;
    }

    public static function validId(string $id): bool
    {
        return preg_match('/^[a-z0-9]{16}$/', $id) === 1;
    }

    public static function jobDir(int $albumId, string $jobId): string
    {
        self::assertIds($albumId, $jobId);

        return UploadLimits::tmpDir() . '/' . $albumId . '/' . $jobId;
    }

    public static function ensureJob(int $albumId, string $jobId): string
    {
        $dir = self::jobDir($albumId, $jobId);
        self::ensure($dir);
        self::ensure($dir . '/uploads');
        self::ensure($dir . '/extract');

        return $dir;
    }

    public static function partPath(int $albumId, string $jobId, string $uploadId): string
    {
        if (!self::validId($uploadId)) {
            throw new MediaException('invalid');
        }

        return self::jobDir($albumId, $jobId) . '/uploads/' . $uploadId . '.part';
    }

    /**
     * Writes the next slice. A mismatched offset writes nothing and returns the size already stored.
     */
    public static function writeChunk(int $albumId, string $jobId, string $uploadId, int $offset, string $source): int
    {
        if ($offset < 0 || !is_file($source)) {
            throw new MediaException('invalid');
        }

        $part = self::partPath($albumId, $jobId, $uploadId);
        self::ensure(dirname($part));
        $input = fopen($source, 'rb');
        $output = fopen($part, 'c+b');
        if ($input === false || $output === false) {
            throw new MediaException('storage');
        }

        try {
            if (!flock($output, LOCK_EX)) {
                throw new MediaException('busy');
            }
            clearstatcache(true, $part);
            $size = (int) filesize($part);
            if ($offset !== $size) {
                return $size;
            }
            if (fseek($output, $offset) !== 0) {
                throw new MediaException('storage');
            }
            stream_copy_to_stream($input, $output);
            fflush($output);
            clearstatcache(true, $part);

            return (int) filesize($part);
        } finally {
            flock($output, LOCK_UN);
            fclose($output);
            fclose($input);
        }
    }

    public static function purgeJob(int $albumId, string $jobId): void
    {
        if (!self::validId($jobId)) {
            return;
        }
        self::deleteTree(self::jobDir($albumId, $jobId));
    }

    public static function purgeAlbum(int $albumId): void
    {
        if ($albumId <= 0) {
            return;
        }
        self::deleteTree(UploadLimits::tmpDir() . '/' . $albumId);
    }

    public static function freeBytes(): int|false
    {
        $dir = UploadLimits::tmpDir();
        self::ensure($dir);
        $free = @disk_free_space($dir);

        return $free === false ? false : (int) $free;
    }

    private static function assertIds(int $albumId, string $jobId): void
    {
        if ($albumId <= 0 || !self::validId($jobId)) {
            throw new MediaException('invalid');
        }
    }

    private static function ensure(string $dir): void
    {
        if (is_dir($dir)) {
            return;
        }
        if (!mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new MediaException('storage');
        }

        $doc = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $real = realpath($dir);
        if ($doc !== false && $real !== false && str_starts_with($real, rtrim($doc, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            $index = $real . '/index.php';
            if (!is_file($index)) {
                file_put_contents($index, "<?php\ndie();\n");
            }
        }
    }

    private static function deleteTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $root = realpath(UploadLimits::tmpDir());
        $real = realpath($dir);
        if ($root === false || $real === false) {
            return;
        }
        $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($real !== $root && !str_starts_with($real, $prefix)) {
            return;
        }
        Directory::deleteDirectory($real);
    }
}
