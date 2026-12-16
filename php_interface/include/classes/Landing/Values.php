<?php

namespace Belveb\Landing;

use Belveb\RichText;

final class Values
{
    public static function text(mixed $value, int $limit): string
    {
        if (!is_string($value) && !is_int($value)) {
            return '';
        }

        return mb_substr(trim((string) $value), 0, $limit);
    }

    public static function html(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        return RichText::clean($value);
    }

    public static function file(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = trim($value);
        if ($value === '' || str_contains($value, '..') || preg_match('#^/(?!/)[A-Za-z0-9_./-]+$#', $value) !== 1) {
            return '';
        }

        return $value;
    }

    public static function fileSize(string $publicPath): string
    {
        $publicPath = self::file($publicPath);
        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($publicPath === '' || $root === false) {
            return '';
        }
        $full = realpath($root . $publicPath);
        if ($full === false || !is_file($full) || !str_starts_with($full, $root . DIRECTORY_SEPARATOR)) {
            return '';
        }
        $bytes = filesize($full);
        if ($bytes === false) {
            return '';
        }
        if ($bytes < 1024) {
            return $bytes . ' Б';
        }
        $value = $bytes / 1024;
        $units = ['КБ', 'МБ', 'ГБ'];
        $unit = 'КБ';
        foreach ($units as $name) {
            $unit = $name;
            if ($value < 1024 || $name === 'ГБ') {
                break;
            }
            $value /= 1024;
        }
        $text = $value >= 10
            ? (string) (int) round($value)
            : rtrim(rtrim(number_format($value, 1, ',', ''), '0'), ',');

        return $text . ' ' . $unit;
    }

    public static function link(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = trim($value);
        if (preg_match('~^https?://~i', $value) === 1 || preg_match('~^(#|/(?!/))[A-Za-z0-9_./?&=%-]*$~', $value) === 1) {
            return $value;
        }

        return '';
    }

    public static function color(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = trim($value);

        return preg_match('/^#(?:[0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/', $value) === 1 ? $value : '';
    }

    public static function paint(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $value = trim((string) preg_replace('/\s+/', ' ', str_replace(',', ', ', $value)));
        $value = (string) preg_replace('/,\s+/', ', ', $value);
        $value = (string) preg_replace('/\(\s+/', '(', $value);
        $value = (string) preg_replace('/\s+\)/', ')', $value);
        if ($value === '' || strlen($value) > 180) {
            return '';
        }
        $color = self::color($value);
        if ($color !== '') {
            return $color;
        }
        $stop = '#[0-9A-Fa-f]{3}(?:[0-9A-Fa-f]{3})?(?: \d{1,3}(?:\.\d{1,2})?%)?';
        $angle = '-?\d{1,3}(?:\.\d{1,2})?deg|to (?:top|bottom|left|right)(?: (?:top|bottom|left|right))?';
        if (preg_match('/^linear-gradient\((' . $angle . '), (' . $stop . ')(?:, (' . $stop . ')){1,5}\)$/', $value) !== 1) {
            return '';
        }
        if (preg_match('/\((-?\d{1,3}(?:\.\d{1,2})?)deg/', $value, $deg) === 1) {
            $degrees = (float) $deg[1];
            if ($degrees < -360 || $degrees > 360) {
                return '';
            }
        }
        if (preg_match_all('/ (\d{1,3}(?:\.\d{1,2})?)%/', $value, $stops) > 0) {
            foreach ($stops[1] as $percent) {
                if ((float) $percent > 100) {
                    return '';
                }
            }
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $pairs
     */
    public static function vars(array $pairs): string
    {
        $parts = [];
        foreach ($pairs as $name => $value) {
            if (!is_string($name) || preg_match('/^--[a-z][a-z0-9-]{0,20}$/', $name) !== 1) {
                continue;
            }
            $paint = self::paint($value);
            if ($paint === '') {
                continue;
            }
            $parts[] = $name . ':' . $paint;
        }
        if ($parts === []) {
            return '';
        }

        return ' style="' . htmlspecialcharsbx(implode(';', $parts)) . '"';
    }

    public static function anchor(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        return preg_match('/^[a-z][a-z0-9-]{0,40}$/', $value) === 1 ? $value : '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rows(mixed $value, int $limit): array
    {
        if (!is_array($value)) {
            return [];
        }

        $rows = [];
        foreach ($value as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[] = $row;
            if (count($rows) >= $limit) {
                break;
            }
        }

        return $rows;
    }
}
