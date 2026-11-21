<?php

namespace Belveb\Media;

use Bitrix\Main\ORM\Fields\ExpressionField;

/**
 * The only reader and writer of MediaFileTable. Public pages use page(), counts(), forDownload() and iterateForDownload().
 */
final class MediaFileRepository
{
    public static function tableName(): string
    {
        return MediaFileTable::getTableName();
    }

    /**
     * Scalar column names from the ORM map, for the self-test.
     *
     * @return list<string>
     */
    public static function columnNames(): array
    {
        $names = [];
        foreach (MediaFileTable::getMap() as $field) {
            if ($field instanceof \Bitrix\Main\ORM\Fields\ScalarField) {
                $names[] = $field->getName();
            }
        }
        sort($names);

        return $names;
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function listForAdmin(int $albumId, int $offset, int $limit, ?string $status = null): array
    {
        $filter = ['=UF_ALBUM_ID' => $albumId];
        if ($status !== null && $status !== '') {
            $filter['=UF_STATUS'] = $status;
        }

        return self::slice($filter, $offset, $limit, true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(int $albumId, int $id): ?array
    {
        if ($albumId <= 0 || $id <= 0) {
            return null;
        }

        $row = MediaFileTable::getRow([
            'filter' => ['=ID' => $id, '=UF_ALBUM_ID' => $albumId],
        ]);

        return is_array($row) ? $row : null;
    }

    /**
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    public static function getMany(int $albumId, array $ids): array
    {
        $ids = self::ints($ids);
        if ($albumId <= 0 || $ids === []) {
            return [];
        }

        return MediaFileTable::getList([
            'filter' => ['=UF_ALBUM_ID' => $albumId, '@ID' => $ids],
            'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
        ])->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function item(int $albumId, int $id): ?array
    {
        $slice = self::slice([
            '=UF_ALBUM_ID' => $albumId,
            '=ID' => $id,
        ], 0, 1, true);

        return $slice['items'][0] ?? null;
    }

    public static function existsHash(int $albumId, string $hash): bool
    {
        return self::findByHash($albumId, $hash) !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByHash(int $albumId, string $hash): ?array
    {
        if ($albumId <= 0 || $hash === '') {
            return null;
        }

        $row = MediaFileTable::getRow([
            'filter' => ['=UF_ALBUM_ID' => $albumId, '=UF_HASH' => $hash],
            'select' => ['ID', 'UF_TITLE'],
        ]);

        return is_array($row) ? $row : null;
    }

    public static function maxSort(int $albumId): int
    {
        $row = MediaFileTable::getRow([
            'filter' => ['=UF_ALBUM_ID' => $albumId],
            'select' => ['UF_SORT'],
            'order' => ['UF_SORT' => 'DESC'],
        ]);

        return is_array($row) ? (int) $row['UF_SORT'] : 0;
    }

    /**
     * Sorts of the previous and next rows in album order.
     *
     * @return array{prev: ?int, next: ?int}
     */
    public static function neighbours(int $albumId, int $id): array
    {
        $current = self::get($albumId, $id);
        if ($current === null) {
            return ['prev' => null, 'next' => null];
        }

        $sort = (int) $current['UF_SORT'];
        $prev = MediaFileTable::getList([
            'filter' => [
                '=UF_ALBUM_ID' => $albumId,
                [
                    'LOGIC' => 'OR',
                    '<UF_SORT' => $sort,
                    ['=UF_SORT' => $sort, '<ID' => $id],
                ],
            ],
            'select' => ['UF_SORT'],
            'order' => ['UF_SORT' => 'DESC', 'ID' => 'DESC'],
            'limit' => 1,
        ])->fetch();
        $next = MediaFileTable::getList([
            'filter' => [
                '=UF_ALBUM_ID' => $albumId,
                [
                    'LOGIC' => 'OR',
                    '>UF_SORT' => $sort,
                    ['=UF_SORT' => $sort, '>ID' => $id],
                ],
            ],
            'select' => ['UF_SORT'],
            'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
            'limit' => 1,
        ])->fetch();

        return [
            'prev' => is_array($prev) ? (int) $prev['UF_SORT'] : null,
            'next' => is_array($next) ? (int) $next['UF_SORT'] : null,
        ];
    }

    /**
     * Ready files only.
     *
     * @return array{photos: int, bytes: int}
     */
    public static function counts(int $albumId): array
    {
        $row = MediaFileTable::query()
            ->registerRuntimeField(new ExpressionField('PHOTOS', 'COUNT(*)'))
            ->registerRuntimeField(new ExpressionField('BYTES', 'SUM(%s)', 'UF_SIZE'))
            ->setSelect(['PHOTOS', 'BYTES'])
            ->where('UF_ALBUM_ID', $albumId)
            ->where('UF_STATUS', MediaFileTable::STATUS_READY)
            ->exec()
            ->fetch();

        return [
            'photos' => is_array($row) ? (int) $row['PHOTOS'] : 0,
            'bytes' => is_array($row) ? (int) $row['BYTES'] : 0,
        ];
    }

    public static function total(int $albumId): int
    {
        if ($albumId <= 0) {
            return 0;
        }

        return (int) MediaFileTable::getCount(['=UF_ALBUM_ID' => $albumId]);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function add(array $fields): int
    {
        $result = MediaFileTable::add($fields);
        if (!$result->isSuccess()) {
            throw new MediaException('storage');
        }

        return (int) $result->getId();
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function update(int $id, array $fields): void
    {
        $result = MediaFileTable::update($id, $fields);
        if (!$result->isSuccess()) {
            throw new MediaException('storage');
        }
    }

    /**
     * @return list<int>
     */
    public static function idsByAlbum(int $albumId, int $limit): array
    {
        if ($albumId <= 0 || $limit <= 0) {
            return [];
        }

        $rows = MediaFileTable::getList([
            'filter' => ['=UF_ALBUM_ID' => $albumId],
            'select' => ['ID'],
            'order' => ['ID' => 'ASC'],
            'limit' => $limit,
        ]);
        $ids = [];
        while ($row = $rows->fetch()) {
            $ids[] = (int) $row['ID'];
        }

        return $ids;
    }

    /**
     * Every row of the album in the requested order. The album cap is 5000.
     *
     * @return list<int>
     */
    public static function idsOrdered(int $albumId, string $field, string $direction): array
    {
        if ($albumId <= 0) {
            return [];
        }
        if (!in_array($field, ['UF_SORT', 'UF_TITLE', 'UF_CREATED_AT'], true)) {
            $field = 'UF_SORT';
        }
        $direction = $direction === 'DESC' ? 'DESC' : 'ASC';
        $rows = MediaFileTable::getList([
            'filter' => ['=UF_ALBUM_ID' => $albumId],
            'select' => ['ID'],
            'order' => [$field => $direction, 'ID' => 'ASC'],
        ]);
        $ids = [];
        while ($row = $rows->fetch()) {
            $ids[] = (int) $row['ID'];
        }

        return $ids;
    }

    /**
     * Ready files for the public album page.
     *
     * @return list<array{id: int, title: string, preview: ?string, large: array{src: string, width: int, height: int}, size: int}>
     */
    public static function page(int $albumId, int $offset, int $limit): array
    {
        return self::publicSlice($albumId, $offset, $limit)['items'];
    }

    /**
     * The same ready files as page() plus the number of all ready files, for the pager.
     *
     * @return array{items: list<array{id: int, title: string, preview: ?string, large: array{src: string, width: int, height: int}, size: int}>, total: int}
     */
    public static function publicSlice(int $albumId, int $offset, int $limit): array
    {
        return self::slice([
            '=UF_ALBUM_ID' => $albumId,
            '=UF_STATUS' => MediaFileTable::STATUS_READY,
        ], $offset, $limit, false);
    }

    /**
     * Ready rows of this album. Foreign ids are dropped.
     *
     * @param list<int> $ids
     * @return list<array{id: int, fileId: int, title: string, originalName: string, size: int, mime: string}>
     */
    public static function forDownload(int $albumId, array $ids): array
    {
        $ids = self::ints($ids);
        if ($albumId <= 0 || $ids === []) {
            return [];
        }

        $rows = MediaFileTable::getList([
            'filter' => [
                '=UF_ALBUM_ID' => $albumId,
                '=UF_STATUS' => MediaFileTable::STATUS_READY,
                '@ID' => $ids,
            ],
            'select' => ['ID', 'UF_FILE_ID', 'UF_TITLE', 'UF_ORIGINAL_NAME', 'UF_SIZE', 'UF_MIME'],
            'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
        ]);
        $items = [];
        while ($row = $rows->fetch()) {
            $items[] = self::downloadItem($row);
        }

        return $items;
    }

    /**
     * The whole ready album, 500 rows at a time, in gallery order.
     *
     * @return \Generator<int, array{id: int, fileId: int, title: string, originalName: string, size: int, mime: string}>
     */
    public static function iterateForDownload(int $albumId): \Generator
    {
        $offset = 0;
        while (true) {
            $rows = MediaFileTable::getList([
                'filter' => [
                    '=UF_ALBUM_ID' => $albumId,
                    '=UF_STATUS' => MediaFileTable::STATUS_READY,
                ],
                'select' => ['ID', 'UF_FILE_ID', 'UF_TITLE', 'UF_ORIGINAL_NAME', 'UF_SIZE', 'UF_MIME'],
                'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
                'offset' => $offset,
                'limit' => 500,
            ])->fetchAll();
            if ($rows === []) {
                return;
            }
            foreach ($rows as $row) {
                yield self::downloadItem($row);
            }
            if (count($rows) < 500) {
                return;
            }
            $offset += 500;
        }
    }

    /**
     * @param array<string, mixed> $filter
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    private static function slice(array $filter, int $offset, int $limit, bool $admin): array
    {
        if ($limit <= 0) {
            return ['items' => [], 'total' => 0];
        }

        $result = MediaFileTable::getList([
            'filter' => $filter,
            'select' => self::cardSelect(),
            'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
            'offset' => max(0, $offset),
            'limit' => $limit,
            'count_total' => true,
        ]);
        $items = [];
        while ($row = $result->fetch()) {
            $items[] = $admin ? self::adminItem($row) : self::publicItem($row);
        }

        return ['items' => $items, 'total' => (int) $result->getCount()];
    }

    /**
     * @return list<string|array<string, string>>
     */
    private static function cardSelect(): array
    {
        return [
            'ID',
            'UF_STATUS',
            'UF_ERROR',
            'UF_TITLE',
            'UF_ORIGINAL_NAME',
            'UF_SIZE',
            'UF_SORT',
            'UF_WIDTH',
            'UF_HEIGHT',
            'UF_LARGE_ID',
            'F_ID' => 'FILE.ID',
            'F_SUBDIR' => 'FILE.SUBDIR',
            'F_NAME' => 'FILE.FILE_NAME',
            'F_HANDLER' => 'FILE.HANDLER_ID',
            'P_ID' => 'PREVIEW.ID',
            'P_SUBDIR' => 'PREVIEW.SUBDIR',
            'P_NAME' => 'PREVIEW.FILE_NAME',
            'P_HANDLER' => 'PREVIEW.HANDLER_ID',
            'L_ID' => 'LARGE.ID',
            'L_SUBDIR' => 'LARGE.SUBDIR',
            'L_NAME' => 'LARGE.FILE_NAME',
            'L_HANDLER' => 'LARGE.HANDLER_ID',
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function adminItem(array $row): array
    {
        $error = trim((string) ($row['UF_ERROR'] ?? ''));

        return [
            'id' => (int) $row['ID'],
            'status' => (string) $row['UF_STATUS'],
            'error' => $error === '' ? null : $error,
            'title' => (string) $row['UF_TITLE'],
            'originalName' => (string) $row['UF_ORIGINAL_NAME'],
            'preview' => self::src($row, 'P_'),
            'large' => [
                'src' => self::largeSrc($row),
                'width' => (int) $row['UF_WIDTH'],
                'height' => (int) $row['UF_HEIGHT'],
            ],
            'size' => (int) $row['UF_SIZE'],
            'sort' => (int) $row['UF_SORT'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array{id: int, title: string, preview: ?string, large: array{src: string, width: int, height: int}, size: int}
     */
    private static function publicItem(array $row): array
    {
        $item = self::adminItem($row);

        return [
            'id' => $item['id'],
            'title' => $item['title'],
            'preview' => $item['preview'],
            'large' => $item['large'],
            'size' => $item['size'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array{id: int, fileId: int, title: string, originalName: string, size: int, mime: string}
     */
    private static function downloadItem(array $row): array
    {
        return [
            'id' => (int) $row['ID'],
            'fileId' => (int) $row['UF_FILE_ID'],
            'title' => (string) $row['UF_TITLE'],
            'originalName' => (string) $row['UF_ORIGINAL_NAME'],
            'size' => (int) $row['UF_SIZE'],
            'mime' => (string) $row['UF_MIME'],
        ];
    }

    /**
     * A photo without a 1920 copy uses the original. Width and height are already stored for that case.
     *
     * @param array<string, mixed> $row
     */
    private static function largeSrc(array $row): string
    {
        if ((int) ($row['UF_LARGE_ID'] ?? 0) > 0) {
            $src = self::src($row, 'L_');
            if ($src !== null) {
                return $src;
            }
        }

        return (string) self::src($row, 'F_');
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function src(array $row, string $prefix): ?string
    {
        $name = (string) ($row[$prefix . 'NAME'] ?? '');
        if ($name === '' || (int) ($row[$prefix . 'ID'] ?? 0) <= 0) {
            return null;
        }

        $src = MediaStorage::src([
            'ID' => (int) $row[$prefix . 'ID'],
            'SUBDIR' => (string) ($row[$prefix . 'SUBDIR'] ?? ''),
            'FILE_NAME' => $name,
            'HANDLER_ID' => (string) ($row[$prefix . 'HANDLER'] ?? ''),
        ]);

        return $src === '' ? null : $src;
    }

    /**
     * @param list<int|string> $ids
     * @return list<int>
     */
    private static function ints(array $ids): array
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
