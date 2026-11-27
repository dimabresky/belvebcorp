<?php

namespace Belveb\UpImport;

final class Name
{
    /**
     * Parse FIO into [LAST_NAME, NAME, SECOND_NAME].
     * Handles double surnames with hyphen.
     *
     * @return array{LAST_NAME: string, NAME: string, SECOND_NAME: string}
     */
    public static function parse(string $fio): array
    {
        $fio = trim($fio);
        $fio = preg_replace('/\s+/', ' ', $fio) ?? $fio;

        $parts = explode(' ', $fio);
        $lastName = '';
        $name = '';
        $secondName = '';

        if (count($parts) >= 1) {
            $lastName = $parts[0];
        }

        if (count($parts) >= 2) {
            if (isset($parts[1]) && str_contains($parts[0], '-')) {
                $lastName = $parts[0];
                $name = $parts[1];
            } else {
                $name = $parts[1];
            }
        }

        if (count($parts) >= 3) {
            $secondName = $parts[2];
        }

        return [
            'LAST_NAME' => $lastName,
            'NAME' => $name,
            'SECOND_NAME' => $secondName,
        ];
    }

    /**
     * Parse FIOFilling field. First tries to extract tab number from start, then falls back to full name search.
     *
     * @return array{tab: string, fio: string}
     */
    public static function parseFilling(string $value): array
    {
        $value = trim($value);
        if ($value === '') {
            return ['tab' => '', 'fio' => ''];
        }

        if (preg_match('/^(\d+)\s+(.+)$/', $value, $m)) {
            return ['tab' => $m[1], 'fio' => trim($m[2])];
        }

        return ['tab' => '', 'fio' => $value];
    }
}
