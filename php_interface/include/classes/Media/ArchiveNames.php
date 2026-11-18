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
        $title = self::clean($item['title']);

        return ($title !== '' ? $title : 'photo-' . $item['id']) . '.' . self::extension($item);
    }

    /**
     * The name of a photo inside an archive: the title, or "<CODE>-0001" by position when it is empty.
     * Names repeat without regard to case get " (2)", " (3)"; $used keeps the names taken so far.
     *
     * @param array{id: int, title: string, originalName: string, mime: string} $item
     * @param array<string, true> $used
     */
    public static function entry(array $item, string $albumCode, int $position, array &$used): string
    {
        $title = self::clean($item['title']);
        if ($title === '') {
            $title = sprintf('%s-%04d', self::clean($albumCode) ?: 'photo', $position);
        }
        $extension = self::extension($item);

        $name = $title . '.' . $extension;
        for ($copy = 2; isset($used[mb_strtolower($name)]); $copy++) {
            $name = $title . ' (' . $copy . ').' . $extension;
        }
        $used[mb_strtolower($name)] = true;

        return $name;
    }

    /**
     * "<CODE>_<date>.zip", or "<CODE>_<date>_выбрано-<N>.zip" for a selection ($selected > 0).
     */
    public static function archive(string $albumCode, string $date, int $selected = 0): string
    {
        $parts = array_filter([self::clean($albumCode) ?: 'album', $date], static fn (string $part): bool => $part !== '');
        $suffix = $selected > 0 ? '_выбрано-' . $selected : '';

        return implode('_', $parts) . $suffix . '.zip';
    }

    /**
     * @param array{originalName: string, mime: string} $item
     */
    private static function extension(array $item): string
    {
        $extension = strtolower(pathinfo($item['originalName'], PATHINFO_EXTENSION));

        return $extension !== '' ? $extension : (self::EXTENSIONS[$item['mime']] ?? 'jpg');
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
