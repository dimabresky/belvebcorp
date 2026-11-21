<?php

namespace Belveb\Media;

/**
 * The media library iblock. The only reader of BELVEB_MEDIA_IBLOCK_ID.
 */
final class MediaIblock
{
    public static function id(): int
    {
        if (!defined('BELVEB_MEDIA_IBLOCK_ID')) {
            return 0;
        }

        return (int) BELVEB_MEDIA_IBLOCK_ID;
    }

    public static function isMedia(int $iblockId): bool
    {
        $id = self::id();

        return $id > 0 && $iblockId === $id;
    }
}
