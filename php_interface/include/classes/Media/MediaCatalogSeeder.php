<?php

namespace Belveb\Media;

use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;

/**
 * Test data for the media library pages: the folder and albums with the CODE prefix `e2e-`.
 * Photos are written the same way as the import: saveOriginal, derive, add. A second run adds nothing twice.
 */
final class MediaCatalogSeeder
{
    public const PREFIX = 'e2e-';
    private const SIZES = [[1200, 800], [2400, 1600], [4000, 2667], [1600, 1600], [1920, 1280], [3000, 2000]];

    /** @var array<string, int> section code => id */
    private array $folders = [];

    /**
     * @param callable(string): void $log
     * @return array{albums: int, photos: int}
     */
    public function seed(callable $log): array
    {
        $iblockId = $this->iblockId();
        $types = $this->typeIds($iblockId);
        $folderId = $this->folder($iblockId, 'e2e-folder', 'E2E БелВЭБволна', $log);
        $created = ['albums' => 0, 'photos' => 0];

        foreach ($this->plan($types, $folderId) as $item) {
            $albumId = $this->album($iblockId, $item, $log);
            $created['albums']++;
            $created['photos'] += $this->photos($albumId, $item['photos'], $item['broken'] ?? false, $log);
            AlbumCounters::recalc($albumId);
        }

        return $created;
    }

    /**
     * Deletes only the e2e-* folders and albums with their photos.
     *
     * @param callable(string): void $log
     */
    public function purge(callable $log): int
    {
        $iblockId = $this->iblockId();
        $removed = 0;
        $rows = \CIBlockElement::GetList(['ID' => 'ASC'], ['IBLOCK_ID' => $iblockId, '%CODE' => self::PREFIX], false, false, ['ID', 'CODE']);
        while ($row = $rows->Fetch()) {
            if (!str_starts_with((string) $row['CODE'], self::PREFIX)) {
                continue;
            }
            $albumId = (int) $row['ID'];
            $files = MediaFileTable::getList(['filter' => ['=UF_ALBUM_ID' => $albumId]]);
            while ($file = $files->fetch()) {
                MediaStorage::deleteItem($file);
            }
            MediaStorage::deleteAlbumDir($albumId);
            \CIBlockElement::Delete($albumId);
            $removed++;
            $log('deleted album ' . $row['CODE']);
        }
        $sections = \CIBlockSection::GetList(['ID' => 'ASC'], ['IBLOCK_ID' => $iblockId, '%CODE' => self::PREFIX], false, ['ID', 'CODE']);
        while ($row = $sections->Fetch()) {
            if (str_starts_with((string) $row['CODE'], self::PREFIX)) {
                \CIBlockSection::Delete((int) $row['ID']);
                $log('deleted folder ' . $row['CODE']);
            }
        }

        return $removed;
    }

    /**
     * @param list<int> $types event type enum ids
     * @return list<array<string, mixed>>
     */
    private function plan(array $types, int $folderId): array
    {
        $type = static fn (int $index): int => $types === [] ? 0 : $types[$index % count($types)];
        $year = (int) date('Y');
        $lastMonth = new \DateTimeImmutable('first day of last month');

        return [
            ['code' => 'e2e-folder-1', 'name' => 'E2E Корпоратив БелВЭБволна', 'section' => $folderId, 'date' => date('Y-m-d', strtotime('-10 days')), 'place' => 'г. Минск, ул. Солнечная, 31', 'type' => $type(0), 'photos' => 3, 'cover' => true],
            ['code' => 'e2e-folder-2', 'name' => 'E2E Тимбилдинг БелВЭБволна', 'section' => $folderId, 'date' => date('Y-m-d', strtotime('-20 days')), 'place' => 'г. Минск, пр-т Независимости, 186', 'type' => $type(1), 'photos' => 3, 'cover' => true],
            ['code' => 'e2e-big', 'name' => 'E2E Большой альбом', 'section' => 0, 'date' => date('Y-m-d', strtotime('-5 days')), 'place' => 'г. Минск, ул. Присяжная, 7', 'type' => $type(0), 'photos' => 150, 'broken' => true, 'cover' => true],
            ['code' => 'e2e-small', 'name' => 'E2E Малый альбом без обложки', 'section' => 0, 'date' => sprintf('%d-01-01', $year), 'place' => 'г. Минск, пр-т Победителей, 29', 'type' => $type(2), 'photos' => 5, 'cover' => false],
            ['code' => 'e2e-empty', 'name' => 'E2E Пустой альбом', 'section' => 0, 'date' => date('Y-m-d', strtotime('-3 days')), 'place' => 'г. Минск', 'type' => $type(1), 'photos' => 0, 'cover' => true],
            ['code' => 'e2e-old', 'name' => 'E2E Альбом прошлого месяца', 'section' => 0, 'date' => $lastMonth->modify('+14 days')->format('Y-m-d'), 'place' => 'г. Минск, ул. Берестянская, 4', 'type' => $type(0), 'photos' => 2, 'cover' => true],
        ];
    }

    private function iblockId(): int
    {
        $iblockId = MediaIblock::id();
        if ($iblockId <= 0 || !Loader::includeModule('iblock') || !Loader::includeModule('highloadblock')) {
            throw new \RuntimeException('BELVEB_MEDIA_IBLOCK_ID is empty or modules iblock/highloadblock are missing');
        }

        return $iblockId;
    }

