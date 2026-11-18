<?php

namespace Belveb\Media;

use Bitrix\Main\Type\DateTime;

/**
 * Rename, delete, reorder and retry for one album. Does not touch the element cover.
 */
final class GalleryEditService
{
    /**
     * @return array{item: array<string, mixed>}
     */
    public static function rename(int $albumId, int $id, string $title): array
    {
        self::requireRow($albumId, $id);
        MediaFileRepository::update($id, [
            'UF_TITLE' => self::title($title),
            'UF_UPDATED_AT' => new DateTime(),
        ]);
        AlbumCounters::touch($albumId);

        return ['item' => self::card($albumId, $id)];
    }

    /**
     * @param list<int|string> $ids
     * @return array{deleted: list<int>, counts: array{photos: int, bytes: int}}
     */
    public static function delete(int $albumId, array $ids): array
    {
        $ids = self::cleanIds($ids);
        if (count($ids) > UploadLimits::DELETE_BATCH) {
            throw new MediaException('limit');
        }
        set_time_limit(120);
        $deleted = [];
        foreach (MediaFileRepository::getMany($albumId, $ids) as $row) {
            MediaStorage::deleteItem($row);
            $deleted[] = (int) $row['ID'];
        }

        return [
            'deleted' => $deleted,
            'counts' => AlbumCounters::recalc($albumId) ?? MediaFileRepository::counts($albumId),
        ];
    }

    /**
     * @return array{deleted: int, left: int}
     */
    public static function deleteAll(int $albumId): array
    {
        set_time_limit(120);
        $ids = MediaFileRepository::idsByAlbum($albumId, UploadLimits::DELETE_BATCH);
        $deleted = 0;
        foreach (MediaFileRepository::getMany($albumId, $ids) as $row) {
            MediaStorage::deleteItem($row);
            $deleted++;
        }

        AlbumCounters::recalc($albumId);

        return [
            'deleted' => $deleted,
            'left' => MediaFileRepository::total($albumId),
        ];
    }

    /**
     * @return array{item: array<string, mixed>, renumbered: bool}
     */
    public static function move(int $albumId, int $id, ?int $beforeId, ?int $afterId, ?int $position, string $place): array
    {
        $result = self::moveRow($albumId, $id, $beforeId, $afterId, $position, $place);
        AlbumCounters::touch($albumId);

        return $result;
    }

    /**
     * @return array{item: array<string, mixed>, renumbered: bool}
     */
    private static function moveRow(int $albumId, int $id, ?int $beforeId, ?int $afterId, ?int $position, string $place): array
    {
        self::requireRow($albumId, $id);
        if ($position !== null) {
            return self::moveToPosition($albumId, $id, $position);
        }
        if ($place === 'start' || $place === 'end') {
            $ids = array_values(array_filter(
                MediaFileRepository::idsOrdered($albumId, 'UF_SORT', 'ASC'),
                static fn (int $item): bool => $item !== $id
            ));
            if ($ids === []) {
                return ['item' => self::card($albumId, $id), 'renumbered' => false];
            }
            if ($place === 'start') {
                return self::place($albumId, $id, null, $ids[0]);
            }

            return self::place($albumId, $id, $ids[count($ids) - 1], null);
        }
        if ($beforeId === null && $afterId === null) {
            return ['item' => self::card($albumId, $id), 'renumbered' => false];
        }
        if ($afterId === null && $beforeId !== null) {
            $afterId = self::nextId($albumId, $beforeId, $id);
        }

        return self::place($albumId, $id, $beforeId, $afterId);
    }

    /**
     * @return array{total: int}
     */
    public static function sortAll(int $albumId, string $by, string $direction): array
    {
        $field = $by === 'created' ? 'UF_CREATED_AT' : 'UF_TITLE';
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $ids = MediaFileRepository::idsOrdered($albumId, $field, $direction);
        self::writeSorts($ids);
        AlbumCounters::touch($albumId);

        return ['total' => count($ids)];
    }

