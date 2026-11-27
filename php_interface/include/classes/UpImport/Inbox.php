<?php

namespace Belveb\UpImport;

final class Inbox
{
    /**
     * Find all CSV files in inbox directory.
     *
     * @return list<string>
     */
    public static function findFiles(string $inbox): array
    {
        if (!is_dir($inbox)) {
            return [];
        }

        $files = [];
        $items = scandir($inbox);
        if ($items === false) {
            return [];
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $inbox . '/' . $item;
            if (is_file($path) && str_ends_with(strtolower($item), '.csv')) {
                $files[] = $path;
            }
        }

        usort($files, static function ($a, $b) {
            $typeA = EmployeeParser::detectType($a);
            $typeB = EmployeeParser::detectType($b);

            $order = ['full' => 1, 'incr' => 2, 'absence' => 3, 'chief' => 4, 'unknown' => 5];

            return ($order[$typeA] ?? 99) <=> ($order[$typeB] ?? 99);
        });

        return $files;
    }

    /**
     * Mark file as processed by renaming to .bak.
     */
    public static function markProcessed(string $path, bool $dryRun): bool
    {
        if ($dryRun) {
            return true;
        }

        if (!is_file($path)) {
            return false;
        }

        $bak = $path . '.bak';

        return rename($path, $bak);
    }

    /**
     * Calculate file hash.
     */
    public static function hash(string $path): string
    {
        if (!is_file($path)) {
            return '';
        }

        return hash_file('sha256', $path) ?: '';
    }
}
