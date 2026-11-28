<?php

namespace Belveb\UpImport;

final class Encoding
{
    /**
     * Detect encoding and convert to UTF-8. Tries UTF-8 with BOM, UTF-8, then cp1251.
     */
    public static function toUtf8(string $content): ?string
    {
        if ($content === '') {
            return '';
        }

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            return substr($content, 3);
        }

        if (mb_check_encoding($content, 'UTF-8')) {
            return $content;
        }

        $converted = @iconv('CP1251', 'UTF-8//IGNORE', $content);
        if ($converted !== false && $converted !== '') {
            return $converted;
        }

        return null;
    }

    /**
     * Parse CSV with semicolon delimiter, quoted text fields, and trailing semicolon.
     * First row is headers.
     *
     * @return list<array<string, string>>|null null on parse error
     */
    public static function parseCsv(string $content): ?array
    {
        $utf8 = self::toUtf8($content);
        if ($utf8 === null) {
            return null;
        }

        $lines = explode("\n", str_replace("\r\n", "\n", $utf8));
        if ($lines === []) {
            return [];
        }

        $headers = str_getcsv(rtrim($lines[0], ';'), ';');
        if ($headers === false || $headers === []) {
            return null;
        }

        $rows = [];
        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }

            $fields = str_getcsv(rtrim($line, ';'), ';');
            if ($fields === false) {
                return null;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $fields[$index] ?? '';
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
