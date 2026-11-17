<?php

namespace Belveb\Media;

use Bitrix\Main\IO\Directory;

/**
 * Originals, previews and 1920 copies live in b_file under /upload/media/<albumId>/.
 */
final class MediaStorage
{
    public static function saveOriginal(int $albumId, string $path, string $name, string $mime): int
    {
        return self::save($albumId, $path, $name, $mime);
    }

    public static function saveDerived(int $albumId, string $path, string $name): int
    {
        $mime = function_exists('mime_content_type') ? (string) mime_content_type($path) : '';

        return self::save($albumId, $path, $name, $mime);
    }

    /**
     * @param array<string, mixed> $fileRow SUBDIR, FILE_NAME and, for cloud storage, HANDLER_ID
     */
    public static function src(array $fileRow): string
    {
        if ((string) ($fileRow['FILE_NAME'] ?? '') === '') {
            return '';
        }

        return (string) \CFile::GetFileSRC($fileRow);
    }

    /**
     * Deletes the three b_file rows, then the highload row. A file error is logged and does not keep the row.
     *
     * @param array<string, mixed> $row
     */
    public static function deleteItem(array $row): void
    {
        $rowId = (int) ($row['ID'] ?? 0);
        foreach (['UF_FILE_ID', 'UF_PREVIEW_ID', 'UF_LARGE_ID'] as $key) {
            $fileId = (int) ($row[$key] ?? 0);
            if ($fileId <= 0) {
                continue;
            }
            \CFile::Delete($fileId);
            $left = \CFile::GetByID($fileId)->Fetch();
            if (is_array($left)) {
                self::log($rowId, $fileId);
            }
        }

        if ($rowId <= 0) {
            return;
        }

        $result = MediaFileTable::delete($rowId);
        if (!$result->isSuccess()) {
            throw new MediaException('storage');
        }
    }

    /**
     * Removes /upload/media/<albumId> when it contains no files and no b_file rows.
     */
    public static function deleteAlbumDir(int $albumId): void
    {
        if ($albumId <= 0) {
            return;
        }

        $upload = \COption::GetOptionString('main', 'upload_dir', 'upload');
        $root = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . '/' . $upload . '/media';
        $realRoot = realpath($root);
        $realDir = realpath($root . '/' . $albumId);
        if ($realRoot === false || $realDir === false) {
            return;
        }
        $prefix = rtrim($realRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($realDir, $prefix)) {
            return;
        }
        if (self::hasStoredFile($albumId)) {
            return;
        }
        if (self::containsFile($realDir)) {
            return;
        }

        Directory::deleteDirectory($realDir);
    }

    private static function save(int $albumId, string $path, string $name, string $mime): int
    {
        if ($albumId <= 0 || $path === '' || !is_file($path)) {
            throw new MediaException('storage');
        }

        $file = \CFile::MakeFileArray($path, $mime !== '' ? $mime : false);
        if (!is_array($file) || (string) ($file['tmp_name'] ?? '') === '') {
            throw new MediaException('storage');
        }

        $file['MODULE_ID'] = 'belveb.media';
        $file['name'] = $name;
        if ($mime !== '') {
            $file['type'] = $mime;
        }

        $id = (int) \CFile::SaveFile($file, 'media/' . $albumId, false, false);
        if ($id <= 0) {
            throw new MediaException('storage');
        }

        return $id;
    }

    private static function hasStoredFile(int $albumId): bool
    {
        $row = \Bitrix\Main\FileTable::getList([
            'filter' => ['%SUBDIR' => 'media/' . $albumId . '/'],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    private static function containsFile(string $dir): bool
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                return true;
            }
        }

        return false;
    }

    private static function log(int $rowId, int $fileId): void
    {
        \CEventLog::Add([
            'SEVERITY' => 'WARNING',
            'AUDIT_TYPE_ID' => 'BELVEB_MEDIA_STORAGE',
            'MODULE_ID' => 'main',
            'ITEM_ID' => (string) $rowId,
            'DESCRIPTION' => 'File ' . $fileId . ' was not deleted',
        ]);
    }
}
