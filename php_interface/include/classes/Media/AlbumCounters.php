<?php

namespace Belveb\Media;

use Bitrix\Iblock\ElementTable;

/**
 * Copies ready-file totals onto the album element. The highload block stays the source of truth.
 *
 * Values go through CIBlockElement::SetPropertyValuesEx and only when they changed,
 * so an idle recalc does not move the album TIMESTAMP_X.
 */
final class AlbumCounters
{
    private const CHUNK = 100;

    private static bool $recalculating = false;

    /**
     * @return array{photos: int, bytes: int}|null null when the album is invalid or a recalc is already running
     */
    public static function recalc(int $albumId): ?array
    {
        if (self::$recalculating || $albumId <= 0 || MediaIblock::id() <= 0) {
            return null;
        }

        self::$recalculating = true;
        try {
            $counts = MediaFileRepository::counts($albumId);
            if (self::write($albumId, $counts)) {
                \CIBlock::clearIblockTagCache(MediaIblock::id());
            }

            return $counts;
        } finally {
            self::$recalculating = false;
        }
    }

    /**
     * Drops the site cache of the media iblock after an edit that leaves the counters as they were
     * (new title, new order), so the site does not keep the old ones.
     */
    public static function touch(int $albumId): void
    {
        if ($albumId > 0 && MediaIblock::id() > 0) {
            \CIBlock::clearIblockTagCache(MediaIblock::id());
        }
    }

    /**
     * Batch variant: one cache reset at the end.
     *
     * @param int[] $albumIds
     * @param callable(int, array{photos: int, bytes: int}, array{photos: int, bytes: int}): void|null $progress album, old, new
     * @return int number of albums whose counters differ
     */
    public static function recalcMany(array $albumIds, ?callable $progress = null, bool $dryRun = false): int
    {
        if (MediaIblock::id() <= 0) {
            return 0;
        }

        $changed = 0;
        foreach ($albumIds as $albumId) {
            $albumId = (int) $albumId;
            if ($albumId <= 0) {
                continue;
            }
            $old = self::current($albumId);
            $new = MediaFileRepository::counts($albumId);
            if ($progress !== null) {
                $progress($albumId, $old, $new);
            }
            if ($old === $new) {
                continue;
            }
            $changed++;
            if (!$dryRun) {
                self::write($albumId, $new);
            }
        }
        if ($changed > 0 && !$dryRun) {
            \CIBlock::clearIblockTagCache(MediaIblock::id());
        }

        return $changed;
    }

    /**
     * @param callable(int, array{photos: int, bytes: int}, array{photos: int, bytes: int}): void|null $progress
     * @return int number of albums whose counters differ
     */
    public static function recalcAll(?callable $progress = null, bool $dryRun = false): int
    {
        $iblockId = MediaIblock::id();
        if ($iblockId <= 0) {
            return 0;
        }

        $changed = 0;
        $lastId = 0;
        while (true) {
            $rows = ElementTable::getList([
                'select' => ['ID'],
                'filter' => ['=IBLOCK_ID' => $iblockId, '>ID' => $lastId],
                'order' => ['ID' => 'ASC'],
                'limit' => self::CHUNK,
            ])->fetchAll();
            if ($rows === []) {
                break;
            }
            $ids = array_map(static fn (array $row): int => (int) $row['ID'], $rows);
            $changed += self::recalcMany($ids, $progress, $dryRun);
            $lastId = max($ids);
        }

        return $changed;
    }

    /**
     * Counters currently stored in the album properties.
     *
     * @return array{photos: int, bytes: int}
     */
    public static function current(int $albumId): array
    {
        $values = ['FILES_COUNT_PHOTO' => 0, 'FILES_SIZE' => 0];
        $result = \CIBlockElement::GetProperty(MediaIblock::id(), $albumId, [], []);
        while ($property = $result->Fetch()) {
            $code = (string) ($property['CODE'] ?? '');
            if (isset($values[$code])) {
                $values[$code] = (int) $property['VALUE'];
            }
        }

        return ['photos' => $values['FILES_COUNT_PHOTO'], 'bytes' => $values['FILES_SIZE']];
    }

    /**
     * @param array{photos: int, bytes: int} $counts
     */
    private static function write(int $albumId, array $counts): bool
    {
        if (self::current($albumId) === $counts) {
            return false;
        }

        \CIBlockElement::SetPropertyValuesEx($albumId, MediaIblock::id(), [
            'FILES_COUNT_PHOTO' => $counts['photos'],
            'FILES_SIZE' => $counts['bytes'],
        ]);

        return true;
    }
}
