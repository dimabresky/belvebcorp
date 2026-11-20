<?php

namespace Belveb\Awards;

/**
 * Stores an award photo and a scan. Category pictures stay on the iblock.
 */
final class Files
{
    public const MODULE_ID = 'belveb.awards';

    public const SUBDIR = 'belveb_awards';

    public const SCAN_SUBDIR = 'belveb_awards_scan';

    public const KIND_PHOTO = 'photo';

    public const KIND_SCAN = 'scan';

    public const PHOTO_BYTES = 5242880;

    public const SCAN_BYTES = 10485760;

    /** @var list<string> */
    private const PHOTO_EXT = ['jpg', 'jpeg', 'png', 'webp'];

    /** @var list<string> */
    private const SCAN_EXT = ['jpg', 'jpeg', 'png', 'pdf'];

    /**
     * @param array<string, mixed> $file
     */
    public static function save(array $file, string $kind): int
    {
        $prepared = self::prepare($file, $kind);
        $subdir = $kind === self::KIND_SCAN ? self::SCAN_SUBDIR : self::SUBDIR;
        $id = (int) \CFile::SaveFile($prepared, $subdir);
        if ($id < 1) {
            throw new AwardsException('file');
        }

        return $id;
    }

    /**
     * @param array<string, mixed> $file
     */
    public static function replace(?int $oldId, array $file, string $kind): int
    {
        $id = self::save($file, $kind);
        self::delete($oldId);

        return $id;
    }

    public static function copy(int $id): int
    {
        if ($id < 1) {
            throw new AwardsException('file');
        }
        $copy = (int) \CFile::CopyFile($id);
        if ($copy < 1) {
            throw new AwardsException('file');
        }

        return $copy;
    }

    public static function delete(?int $id): void
    {
        if ($id === null || $id < 1) {
            return;
        }
        \CFile::Delete($id);
    }

    public static function src(?int $id): string
    {
        if ($id === null || $id < 1) {
            return '';
        }
        $path = \CFile::GetPath($id);

        return is_string($path) ? $path : '';
    }

    /**
     * @param array<string, mixed> $file
     * @return array<string, mixed>
     */
    private static function prepare(array $file, string $kind): array
    {
        if ($kind !== self::KIND_PHOTO && $kind !== self::KIND_SCAN) {
            throw new AwardsException('file');
        }

        $name = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($name === '' || $tmp === '' || !is_file($tmp)) {
            throw new AwardsException('file');
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = $kind === self::KIND_PHOTO ? self::PHOTO_EXT : self::SCAN_EXT;
        $max = $kind === self::KIND_PHOTO ? self::PHOTO_BYTES : self::SCAN_BYTES;
        $size = (int) ($file['size'] ?? 0);
        if ($size < 1) {
            $size = (int) filesize($tmp);
        }
        if (!in_array($extension, $allowed, true) || $size < 1 || $size > $max) {
            throw new AwardsException('file');
        }

        $prepared = $file;
        $prepared['name'] = $name;
        $prepared['size'] = $size;
        $prepared['tmp_name'] = $tmp;
        $prepared['MODULE_ID'] = self::MODULE_ID;
        if ($kind === self::KIND_PHOTO) {
            $error = \CFile::CheckImageFile($prepared, $max, 0, 0, $allowed);
            if (is_string($error) && $error !== '') {
                throw new AwardsException('file');
            }
        }

        return $prepared;
    }
}
