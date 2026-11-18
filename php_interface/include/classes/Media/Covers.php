<?php

namespace Belveb\Media;

/**
 * Covers come only from PREVIEW_PICTURE / PICTURE. Photos of the album never become a cover.
 */
final class Covers
{
    public const CARD_WIDTH = 600;
    public const CARD_HEIGHT = 300;
    public const HEADER_WIDTH = 440;
    public const HEADER_HEIGHT = 360;
    private const QUALITY = 85;

    /**
     * @return array{src: string, width: int, height: int}|null null means "show the placeholder"
     */
    public static function resize(int $fileId, int $width, int $height): ?array
    {
        if ($fileId <= 0) {
            return null;
        }

        $resized = \CFile::ResizeImageGet(
            $fileId,
            ['width' => $width, 'height' => $height],
            BX_RESIZE_IMAGE_EXACT,
            true,
            false,
            false,
            self::QUALITY
        );
        if (!is_array($resized) || (string) ($resized['src'] ?? '') === '') {
            return null;
        }

        return [
            'src' => (string) $resized['src'],
            'width' => (int) ($resized['width'] ?? $width),
            'height' => (int) ($resized['height'] ?? $height),
        ];
    }

    /**
     * @return array{src: string, width: int, height: int}|null
     */
    public static function card(int $fileId): ?array
    {
        return self::resize($fileId, self::CARD_WIDTH, self::CARD_HEIGHT);
    }

    /**
     * @return array{src: string, width: int, height: int}|null
     */
    public static function header(int $fileId): ?array
    {
        return self::resize($fileId, self::HEADER_WIDTH, self::HEADER_HEIGHT);
    }
}
