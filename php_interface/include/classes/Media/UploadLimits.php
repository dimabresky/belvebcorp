<?php

namespace Belveb\Media;

/**
 * Product limits for the gallery uploader. Stand paths stay in .env.
 */
final class UploadLimits
{
    public const CHUNK_BYTES = 8388608;

    public const PARALLEL_FILES = 3;

    public const MAX_UPLOAD_BYTES = 10737418240;

    public const MAX_PHOTO_BYTES = 104857600;

    public const MAX_ENTRIES = 5000;

    public const MAX_UNPACKED_BYTES = 12884901888;

    public const MAX_RATIO = 100;

    public const MAX_ALBUM_FILES = 5000;

    public const MAX_PIXELS = 60000000;

    public const STEP_FILES = 15;

    public const STEP_SECONDS = 15;

    public const SYNC_DELETE_FILES = 300;

    public const DELETE_BATCH = 500;

    public const JOB_TTL_HOURS = 24;

    /**
     * @var list<string>
     */
    public const PHOTO_EXT = ['jpg', 'jpeg', 'png', 'webp'];

    public static function chunkBytes(): int
    {
        $ini = min(self::iniBytes('upload_max_filesize'), self::iniBytes('post_max_size'));
        $room = $ini - 262144;
        if ($room < 1) {
            return self::CHUNK_BYTES;
        }

        return min(self::CHUNK_BYTES, $room);
    }

    public static function tmpDir(): string
    {
        $dir = defined('BELVEB_MEDIA_TMP_DIR') ? trim((string) BELVEB_MEDIA_TMP_DIR) : '';
        if ($dir !== '') {
            return $dir;
        }

        return rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . '/upload/tmp/belveb_media';
    }

    public static function iniBytes(string $key): int
    {
        $value = trim((string) ini_get($key));
        if ($value === '' || $value === '0' || $value === '-1') {
            return PHP_INT_MAX;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;
        $multiplier = 1;
        if ($unit === 'g') {
            $multiplier = 1073741824;
        } elseif ($unit === 'm') {
            $multiplier = 1048576;
        } elseif ($unit === 'k') {
            $multiplier = 1024;
        }

        return (int) ($number * $multiplier);
    }
}
