<?php

namespace Belveb\Media;

use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * Checks an archive request and turns it into a list of files to pack. Reads the limits, takes the
 * server locks that keep the number of archives in check. It does not write the archive: see ZipResponse.
 */
final class ZipArchiveService
{
    private const DEFAULT_MAX_FILES = 1000;
    private const DEFAULT_MAX_BYTES = 21474836480; // 20 GiB
    private const DEFAULT_CONFIRM_BYTES = 1073741824; // 1 GiB
    private const DEFAULT_PARALLEL = 3;
    private const LOCK_USER = 'belveb_media_zip_u';
    private const LOCK_SLOT = 'belveb_media_zip_slot_';

    /**
     * @return int photos in one archive: BELVEB_MEDIA_ZIP_MAX_FILES, 1000 when it is not set
     */
    public static function maxFiles(): int
    {
        return self::setting('BELVEB_MEDIA_ZIP_MAX_FILES', self::DEFAULT_MAX_FILES);
    }

    /**
     * @return int bytes in one archive: BELVEB_MEDIA_ZIP_MAX_BYTES, 20 GiB when it is not set
     */
    public static function maxBytes(): int
    {
        return self::setting('BELVEB_MEDIA_ZIP_MAX_BYTES', self::DEFAULT_MAX_BYTES);
    }

    /**
     * @return int a whole album above this size asks the user first: BELVEB_MEDIA_ZIP_CONFIRM_BYTES, 1 GiB by default
     */
    public static function confirmBytes(): int
    {
        return self::setting('BELVEB_MEDIA_ZIP_CONFIRM_BYTES', self::DEFAULT_CONFIRM_BYTES);
    }

    /**
     * @return int archives at once on the server: BELVEB_MEDIA_ZIP_PARALLEL, 3 by default
     */
    public static function parallel(): int
    {
        return self::setting('BELVEB_MEDIA_ZIP_PARALLEL', self::DEFAULT_PARALLEL);
    }

    /**
     * Counts what the request would pack. The files themselves are not touched.
     *
     * @param array<string, mixed> $album a Catalog album entry
     * @return array{albumId: int, code: string, name: string, all: bool, count: int, bytes: int, confirm: bool, items: list<array<string, mixed>>|null}
     * @throws ZipException empty, too_many, too_big
     */
    public static function plan(array $album, Selection $selection): array
    {
        $albumId = (int) $album['id'];
        if ($selection->all) {
            $counts = MediaFileRepository::counts($albumId);
            $items = null;
            $count = $counts['photos'];
            $bytes = $counts['bytes'];
        } else {
            $items = MediaFileRepository::forDownload($albumId, $selection->ids);
            $count = count($items);
            $bytes = (int) array_sum(array_column($items, 'size'));
        }

        if ($count === 0) {
            throw new ZipException('empty');
        }
        if ($count > self::maxFiles()) {
            throw new ZipException('too_many', self::maxFiles());
        }
        if ($bytes > self::maxBytes()) {
            throw new ZipException('too_big', self::maxBytes());
        }

        return [
            'albumId' => $albumId,
            'code' => (string) $album['code'],
            'name' => ArchiveNames::archive((string) $album['code'], (string) $album['date'], $selection->all ? 0 : $count),
            'all' => $selection->all,
            'count' => $count,
            'bytes' => $bytes,
            'confirm' => $selection->all && $bytes > self::confirmBytes(),
            'items' => $items,
        ];
    }

    /**
     * Finds the files on disk and gives each its name in the archive. A photo whose file is gone
     * is not packed: its title goes to the list that ends the archive. Sizes come from the disk,
     * they are what ZipStream must read.
     *
     * @param array{albumId: int, code: string, all: bool, items: list<array<string, mixed>>|null} $plan
     * @return array{files: list<array{name: string, path: string, size: int}>, missing: list<string>, bytes: int}
     * @throws ZipException empty, too_many, too_big
     */
    public static function resolve(array $plan): array
    {
        $source = $plan['items'] ?? MediaFileRepository::iterateForDownload($plan['albumId']);
        $files = [];
        $missing = [];
        $used = [];
        $bytes = 0;
        $position = 0;
        foreach ($source as $item) {
            $position++;
            $path = FileGuard::localPath($plan['albumId'], $item['fileId']);
            $size = $path !== null ? filesize($path) : false;
            if ($path === null || $size === false) {
                $missing[] = $item['title'] !== '' ? $item['title'] : $item['originalName'];
                continue;
            }
            $files[] = ['name' => ArchiveNames::entry($item, $plan['code'], $position, $used), 'path' => $path, 'size' => $size];
            $bytes += $size;
            if (count($files) > self::maxFiles()) {
                throw new ZipException('too_many', self::maxFiles());
            }
        }

        if ($files === []) {
            throw new ZipException('empty');
        }
        if ($bytes > self::maxBytes()) {
            throw new ZipException('too_big', self::maxBytes());
        }

        return ['files' => $files, 'missing' => $missing, 'bytes' => $bytes];
    }

    /**
     * The text of the list of photos that did not get into the archive.
     *
     * @param list<string> $missing
     */
    public static function missingText(array $missing): string
    {
        return (string) Loc::getMessage('BELVEB_MEDIA_ZIP_MISSING') . "\r\n" . implode("\r\n", $missing) . "\r\n";
    }

    /**
     * Takes the lock of the user and one free server slot.
     *
     * @return list<string> lock names for release()
     * @throws ZipException busy_user, busy_server
     */
    public static function acquire(int $userId): array
    {
        $connection = Application::getConnection();
        $user = self::LOCK_USER . $userId;
        if (!$connection->lock($user, 0)) {
            throw new ZipException('busy_user');
        }
        for ($slot = 1; $slot <= self::parallel(); $slot++) {
            if ($connection->lock(self::LOCK_SLOT . $slot, 0)) {
                return [$user, self::LOCK_SLOT . $slot];
            }
        }
        $connection->unlock($user);

        throw new ZipException('busy_server');
    }

    /**
     * @param list<string> $locks names from acquire(); an empty list does nothing
     */
    public static function release(array $locks): void
    {
        $connection = Application::getConnection();
        foreach ($locks as $name) {
            $connection->unlock($name);
        }
    }

    /**
     * Writes the download to the event log.
     *
     * @param array{albumId: int, count: int, bytes: int} $plan
     */
    public static function log(int $userId, array $plan, string $status): void
    {
        \CEventLog::Add([
            'SEVERITY' => 'INFO',
            'AUDIT_TYPE_ID' => 'BELVEB_MEDIA_ZIP',
            'MODULE_ID' => 'main',
            'ITEM_ID' => (string) $plan['albumId'],
            'DESCRIPTION' => sprintf('user=%d; album=%d; files=%d; bytes=%d; %s', $userId, $plan['albumId'], $plan['count'], $plan['bytes'], $status),
        ]);
    }

    private static function setting(string $constant, int $default): int
    {
        $value = defined($constant) ? (int) constant($constant) : 0;

        return $value > 0 ? $value : $default;
    }
}
