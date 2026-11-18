<?php

namespace Belveb;

/**
 * Public path of a resource icon. Only files stored under /upload/ are accepted.
 */
final class ResourceIcon
{
    public static function path(mixed $file): string
    {
        $src = '';
        if (is_array($file)) {
            $src = (string) ($file['SRC'] ?? '');
            if ($src === '' && (int) ($file['ID'] ?? 0) > 0) {
                $src = (string) \CFile::GetPath((int) $file['ID']);
            }
        } elseif (is_numeric($file) && (int) $file > 0) {
            $src = (string) \CFile::GetPath((int) $file);
        }

        return self::safe($src);
    }

    public static function safe(string $src): string
    {
        if (str_contains($src, '..') || str_contains($src, '\\')) {
            return '';
        }
        if (preg_match('#^/upload/(?:[A-Za-z0-9_-]+/)+[^/\\\\]+\.(?:svg|png|jpe?g|gif|webp)$#iu', $src) !== 1) {
            return '';
        }

        return $src;
    }
}
