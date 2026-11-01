<?php

/**
 * The only place that reads the site-root .env file.
 * Services, components and modules use the constants defined below.
 */

if (!function_exists('belvebEnvMap')) {
    /**
     * @return array<string, string>
     */
    function belvebEnvMap(): array
    {
        static $map = null;
        if (is_array($map)) {
            return $map;
        }

        $map = [];
        $root = dirname(__DIR__, 3);
        $realRoot = realpath($root);
        $path = $root . DIRECTORY_SEPARATOR . '.env';
        if ($realRoot === false || !is_file($path)) {
            return $map;
        }
        $realFile = realpath($path);
        $prefix = $realRoot . DIRECTORY_SEPARATOR;
        if ($realFile === false || !str_starts_with($realFile, $prefix)) {
            error_log('belveb env file is outside the site root');

            return $map;
        }
        $size = filesize($realFile);
        if ($size === false || $size > 65536) {
            error_log('belveb env file is missing or larger than 64KB');

            return $map;
        }
        $raw = file_get_contents($realFile);
        if ($raw === false) {
            return $map;
        }

        foreach (preg_split("/\r\n|\n|\r/", $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }
            $eq = strpos($line, '=');
            if ($eq === false) {
                continue;
            }
            $name = trim(substr($line, 0, $eq));
            if (preg_match('/^[A-Z0-9_]+$/', $name) !== 1) {
                continue;
            }
            $value = trim(substr($line, $eq + 1));
            if (strlen($value) >= 2) {
                $quote = $value[0];
                if (($quote === '"' || $quote === "'") && str_ends_with($value, $quote)) {
                    $value = substr($value, 1, -1);
                }
            }
            $map[$name] = $value;
        }

        return $map;
    }
}

if (!function_exists('belvebEnvFail')) {
    function belvebEnvFail(string $name): never
    {
        $safeName = preg_match('/^[A-Z0-9_]+$/', $name) === 1 ? $name : 'ENV';
        error_log('Missing or invalid .env variable ' . $safeName);
        if (!headers_sent()) {
            http_response_code(500);
        }
        echo 'Не задана или неверна переменная ' . $safeName . ' в .env';
        exit(1);
    }
}

if (!function_exists('belvebEnv')) {
    function belvebEnv(string $name): string
    {
        $map = belvebEnvMap();
        $value = $map[$name] ?? '';
        if ($value === '') {
            belvebEnvFail($name);
        }

        return $value;
    }
}

if (!function_exists('belvebEnvOptional')) {
    function belvebEnvOptional(string $name, string $default): string
    {
        $map = belvebEnvMap();
        $value = $map[$name] ?? '';
        if ($value === '') {
            return $default;
        }

        return $value;
    }
}

if (!function_exists('belvebEnvInt')) {
    function belvebEnvInt(string $name): int
    {
        $value = belvebEnv($name);
        if (preg_match('/^[1-9][0-9]{0,9}$/', $value) !== 1) {
            belvebEnvFail($name);
        }

        return (int) $value;
    }
}

$belvebAssociationsIblock = belvebEnvOptional('BELVEB_ASSOCIATIONS_IBLOCK_ID', '');
if ($belvebAssociationsIblock === '') {
    define('BELVEB_ASSOCIATIONS_IBLOCK_ID', 0);
} elseif (preg_match('/^[1-9][0-9]{0,9}$/', $belvebAssociationsIblock) !== 1) {
    belvebEnvFail('BELVEB_ASSOCIATIONS_IBLOCK_ID');
} else {
    define('BELVEB_ASSOCIATIONS_IBLOCK_ID', (int) $belvebAssociationsIblock);
}
unset($belvebAssociationsIblock);