    /**
     * @return list<int>
     */
    private function typeIds(int $iblockId): array
    {
        $ids = [];
        $rows = \CIBlockPropertyEnum::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => $iblockId, 'CODE' => 'EVENT_TYPE']);
        while ($row = $rows->Fetch()) {
            $ids[] = (int) $row['ID'];
        }

        return $ids;
    }

    /**
     * @param callable(string): void $log
     */
    private function folder(int $iblockId, string $code, string $name, callable $log): int
    {
        $found = \CIBlockSection::GetList([], ['IBLOCK_ID' => $iblockId, '=CODE' => $code], false, ['ID'])->Fetch();
        if (is_array($found)) {
            return $this->folders[$code] = (int) $found['ID'];
        }
        $id = (int) (new \CIBlockSection())->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => $name,
            'CODE' => $code,
            'ACTIVE' => 'Y',
            'SORT' => 100,
        ]);
        if ($id <= 0) {
            throw new \RuntimeException('Cannot add folder ' . $code);
        }
        $log('created folder ' . $code);

        return $this->folders[$code] = $id;
    }

    /**
     * @param array<string, mixed> $item
     * @param callable(string): void $log
     */
    private function album(int $iblockId, array $item, callable $log): int
    {
        $found = \CIBlockElement::GetList([], ['IBLOCK_ID' => $iblockId, '=CODE' => $item['code']], false, false, ['ID'])->Fetch();
        if (is_array($found)) {
            return (int) $found['ID'];
        }

        $fields = [
            'IBLOCK_ID' => $iblockId,
            'IBLOCK_SECTION_ID' => $item['section'] > 0 ? $item['section'] : false,
            'NAME' => $item['name'],
            'CODE' => $item['code'],
            'ACTIVE' => 'Y',
            'SORT' => 100,
            'PROPERTY_VALUES' => [
                'DATE' => ConvertTimeStamp((int) strtotime($item['date']), 'SHORT'),
                'LOCATION' => $item['place'],
                'EVENT_TYPE' => $item['type'] > 0 ? $item['type'] : false,
            ],
        ];
        if ($item['cover']) {
            $cover = $this->image(1600, 800, $item['name']);
            $fields['PREVIEW_PICTURE'] = \CFile::MakeFileArray($cover);
        }
        $id = (int) (new \CIBlockElement())->Add($fields);
        if (isset($cover)) {
            @unlink($cover);
        }
        if ($id <= 0) {
            throw new \RuntimeException('Cannot add album ' . $item['code']);
        }
        $log('created album ' . $item['code']);

        return $id;
    }

    /**
     * @param callable(string): void $log
     */
    private function photos(int $albumId, int $count, bool $broken, callable $log): int
    {
        $added = 0;
        if ($count > 0 && MediaFileRepository::counts($albumId)['photos'] < $count) {
            for ($number = 1; $number <= $count; $number++) {
                $added += $this->photo($albumId, $number, MediaFileTable::STATUS_READY) ? 1 : 0;
            }
        }
        if ($broken) {
            // Rows that must stay invisible on the site.
            $this->photo($albumId, $count + 1, MediaFileTable::STATUS_ERROR);
            $this->photo($albumId, $count + 2, MediaFileTable::STATUS_PROCESSING);
        }
        $log('album ' . $albumId . ': +' . $added . ' photos');

        return $added;
    }

    private function photo(int $albumId, int $number, string $status): bool
    {
        [$width, $height] = self::SIZES[$number % count(self::SIZES)];
        $name = sprintf('photo-%04d.jpg', $number);
        $path = $this->image($width, $height, (string) $number);
        $hash = (string) sha1_file($path);
        if (MediaFileRepository::existsHash($albumId, $hash)) {
            @unlink($path);

            return false;
        }

        $fileId = MediaStorage::saveOriginal($albumId, $path, $name, 'image/jpeg');
        $derived = $status === MediaFileTable::STATUS_READY ? ImageProcessor::derive($albumId, $fileId) : [];
        MediaFileRepository::add([
            'UF_ALBUM_ID' => $albumId,
            'UF_FILE_ID' => $fileId,
            'UF_STATUS' => $status,
            'UF_SORT' => 10 * $number,
            'UF_TITLE' => FileNameCodec::title($name),
            'UF_ORIGINAL_NAME' => $name,
            'UF_MIME' => 'image/jpeg',
            'UF_SIZE' => (int) filesize($path),
            'UF_WIDTH' => $derived['width'] ?? $width,
            'UF_HEIGHT' => $derived['height'] ?? $height,
            'UF_ORIG_WIDTH' => $width,
            'UF_ORIG_HEIGHT' => $height,
            'UF_PREVIEW_ID' => $derived['previewId'] ?? 0,
            'UF_LARGE_ID' => $derived['largeId'] ?? 0,
            'UF_HASH' => $hash,
            'UF_CREATED_AT' => new DateTime(),
            'UF_UPDATED_AT' => new DateTime(),
        ]);
        @unlink($path);

        return true;
    }

    /**
     * A flat picture with a big number, written to a temp file.
     */
    private function image(int $width, int $height, string $label): string
    {
        $image = imagecreatetruecolor($width, $height);
        $hue = crc32($label) % 200;
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 40 + $hue, 90 + (int) ($hue / 2), 200 - (int) ($hue / 2)));
        $white = (int) imagecolorallocate($image, 255, 255, 255);
        imagestring($image, 5, 20, 20, $label . ' ' . $width . 'x' . $height, $white);
        $base = (string) tempnam(sys_get_temp_dir(), 'media_seed_');
        $path = $base . '.jpg';
        rename($base, $path);
        imagejpeg($image, $path, 85);
        imagedestroy($image);

        return $path;
    }
}
