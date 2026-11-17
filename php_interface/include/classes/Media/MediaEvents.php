<?php

namespace Belveb\Media;

use Bitrix\Iblock\ElementTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * Album delete stays in the request. More than UploadLimits::SYNC_DELETE_FILES rows must be cleared from the uploader first.
 */
final class MediaEvents
{
    public static function onBeforeIBlockElementDelete(int $id): bool
    {
        if (!self::isAlbum($id)) {
            return true;
        }
        if (self::hasActiveJob($id)) {
            self::stop(Loc::getMessage('BELVEB_MEDIA_DELETE_BUSY'));

            return false;
        }

        $total = MediaFileRepository::total($id);
        if ($total > UploadLimits::SYNC_DELETE_FILES) {
            self::stop(Loc::getMessage('BELVEB_MEDIA_DELETE_TOO_MANY', ['#COUNT#' => $total]));

            return false;
        }

        return true;
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterIBlockElementDelete(array $fields): void
    {
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        $id = (int) ($fields['ID'] ?? 0);
        if (!MediaIblock::isMedia($iblockId) || $id <= 0) {
            return;
        }

        while (true) {
            $ids = MediaFileRepository::idsByAlbum($id, UploadLimits::SYNC_DELETE_FILES);
            if ($ids === []) {
                break;
            }
            $progress = false;
            foreach (MediaFileRepository::getMany($id, $ids) as $row) {
                try {
                    MediaStorage::deleteItem($row);
                    $progress = true;
                } catch (MediaException $exception) {
                    \CEventLog::Add([
                        'SEVERITY' => 'WARNING',
                        'AUDIT_TYPE_ID' => 'BELVEB_MEDIA_STORAGE',
                        'MODULE_ID' => 'main',
                        'ITEM_ID' => (string) $id,
                        'DESCRIPTION' => 'Row ' . (int) ($row['ID'] ?? 0) . ' was not deleted: ' . $exception->error,
                    ]);
                }
            }
            if (!$progress) {
                break;
            }
        }

        self::purgeAlbumTmp($id);
        MediaStorage::deleteAlbumDir($id);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterIBlockElementUpdate(array $fields): void
    {
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        $id = (int) ($fields['ID'] ?? 0);
        if (!MediaIblock::isMedia($iblockId) || $id <= 0) {
            return;
        }

        MediaCounters::recalc($id);
    }

    private static function isAlbum(int $id): bool
    {
        if ($id <= 0 || MediaIblock::id() <= 0 || !Loader::includeModule('iblock')) {
            return false;
        }

        $row = ElementTable::getRow([
            'filter' => ['=ID' => $id],
            'select' => ['ID', 'IBLOCK_ID'],
        ]);

        return is_array($row) && MediaIblock::isMedia((int) $row['IBLOCK_ID']);
    }

    private static function hasActiveJob(int $albumId): bool
    {
        $dir = UploadLimits::tmpDir() . '/' . $albumId;
        if (!is_dir($dir)) {
            return false;
        }

        $jobs = glob($dir . '/*/job.json');
        if (!is_array($jobs)) {
            return false;
        }
        foreach ($jobs as $path) {
            $raw = file_get_contents($path);
            $job = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($job)) {
                continue;
            }
            $phase = (string) ($job['phase'] ?? '');
            if ($phase !== 'done' && $phase !== 'cancelled') {
                return true;
            }
        }

        return false;
    }

    private static function purgeAlbumTmp(int $albumId): void
    {
        $root = UploadLimits::tmpDir();
        $dir = $root . '/' . $albumId;
        if (!is_dir($dir)) {
            return;
        }

        $realRoot = realpath($root);
        $realDir = realpath($dir);
        if ($realRoot === false || $realDir === false) {
            return;
        }
        $prefix = rtrim($realRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($realDir, $prefix)) {
            return;
        }

        \Bitrix\Main\IO\Directory::deleteDirectory($realDir);
    }

    private static function stop(?string $message): void
    {
        global $APPLICATION;
        if (is_object($APPLICATION)) {
            $APPLICATION->ThrowException($message !== null && $message !== '' ? $message : 'BELVEB_MEDIA_DELETE_BUSY');
        }
    }
}
