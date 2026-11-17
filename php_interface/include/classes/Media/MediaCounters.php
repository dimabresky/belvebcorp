<?php

namespace Belveb\Media;

/**
 * Copies ready-file totals onto the album element. The highload block stays the source of truth.
 */
final class MediaCounters
{
    private static bool $recalculating = false;

    /**
     * @return array{photos: int, bytes: int}
     */
    public static function recalc(int $albumId): array
    {
        if (self::$recalculating || $albumId <= 0 || MediaIblock::id() <= 0) {
            return ['photos' => 0, 'bytes' => 0];
        }

        self::$recalculating = true;
        try {
            $counts = MediaFileRepository::counts($albumId);
            \CIBlockElement::SetPropertyValuesEx($albumId, MediaIblock::id(), [
                'FILES_COUNT_PHOTO' => $counts['photos'],
                'FILES_SIZE' => $counts['bytes'],
            ]);
            \CIBlock::clearIblockTagCache(MediaIblock::id());

            return $counts;
        } finally {
            self::$recalculating = false;
        }
    }
}
