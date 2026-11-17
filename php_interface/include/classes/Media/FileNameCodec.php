<?php

namespace Belveb\Media;

/**
 * Zip names from Windows "Compressed folder" arrive as CP866 when the UTF-8 flag is off.
 */
final class FileNameCodec
{
    public static function fromZip(string $raw, int $flags): string
    {
        $utf8Flag = 2048;
        if (($flags & $utf8Flag) !== 0 && mb_check_encoding($raw, 'UTF-8')) {
            return self::clean($raw);
        }
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $converted = mb_convert_encoding($raw, 'UTF-8', 'CP866');
            if (!is_string($converted) || !mb_check_encoding($converted, 'UTF-8') || !self::readable($converted)) {
                $converted = mb_convert_encoding($raw, 'UTF-8', 'CP1251');
            }
            if (!is_string($converted) || !mb_check_encoding($converted, 'UTF-8') || !self::readable($converted)) {
                return 'file';
            }

            return self::clean($converted);
        }

        return self::clean($raw);
    }

    public static function clean(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = trim($name);
        if ($name === '' || $name === '.' || $name === '..') {
            return 'file';
        }

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = pathinfo($name, PATHINFO_FILENAME);
        $limit = 200;
        if (strlen($name) <= $limit) {
            return $name;
        }
        $suffix = $extension === '' ? '' : '.' . $extension;
        $room = $limit - strlen($suffix);
        if ($room < 1) {
            return substr($suffix, -$limit);
        }

        return substr($base, 0, $room) . $suffix;
    }

    public static function title(string $name): string
    {
        $title = pathinfo(self::clean($name), PATHINFO_FILENAME);
        $title = trim($title);
        if ($title === '') {
            $title = 'file';
        }
        if (mb_strlen($title) > 255) {
            $title = mb_substr($title, 0, 255);
        }

        return $title;
    }

    private static function readable(string $value): bool
    {
        return preg_match('//u', $value) === 1 && !str_contains($value, "\u{FFFD}");
    }
}
