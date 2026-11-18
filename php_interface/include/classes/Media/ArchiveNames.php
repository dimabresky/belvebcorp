<?php

namespace Belveb\Media;

/**
 * File names handed to the user. Same rule for a single download and for a file inside an archive.
 */
final class ArchiveNames
{
    private const MAX_BYTES = 150;
    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * Title plus the extension of the original name, e.g. "IMG_0001.jpg".
     *
     * @param array{id: int, title: string, originalName: string, mime: string} $item a MediaFileRepository::forDownload() row
     */
    public static function single(array $item): string
    {
        $extension = strtolower(pathinfo($item['originalName'], PATHINFO_EXTENSION));
        if ($extension === '') {
            $extension = self::EXTENSIONS[$item['mime']] ?? 'jpg';
        }
        $title = self::clean($item['title']);

        return ($title !== '' ? $title : 'photo-' . $item['id']) . '.' . $extension;
    }

    /**
     * Drops / \ : * ? " < > |, control characters, leading dots and spaces; at most 150 bytes of UTF-8.
     */
    public static function clean(string $name): string
    {
        $name = preg_replace('/[\/\\\\:*?"<>|\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = ltrim(trim($name), '. ');

        return rtrim(mb_strcut($name, 0, self::MAX_BYTES, 'UTF-8'), '. ');
    }
}
