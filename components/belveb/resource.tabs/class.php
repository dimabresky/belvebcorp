<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class BelvebResourceTabs extends CBitrixComponent
{
    private const LIMIT = 30;

    public function executeComponent(): array
    {
        $this->arResult = [
            'TABS' => $this->tabs(),
        ];
        $this->includeComponentTemplate();

        return $this->arResult;
    }

    /**
     * Tab body is a physical file tab_<digits>.php inside the page directory.
     * A path from the request and a path outside that directory is ignored.
     *
     * @return list<array{NAME: string, PATH: string}>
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
            $relative = $this->sitePath($directory, $real);
            if ($relative === null) {
                continue;
            }
            $files[(int) $match[1]] = $relative;
        }

        ksort($files, SORT_NUMERIC);
        $titles = $this->titles();
        if ($titles !== []) {
            $files = $this->filesForTitles($directory, $titles, $files);
        }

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
                'PATH' => $file,
            ];
            $index++;
        }

        return $tabs;
    }

    /**
     * One saved title is one tab. A missing tab_<n>.php is created empty so the new name shows up.
     *
     * @param list<string> $titles
     * @param array<int, string> $files
     * @return array<int, string>
     */
    private function filesForTitles(string $directory, array $titles, array $files): array
    {
        $matched = [];
        foreach ($titles as $index => $title) {
            if (count($matched) >= self::LIMIT) {
                break;
            }
            $number = $index + 1;
            if (isset($files[$number])) {
                $matched[$number] = $files[$number];
                continue;
            }
            $created = $this->createPanel($directory, $number);
            if ($created !== null) {
                $matched[$number] = $created;
            }
        }

        return $matched;
    }

    private function createPanel(string $directory, int $number): ?string
    {
        if ($number < 1 || $number > self::LIMIT) {
            return null;
        }

        $prefix = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $path = $prefix . 'tab_' . $number . '.php';
        if (is_file($path)) {
            $real = realpath($path);
        } else {
            $stub = "<?php\n\nif (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {\n    die();\n}\n?>\n<div class=\"flex flex-col gap-10\"></div>\n";
            if (file_put_contents($path, $stub, LOCK_EX) === false) {
                return null;
            }
            $real = realpath($path);
        }
        if ($real === false || !is_file($real) || !str_starts_with($real, $prefix)) {
            return null;
        }

        return $this->sitePath($directory, $real);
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

    private function sitePath(string $directory, string $real): ?string
    {
        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($root === false) {
            return null;
        }

        $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $directoryPrefix = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($real, $rootPrefix) || !str_starts_with($real, $directoryPrefix)) {
            return null;
        }

        $relative = '/' . str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($rootPrefix)));
        if (preg_match('#^/resources/[a-z0-9-]+/tabs/tab_[1-9][0-9]{0,2}\.php$#', $relative) !== 1) {
            return null;
        }

        return $relative;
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

    /**
     * Absolute path of a tab body, or null when the site path is not a tab file under the document root.
     */
    public static function panelFile(string $sitePath): ?string
    {
        if (preg_match('#^/resources/[a-z0-9-]+/tabs/tab_[1-9][0-9]{0,2}\.php$#', $sitePath) !== 1) {
            return null;
        }

        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($root === false) {
            return null;
        }

        $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $candidate = $rootPrefix . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $sitePath), DIRECTORY_SEPARATOR);
        $real = realpath($candidate);
        if ($real === false || !is_file($real) || !str_starts_with($real, $rootPrefix)) {
            return null;
        }

        $relative = '/' . str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($rootPrefix)));
        if ($relative !== $sitePath) {
            return null;
        }

        return $real;
    }
}
