<?php

namespace Belveb\Media;

/**
 * What the album page shows: the header from the catalog entry and a slice of ready photos.
 */
final class AlbumPage
{
    public const PAGE_SIZE = 20;
    private const DEFAULT_MAX_SELECT = 1000;

    /**
     * How many photos one selection may hold: BELVEB_MEDIA_ZIP_MAX_FILES, 1000 when it is not set.
     */
    public static function maxSelect(): int
    {
        $limit = defined('BELVEB_MEDIA_ZIP_MAX_FILES') ? (int) BELVEB_MEDIA_ZIP_MAX_FILES : 0;

        return $limit > 0 ? $limit : self::DEFAULT_MAX_SELECT;
    }

    /**
     * @param array<string, mixed> $album a Catalog album entry
     * @return array{id: int, name: string, date: string, location: string, cover: array{src: string, width: int, height: int}|null, photos: int, backUrl: string}
     */
    public static function header(array $album): array
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $album['date']);

        return [
            'id' => (int) $album['id'],
            'name' => (string) $album['name'],
            'date' => $date !== false ? $date->format('d.m.Y') : '',
            'location' => (string) $album['location'],
            'cover' => Covers::header((int) $album['cover']),
            'photos' => MediaFileRepository::counts((int) $album['id'])['photos'],
            'backUrl' => $album['folderCode'] !== '' ? Card::url(true, (string) $album['folderCode']) : Card::BASE_URL,
        ];
    }

    /**
     * One page of ready photos. A page past the end gives the last one.
     *
     * @return array{photos: list<array{id: int, title: string, preview: ?string, large: array{src: string, width: int, height: int}, size: int}>, page: int, pages: int, total: int}
     */
    public static function slice(int $albumId, int $page): array
    {
        $page = max(1, $page);
        $slice = MediaFileRepository::publicSlice($albumId, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE);
        $pages = max(1, (int) ceil($slice['total'] / self::PAGE_SIZE));
        if ($page > $pages) {
            $page = $pages;
            $slice = MediaFileRepository::publicSlice($albumId, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE);
        }

        return ['photos' => $slice['items'], 'page' => $page, 'pages' => $pages, 'total' => $slice['total']];
    }
}
