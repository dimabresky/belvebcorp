<?php

namespace Belveb\Media;

/**
 * Builds the 480 preview and the 1920 copy. JPEG orientation is applied by the core resizer.
 */
final class ImageProcessor
{
    /**
     * @return array{previewId: int, largeId: int, width: int, height: int, origWidth: int, origHeight: int}
     */
    public static function derive(int $albumId, int $fileId): array
    {
        $source = self::localPath($fileId);
        $info = @getimagesize($source);
        if (!is_array($info)) {
            throw new MediaException('decode');
        }
        $origWidth = (int) ($info[0] ?? 0);
        $origHeight = (int) ($info[1] ?? 0);
        if ($origWidth < 1 || $origHeight < 1) {
            throw new MediaException('decode');
        }
        if (($origWidth * $origHeight) > UploadLimits::MAX_PIXELS) {
            throw new MediaException('too_large_pixels');
        }

        $alpha = self::pngHasAlpha($source);
        $preview = self::resize($source, 480, 480, BX_RESIZE_IMAGE_EXACT, $alpha);
        $previewId = MediaStorage::saveDerived($albumId, $preview, $alpha ? 'preview.png' : 'preview.jpg');
        @unlink($preview);

        $largeId = 0;
        $width = $origWidth;
        $height = $origHeight;
        if (max($origWidth, $origHeight) > 1920) {
            $large = self::resize($source, 1920, 1920, BX_RESIZE_IMAGE_PROPORTIONAL, $alpha);
            $largeInfo = @getimagesize($large);
            $largeId = MediaStorage::saveDerived($albumId, $large, $alpha ? 'large.png' : 'large.jpg');
            @unlink($large);
            if (is_array($largeInfo)) {
                $width = (int) $largeInfo[0];
                $height = (int) $largeInfo[1];
            }
        }

        if (str_starts_with($source, sys_get_temp_dir())) {
            @unlink($source);
        }

        return [
            'previewId' => $previewId,
            'largeId' => $largeId,
            'width' => $width,
            'height' => $height,
            'origWidth' => $origWidth,
            'origHeight' => $origHeight,
        ];
    }

    /**
     * @return array{width: int, height: int, mime: string}
     */
    public static function inspect(string $path, string $extension): array
    {
        $info = @getimagesize($path);
        $imageMime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
        $mime = function_exists('mime_content_type') ? (string) mime_content_type($path) : '';
        $expected = self::mimes($extension);
        if ($imageMime === '' || !in_array($imageMime, $expected, true) || ($mime !== '' && !in_array($mime, $expected, true))) {
            throw new MediaException('type');
        }
        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);
        if ($width < 1 || $height < 1) {
            throw new MediaException('decode');
        }
        if (($width * $height) > UploadLimits::MAX_PIXELS) {
            throw new MediaException('too_large_pixels');
        }

        return ['width' => $width, 'height' => $height, 'mime' => $expected[0]];
    }

    private static function resize(string $source, int $width, int $height, int $mode, bool $png): string
    {
        $dest = tempnam(sys_get_temp_dir(), 'belveb');
        if ($dest === false) {
            throw new MediaException('decode');
        }
        $target = $dest . ($png ? '.png' : '.jpg');
        rename($dest, $target);
        $ok = \CFile::ResizeImageFile($source, $target, ['width' => $width, 'height' => $height], $mode, [], 85);
        if ($ok !== true || !is_file($target)) {
            @unlink($target);
            throw new MediaException('decode');
        }

        return $target;
    }

    private static function localPath(int $fileId): string
    {
        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file)) {
            throw new MediaException('decode');
        }
        $src = (string) ($file['SRC'] ?? '');
        if ($src === '') {
            throw new MediaException('decode');
        }
        if (!str_starts_with($src, 'http://') && !str_starts_with($src, 'https://')) {
            $path = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . $src;
            if (!is_file($path)) {
                throw new MediaException('decode');
            }

            return $path;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'belveb');
        if ($tmp === false) {
            throw new MediaException('decode');
        }
        $bytes = file_get_contents($src);
        if ($bytes === false || file_put_contents($tmp, $bytes) === false) {
            @unlink($tmp);
            throw new MediaException('decode');
        }

        return $tmp;
    }

    private static function pngHasAlpha(string $path): bool
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }
        $header = fread($handle, 26);
        fclose($handle);
        if (!is_string($header) || strlen($header) < 26 || substr($header, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return false;
        }
        $color = ord($header[25]);

        return $color === 4 || $color === 6;
    }

    /**
     * @return list<string>
     */
    private static function mimes(string $extension): array
    {
        return match ($extension) {
            'jpg', 'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
            default => [],
        };
    }
}