    /**
     * @param list<int|string> $ids
     * @return array{renamed: int}
     */
    public static function renameByTemplate(int $albumId, string $template, array $ids, bool $all, int $start): array
    {
        if ($start < 0 || $start > 1000000) {
            throw new MediaException('invalid');
        }
        self::assertTemplate($template);
        $ordered = $all
            ? MediaFileRepository::idsOrdered($albumId, 'UF_SORT', 'ASC')
            : array_map(static fn (array $row): int => (int) $row['ID'], MediaFileRepository::getMany($albumId, $ids));
        if (count($ordered) > UploadLimits::MAX_ALBUM_FILES) {
            throw new MediaException('limit');
        }
        $titles = [];
        foreach ($ordered as $index => $rowId) {
            $titles[$rowId] = self::title(self::applyTemplate($template, $start + $index));
        }
        foreach (array_chunk($ordered, UploadLimits::DELETE_BATCH, true) as $chunk) {
            foreach ($chunk as $rowId) {
                MediaFileRepository::update($rowId, [
                    'UF_TITLE' => $titles[$rowId],
                    'UF_UPDATED_AT' => new DateTime(),
                ]);
            }
        }
        AlbumCounters::touch($albumId);

        return ['renamed' => count($ordered)];
    }

    /**
     * @param list<int|string> $ids
     * @return array{items: list<array<string, mixed>>}
     */
    public static function retry(int $albumId, array $ids): array
    {
        $items = [];
        foreach (MediaFileRepository::getMany($albumId, self::cleanIds($ids)) as $row) {
            if ((string) ($row['UF_STATUS'] ?? '') !== MediaFileTable::STATUS_ERROR) {
                continue;
            }
            $fileId = (int) ($row['UF_FILE_ID'] ?? 0);
            $file = $fileId > 0 ? \CFile::GetByID($fileId)->Fetch() : false;
            if (!is_array($file)) {
                MediaFileRepository::update((int) $row['ID'], [
                    'UF_ERROR' => 'not_found',
                    'UF_UPDATED_AT' => new DateTime(),
                ]);
                $items[] = self::card($albumId, (int) $row['ID']);
                continue;
            }
            $oldPreview = (int) ($row['UF_PREVIEW_ID'] ?? 0);
            $oldLarge = (int) ($row['UF_LARGE_ID'] ?? 0);
            try {
                $derived = ImageProcessor::derive($albumId, $fileId);
                MediaFileRepository::update((int) $row['ID'], [
                    'UF_PREVIEW_ID' => $derived['previewId'],
                    'UF_LARGE_ID' => $derived['largeId'],
                    'UF_WIDTH' => $derived['width'],
                    'UF_HEIGHT' => $derived['height'],
                    'UF_ORIG_WIDTH' => $derived['origWidth'],
                    'UF_ORIG_HEIGHT' => $derived['origHeight'],
                    'UF_STATUS' => MediaFileTable::STATUS_READY,
                    'UF_ERROR' => '',
                    'UF_UPDATED_AT' => new DateTime(),
                ]);
                if ($oldPreview > 0) {
                    \CFile::Delete($oldPreview);
                }
                if ($oldLarge > 0) {
                    \CFile::Delete($oldLarge);
                }
            } catch (MediaException $exception) {
                MediaFileRepository::update((int) $row['ID'], [
                    'UF_STATUS' => MediaFileTable::STATUS_ERROR,
                    'UF_ERROR' => $exception->error,
                    'UF_UPDATED_AT' => new DateTime(),
                ]);
            }
            $items[] = self::card($albumId, (int) $row['ID']);
        }
        AlbumCounters::recalc($albumId);

        return ['items' => $items];
    }

    /**
     * @return array{item: array<string, mixed>, renumbered: bool}
     */
    private static function moveToPosition(int $albumId, int $id, int $position): array
    {
        if ($position < 1) {
            throw new MediaException('invalid');
        }
        $ids = array_values(array_filter(
            MediaFileRepository::idsOrdered($albumId, 'UF_SORT', 'ASC'),
            static fn (int $item): bool => $item !== $id
        ));
        $index = min($position - 1, count($ids));

        return self::place(
            $albumId,
            $id,
            $index > 0 ? $ids[$index - 1] : null,
            $ids[$index] ?? null
        );
    }

