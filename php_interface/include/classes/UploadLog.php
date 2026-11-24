<?php

namespace Belveb;

final class UploadLog
{
    public static function write(string $folder, string $line): void
    {
        if (preg_match('/^[a-z0-9_]{1,32}$/', $folder) !== 1) {
            return;
        }
        $root = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($root === '') {
            return;
        }
        $dir = $root . '/upload/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return;
        }
        $guard = $dir . '/.htaccess';
        if (!is_file($guard)) {
            file_put_contents($guard, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }
        $text = str_replace(["\r", "\n"], ' ', $line);
        file_put_contents($dir . '/' . date('Y-m-d') . '.log', date('c') . ' ' . $text . "\n", FILE_APPEND | LOCK_EX);
    }
}
