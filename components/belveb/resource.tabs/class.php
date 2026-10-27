<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class BelvebResourceTabs extends CBitrixComponent
{
    private const LIMIT = 30;

    public function executeComponent(): void
    {
        $this->arResult = [
            'TABS' => $this->tabs(),
        ];
        $this->includeComponentTemplate();
    }

    /**
     * Tab body is a physical file tab_<digits>.php inside the page directory.
     * A path from the request and a path outside that directory is ignored.
     *
     * @return list<array{NAME: string, FILE: string}>
     */
    private function tabs(): array
    {
        $directory = $this->directory();
        if ($directory === null) {
            return [];
        }

        $names = scandir($directory);
        if (!is_array($names)) {
            return [];
        }

        $files = [];
        $prefix = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        foreach ($names as $name) {
            if (preg_match('/^tab_([1-9][0-9]{0,2})\.php$/', (string) $name, $match) !== 1) {
                continue;
            }
            $real = realpath($prefix . $name);
            if ($real === false || !is_file($real) || !str_starts_with($real, $prefix)) {
                continue;
            }
            $files[(int) $match[1]] = $real;
        }

        ksort($files, SORT_NUMERIC);
        $titles = $this->titles();
        $tabs = [];
        $index = 0;
        foreach ($files as $number => $file) {
            if (count($tabs) >= self::LIMIT) {
                break;
            }
            $title = $titles[$index] ?? '';
            if ($title === '') {
                $title = (string) $number;
            }
            $tabs[] = [
                'NAME' => $title,
                'FILE' => $file,
            ];
            $index++;
        }

        return $tabs;
    }

    private function directory(): ?string
    {
        $raw = (string) ($this->arParams['TABS_DIR'] ?? '');
        if ($raw === '' || str_contains($raw, "\0")) {
            return null;
        }

        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $directory = realpath($raw);
        if ($root === false || $directory === false || !is_dir($directory)) {
            return null;
        }

        $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $directoryPrefix = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($directoryPrefix, $rootPrefix)) {
            return null;
        }

        return $directory;
    }

    /**
     * @return list<string>
     */
    private function titles(): array
    {
        $raw = $this->arParams['TAB_NAME'] ?? [];
        if (is_string($raw)) {
            $raw = preg_split('/\r\n|\r|\n/', $raw);
        }
        if (!is_array($raw)) {
            return [];
        }

        $titles = [];
        foreach ($raw as $title) {
            if (!is_string($title) && !is_int($title)) {
                continue;
            }
            $titles[] = mb_substr(trim((string) $title), 0, 80);
            if (count($titles) >= self::LIMIT) {
                break;
            }
        }

        return $titles;
    }
}
