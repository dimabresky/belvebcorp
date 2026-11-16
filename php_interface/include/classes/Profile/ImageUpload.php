<?php

namespace Belveb\Profile;

/**
 * Shared check for a profile photo and a profile cover.
 * Pixel limits are optional: a photo has none, a cover asks for 800×150 and rejects above 8000.
 */
final class ImageUpload
{
    public const BYTES = 5242880;

    /**
     * @var array<string, list<string>>
     */
    private const TYPES = [
        'jpg' => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /**
     * @param array<string, mixed> $file
     * @return array{name: string, size: int, tmp_name: string, type: string, MODULE_ID: string}
     */
    public static function prepare(array $file, int $minWidth = 0, int $minHeight = 0, int $maxWidth = 0, int $maxHeight = 0): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $size = (int) ($file['size'] ?? 0);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $size > self::BYTES) {
            throw new ImageException('size');
        }
        if ($error !== UPLOAD_ERR_OK || $size < 1) {
            throw new ImageException('type');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new ImageException('type');
        }

        $name = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $types = self::TYPES[$extension] ?? null;
        if ($name === '' || $types === null || str_contains($name, '..')) {
            throw new ImageException('type');
        }

        $info = @getimagesize($tmp);
        $imageMime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
        $mime = function_exists('mime_content_type') ? (string) mime_content_type($tmp) : '';
        if ($imageMime === '' || !in_array($imageMime, $types, true) || ($mime !== '' && !in_array($mime, $types, true))) {
            throw new ImageException('type');
        }

        $width = is_array($info) ? (int) ($info[0] ?? 0) : 0;
        $height = is_array($info) ? (int) ($info[1] ?? 0) : 0;
        if (($minWidth > 0 && $width < $minWidth) || ($minHeight > 0 && $height < $minHeight)) {
            throw new ImageException('small');
        }
        if (($maxWidth > 0 && $width > $maxWidth) || ($maxHeight > 0 && $height > $maxHeight)) {
            throw new ImageException('huge');
        }

        return [
            'name' => $name,
            'size' => $size,
            'tmp_name' => $tmp,
            'type' => $types[0],
            'MODULE_ID' => 'main',
        ];
    }
}
