<?php

namespace Belveb\Media;

use Bitrix\Main\Application;

/**
 * Prints the uploader CSS and JS as plain tags. The admin form head is already built when the
 * property HTML is rendered, so Asset::addCss() would be lost there.
 */
final class UploaderAssets
{
    public const JS = '/local/templates/belvebcorp/js/media-uploader/uploader.js';
    public const CSS = '/local/templates/belvebcorp/js/media-uploader/uploader.css';

    private static bool $printed = false;

    /**
     * Tags once per request, an empty string afterwards.
     */
    public static function tags(): string
    {
        if (self::$printed) {
            return '';
        }
        self::$printed = true;

        return '<link rel="stylesheet" href="' . htmlspecialcharsbx(self::url(self::CSS)) . '">'
            . '<script src="' . htmlspecialcharsbx(self::url(self::JS)) . '"></script>';
    }

    private static function url(string $path): string
    {
        $file = Application::getDocumentRoot() . $path;

        return $path . '?v=' . (is_file($file) ? (string) filemtime($file) : '0');
    }
}