    /**
     * @return array{item: array<string, mixed>, renumbered: bool}
     */
    private static function place(int $albumId, int $id, ?int $beforeId, ?int $afterId): array
    {
        if ($beforeId === $id || $afterId === $id || ($beforeId !== null && $beforeId === $afterId)) {
            throw new MediaException('invalid');
        }
        $beforeSort = self::sortOf($albumId, $beforeId);
        $afterSort = self::sortOf($albumId, $afterId);
        if ($beforeId === null && $afterId === null) {
            throw new MediaException('invalid');
        }
        if ($beforeSort === null) {
            $beforeSort = 0;
        }
        if ($afterSort === null) {
            $afterSort = $beforeSort + 2000;
        }
        if (($afterSort - $beforeSort) < 2) {
            self::renumber($albumId, $id, $beforeId, $afterId);

            return ['item' => self::card($albumId, $id), 'renumbered' => true];
        }
        MediaFileRepository::update($id, [
            'UF_SORT' => intdiv($beforeSort + $afterSort, 2),
            'UF_UPDATED_AT' => new DateTime(),
        ]);

        return ['item' => self::card($albumId, $id), 'renumbered' => false];
    }

    private static function renumber(int $albumId, int $id, ?int $beforeId, ?int $afterId): void
    {
        $ids = array_values(array_filter(
            MediaFileRepository::idsOrdered($albumId, 'UF_SORT', 'ASC'),
            static fn (int $item): bool => $item !== $id
        ));
        $index = count($ids);
        if ($afterId !== null) {
            $at = array_search($afterId, $ids, true);
            $index = $at === false ? count($ids) : $at;
        } elseif ($beforeId !== null) {
            $at = array_search($beforeId, $ids, true);
            $index = $at === false ? count($ids) : $at + 1;
        }
        array_splice($ids, $index, 0, [$id]);
        self::writeSorts($ids);
    }

    /**
     * @param list<int> $ids
     */
    private static function writeSorts(array $ids): void
    {
        set_time_limit(120);
        $sort = 1000;
        foreach (array_chunk($ids, UploadLimits::DELETE_BATCH) as $chunk) {
            foreach ($chunk as $rowId) {
                MediaFileRepository::update($rowId, ['UF_SORT' => $sort]);
                $sort += 1000;
            }
        }
    }

    private static function nextId(int $albumId, int $beforeId, int $id): ?int
    {
        $ids = MediaFileRepository::idsOrdered($albumId, 'UF_SORT', 'ASC');
        $at = array_search($beforeId, $ids, true);
        if ($at === false) {
            return null;
        }
        for ($index = $at + 1, $count = count($ids); $index < $count; $index++) {
            if ($ids[$index] !== $id) {
                return $ids[$index];
            }
        }

        return null;
    }

    private static function sortOf(int $albumId, ?int $id): ?int
    {
        if ($id === null || $id <= 0) {
            return null;
        }
        $row = MediaFileRepository::get($albumId, $id);
        if ($row === null) {
            throw new MediaException('invalid');
        }

        return (int) $row['UF_SORT'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function requireRow(int $albumId, int $id): array
    {
        $row = MediaFileRepository::get($albumId, $id);
        if ($row === null) {
            throw new MediaException('not_found');
        }

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private static function card(int $albumId, int $id): array
    {
        $item = MediaFileRepository::item($albumId, $id);
        if ($item === null) {
            throw new MediaException('not_found');
        }

        return $item;
    }

    private static function title(string $raw): string
    {
        $title = trim($raw);
        $length = mb_strlen($title);
        if ($length < 1 || $length > 255 || preg_match('/[\x00-\x1F\x7F\/\\\\:*?"<>|]/u', $title) === 1) {
            throw new MediaException('invalid');
        }

        return $title;
    }

    private static function assertTemplate(string $template): void
    {
        if (preg_match('/\{n(?::(\d+))?\}/', $template) !== 1) {
            throw new MediaException('invalid');
        }
        if (preg_match('/\{n:(0|[7-9]|\d{2,})\}/', $template) === 1) {
            throw new MediaException('invalid');
        }
        $plain = (string) preg_replace('/\{n(?::\d+)?\}/', '', $template);
        if (preg_match('/[\x00-\x1F\x7F\/\\\\:*?"<>|]/u', $plain) === 1) {
            throw new MediaException('invalid');
        }
    }

    private static function applyTemplate(string $template, int $number): string
    {
        return (string) preg_replace_callback('/\{n(?::(\d+))?\}/', static function (array $match) use ($number): string {
            $value = (string) $number;
            $width = isset($match[1]) ? (int) $match[1] : 0;
            if ($width > 1) {
                $value = str_pad($value, $width, '0', STR_PAD_LEFT);
            }

            return $value;
        }, $template);
    }

    /**
     * @param list<int|string> $ids
     * @return list<int>
     */
    private static function cleanIds(array $ids): array
    {
        $clean = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }

        return array_values($clean);
    }
}
