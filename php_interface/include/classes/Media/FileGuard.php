<?php

namespace Belveb\Media;

/**
 * The only way the site turns a b_file id into a path to read: a local file under
 * /upload/media/<albumId>/. Anything else (cloud, other album, link out of the folder) is refused.
 */
final class FileGuard
{
    public static function localPath(int $albumId, int $fileId): ?string
    {
        if ($albumId <= 0 || $fileId <= 0) {
            return null;
        }

        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file) || !empty($file['HANDLER_ID'])) {
            return null;
        }

        $src = (string) ($file['SRC'] ?? '');
        $root = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $upload = \COption::GetOptionString('main', 'upload_dir', 'upload');
        $folder = realpath($root . '/' . $upload . '/media/' . $albumId);
        if ($src === '' || str_contains($src, '..') || $folder === false) {
            return null;
        }

        $full = realpath($root . $src);
        if ($full === false || !str_starts_with($full, $folder . DIRECTORY_SEPARATOR) || !is_file($full) || !is_readable($full)) {
            return null;
        }

        return $full;
    }
}
