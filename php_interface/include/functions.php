<?php

if (!function_exists('belvebTemplateImage')) {
    /**
     * Public URL of a file in the site template images directory.
     */
    function belvebTemplateImage(string $file): string
    {
        return htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/' . $file);
    }
}

if (!function_exists('belvebEnv')) {
    /**
     * Raw value of a local/.env variable, or an empty string when it is absent.
     */
    function belvebEnv(string $name): string
    {
        static $map = null;
        if (!is_array($map)) {
            $map = [];
            $root = dirname(__DIR__, 2);
            $realRoot = realpath($root);
            $path = $root . DIRECTORY_SEPARATOR . '.env';
            $realFile = ($realRoot !== false && is_file($path)) ? realpath($path) : false;
            $prefix = ($realRoot !== false) ? $realRoot . DIRECTORY_SEPARATOR : '';
            if ($realFile !== false && $prefix !== '' && str_starts_with($realFile, $prefix)) {
                $size = filesize($realFile);
                $raw = ($size !== false && $size <= 65536) ? file_get_contents($realFile) : false;
                if ($size === false || $size > 65536) {
                    error_log('belveb env file is missing or larger than 64KB');
                }
                if (is_string($raw)) {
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
                        $key = trim(substr($line, 0, $eq));
                        if (preg_match('/^[A-Z0-9_]+$/', $key) !== 1) {
                            continue;
                        }
                        $value = trim(substr($line, $eq + 1));
                        if (strlen($value) >= 2) {
                            $quote = $value[0];
                            if (($quote === '"' || $quote === "'") && str_ends_with($value, $quote)) {
                                $value = substr($value, 1, -1);
                            }
                        }
                        $map[$key] = $value;
                    }
                }
            } elseif ($realRoot !== false && is_file($path)) {
                error_log('belveb env file is outside the local directory');
            }
        }

        if (preg_match('/^[A-Z0-9_]+$/', $name) !== 1) {
            return '';
        }

        return $map[$name] ?? '';
    }
}
