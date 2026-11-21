<?php

namespace Belveb\Media;

use Bitrix\Iblock\ElementTable;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;

/**
 * Chunked upload and the stepped import into the highload block.
 */
final class GalleryUploadService
{
    /**
     * @return array{album: array{id: int, name: string, counts: array{photos: int, bytes: int}}, job: ?array<string, mixed>, report: list<array{name: string, reason: string}>, limits: array<string, mixed>}
     */
    public static function state(int $albumId): array
    {
        UploadJob::purgeExpired($albumId);
        $job = UploadJob::active($albumId);

        return [
            'album' => self::album($albumId),
            'job' => $job === null ? null : UploadJob::present($job),
            'report' => $job === null ? [] : self::report($job),
            'limits' => self::limits(),
        ];
    }

    /**
     * @param list<array<string, mixed>> $files
     * @return array{job: array<string, mixed>}
     */
    public static function start(int $albumId, string $kind, array $files, bool $takeover): array
    {
        UploadJob::purgeExpired($albumId);
        if ($kind !== 'zip' && $kind !== 'files') {
            throw new MediaException('invalid');
        }
        if (count($files) < 1 || count($files) > UploadLimits::MAX_ENTRIES) {
            throw new MediaException('limit');
        }

        $current = UploadJob::active($albumId);
        if ($current !== null) {
            $age = time() - (int) ($current['updatedAt'] ?? 0);
            $owner = (int) ($current['ownerId'] ?? 0);
            $mine = $owner === self::userId();
            $phase = (string) ($current['phase'] ?? '');
            if ($mine && ($phase === 'extract' || $phase === 'process')) {
                throw new MediaException('busy');
            }
            if (!$mine && $age < 600) {
                throw new MediaException('busy', UploadJob::ownerName($owner));
            }
            if (!$mine && !$takeover) {
                throw new MediaException('takeover', UploadJob::ownerName($owner));
            }
            if ($mine || $takeover) {
                ChunkStore::purgeJob($albumId, (string) $current['id']);
            }
        }

        $uploads = [];
        $sum = 0;
        foreach ($files as $file) {
            if (!is_array($file)) {
                throw new MediaException('invalid');
            }
            $name = FileNameCodec::clean((string) ($file['name'] ?? ''));
            $size = (int) ($file['size'] ?? 0);
            if ($size < 1 || $name === '') {
                throw new MediaException('invalid');
            }
            $sum += $size;
            $uploads[] = [
                'id' => ChunkStore::id(),
                'name' => $name,
                'size' => $size,
                'type' => (string) ($file['type'] ?? ''),
                'received' => 0,
                'lastModified' => (int) ($file['lastModified'] ?? 0),
            ];
        }
        if ($sum > UploadLimits::MAX_UPLOAD_BYTES) {
            throw new MediaException('limit');
        }
        if ($kind === 'zip' && count($uploads) !== 1) {
            throw new MediaException('invalid');
        }
        self::assertRoom($kind, $sum);
        if (MediaFileRepository::total($albumId) >= UploadLimits::MAX_ALBUM_FILES) {
            throw new MediaException('limit');
        }

        $job = [
            'id' => ChunkStore::id(),
            'albumId' => $albumId,
            'ownerId' => self::userId(),
            'kind' => $kind,
            'phase' => 'upload',
            'uploads' => $uploads,
            'entries' => ['cursor' => 0, 'total' => 0, 'list' => [], 'planned' => false],
            'done' => 0,
            'skipped' => [],
            'addedIds' => [],
            'createdAt' => time(),
            'updatedAt' => time(),
        ];
        UploadJob::save($job);
        self::log('started', $albumId, $job);

        return ['job' => UploadJob::present($job)];
    }

    public static function chunk(int $albumId, string $jobId, string $uploadId, int $offset, string $source): int
    {
        $job = self::owned($albumId, $jobId);
        if ((string) ($job['phase'] ?? '') !== 'upload') {
            throw new MediaException('job');
        }
        $index = self::uploadIndex($job, $uploadId);
        $received = ChunkStore::writeChunk($albumId, $jobId, $uploadId, $offset, $source);
        $job['uploads'][$index]['received'] = $received;
        UploadJob::save($job);

        return $received;
    }

    /**
     * @return array{job: array<string, mixed>}
     */
    public static function status(int $albumId, string $jobId): array
    {
        return ['job' => UploadJob::present(self::owned($albumId, $jobId))];
    }

    /**
     * @return array{job: array<string, mixed>}
     */
    public static function finish(int $albumId, string $jobId): array
    {
        $job = self::owned($albumId, $jobId);
        foreach ($job['uploads'] as $upload) {
            if ((int) $upload['received'] !== (int) $upload['size']) {
                throw new MediaException('invalid');
            }
        }
        $job['phase'] = $job['kind'] === 'zip' ? 'extract' : 'process';
        if ($job['kind'] === 'files') {
            self::planFiles($albumId, $job);
        }
        UploadJob::save($job);

        return ['job' => UploadJob::present($job)];
    }

    /**
     * @return array{job: array<string, mixed>, added: list<array<string, mixed>>, skipped: list<array{name: string, reason: string}>}
     */
    public static function step(int $albumId, string $jobId): array
    {
        $job = self::owned($albumId, $jobId);
        $phase = (string) ($job['phase'] ?? '');
        if ($phase === 'done' || $phase === 'cancelled') {
            return ['job' => UploadJob::present($job), 'added' => [], 'skipped' => []];
        }

        set_time_limit(UploadLimits::STEP_SECONDS + 30);
        ignore_user_abort(true);
        if ($phase === 'extract') {
            self::planZip($albumId, $job);
            UploadJob::save($job);

            return [
                'job' => UploadJob::present($job),
                'added' => [],
                'skipped' => self::report($job),
            ];
        }

        $added = [];
        $skipped = [];
        $started = time();
        $count = 0;
        $finished = false;
        while ($count < UploadLimits::STEP_FILES && (time() - $started) < UploadLimits::STEP_SECONDS) {
            $entry = self::next($job);
            if ($entry === null) {
                $finished = true;
                break;
            }
            $result = self::consume($albumId, $job, $entry);
            $job['entries']['cursor'] = (int) $job['entries']['cursor'] + 1;
            $job['done'] = (int) $job['done'] + 1;
            if ($result['item'] !== null) {
                $added[] = $result['item'];
                $job['addedIds'][] = $result['item']['id'];
            } else {
                $row = ['name' => (string) $entry['name'], 'reason' => (string) $result['reason']];
                if ((string) ($result['note'] ?? '') !== '') {
                    $row['name'] .= ' (' . $result['note'] . ')';
                }
                $skipped[] = $row;
                $job['skipped'][] = $row;
                if ($result['reason'] === 'album_full') {
                    self::skipRest($job, $skipped);
                    $finished = true;
                    break;
                }
            }
            $count++;
            if (self::next($job) === null) {
                $finished = true;
                break;
            }
        }

        AlbumCounters::recalc($albumId);
        if ($finished) {
            $job['phase'] = 'done';
            self::log('finished', $albumId, $job);
            ChunkStore::purgeJob($albumId, (string) $job['id']);
        } else {
            UploadJob::save($job);
        }

        return [
            'job' => UploadJob::present($job),
            'added' => $added,
            'skipped' => $skipped,
        ];
    }

    /**
     * @return array{job: array<string, mixed>}
     */
    public static function cancel(int $albumId, string $jobId, bool $rollback): array
    {
        $job = self::owned($albumId, $jobId);
        if ($rollback) {
            $ids = [];
            foreach ($job['addedIds'] ?? [] as $id) {
                $ids[] = (int) $id;
            }
            foreach (MediaFileRepository::getMany($albumId, $ids) as $row) {
                MediaStorage::deleteItem($row);
            }
            AlbumCounters::recalc($albumId);
        }
        $job['phase'] = 'cancelled';
        self::log('cancelled', $albumId, $job);
        ChunkStore::purgeJob($albumId, $jobId);

        return ['job' => UploadJob::present($job)];
    }

    /**
     * @return array<string, mixed>
     */
    public static function limits(): array
    {
        return [
            'chunkBytes' => UploadLimits::chunkBytes(),
            'parallel' => UploadLimits::PARALLEL_FILES,
            'maxUploadBytes' => UploadLimits::MAX_UPLOAD_BYTES,
            'photoExt' => UploadLimits::PHOTO_EXT,
            'videoExt' => [],
            'maxPhotoBytes' => UploadLimits::MAX_PHOTO_BYTES,
            'maxVideoBytes' => 0,
        ];
    }

    /**
     * @param array<string, mixed> $job
     */
    private static function planZip(int $albumId, array &$job): void
    {
        $upload = $job['uploads'][0];
        $part = ChunkStore::partPath($albumId, (string) $job['id'], (string) $upload['id']);
        $plan = ArchiveExtractor::plan($part);
        if ($plan['error'] !== null) {
            $job['phase'] = 'cancelled';
            UploadJob::save($job);
            ChunkStore::purgeJob($albumId, (string) $job['id']);
            if ($plan['error'] === 'corrupt') {
                throw new MediaException('invalid', 'corrupt');
            }
            throw new MediaException('limit');
        }
        self::acceptPlan($job, $plan['entries'], $plan['skipped']);
        $job['phase'] = 'process';
    }

    /**
     * @param array<string, mixed> $job
     */
    private static function planFiles(int $albumId, array &$job): void
    {
        $entries = [];
        $skipped = [];
        foreach ($job['uploads'] as $upload) {
            $name = (string) $upload['name'];
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $size = (int) $upload['size'];
            if (!in_array($extension, UploadLimits::PHOTO_EXT, true)) {
                $skipped[] = ['name' => $name, 'reason' => 'type'];
                continue;
            }
            if ($size > UploadLimits::MAX_PHOTO_BYTES) {
                $skipped[] = ['name' => $name, 'reason' => 'size'];
                continue;
            }
            $entries[] = [
                'uploadId' => (string) $upload['id'],
                'name' => $name,
                'size' => $size,
            ];
        }
        usort($entries, static function (array $left, array $right): int {
            return strnatcasecmp($left['name'], $right['name']);
        });
        self::acceptPlan($job, $entries, $skipped);
        if ($entries === [] && $skipped === []) {
            throw new MediaException('invalid');
        }
    }

    /**
     * @param array<string, mixed> $job
     * @param list<array<string, mixed>> $entries
     * @param list<array{name: string, reason: string}> $skipped
     */
    private static function acceptPlan(array &$job, array $entries, array $skipped): void
    {
        $job['entries'] = [
            'cursor' => 0,
            'total' => count($entries) + count($skipped),
            'list' => $entries,
            'planned' => true,
        ];
        $job['skipped'] = $skipped;
        $job['done'] = count($skipped);
    }

    /**
     * @param array<string, mixed> $job
     * @return array<string, mixed>|null
     */
    private static function next(array $job): ?array
    {
        $list = $job['entries']['list'] ?? [];
        $cursor = (int) ($job['entries']['cursor'] ?? 0);
        if (!is_array($list) || !isset($list[$cursor]) || !is_array($list[$cursor])) {
            return null;
        }

        return $list[$cursor];
    }

    /**
     * @param array<string, mixed> $job
     * @param array<string, mixed> $entry
     * @return array{item: ?array<string, mixed>, reason: string}
     */
    private static function consume(int $albumId, array $job, array $entry): array
    {
        $path = '';
        try {
            $path = self::materialize($albumId, $job, $entry);
            $name = (string) $entry['name'];
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $inspected = ImageProcessor::inspect($path, $extension);
            $hash = sha1_file($path);
            if ($hash === false) {
                return ['item' => null, 'reason' => 'decode'];
            }
            $existing = MediaFileRepository::findByHash($albumId, $hash);
            if ($existing !== null) {
                return ['item' => null, 'reason' => 'duplicate', 'note' => (string) ($existing['UF_TITLE'] ?? '')];
            }
            if (MediaFileRepository::total($albumId) >= UploadLimits::MAX_ALBUM_FILES) {
                return ['item' => null, 'reason' => 'album_full'];
            }

            $fileId = MediaStorage::saveOriginal($albumId, $path, $name, $inspected['mime']);
            $rowId = self::insert($albumId, $job, $name, $fileId, $hash, (int) filesize($path), $inspected['mime']);
            try {
                $derived = ImageProcessor::derive($albumId, $fileId);
                MediaFileRepository::update($rowId, [
                    'UF_PREVIEW_ID' => $derived['previewId'],
                    'UF_LARGE_ID' => $derived['largeId'],
                    'UF_WIDTH' => $derived['width'],
                    'UF_HEIGHT' => $derived['height'],
                    'UF_ORIG_WIDTH' => $derived['origWidth'],
                    'UF_ORIG_HEIGHT' => $derived['origHeight'],
                    'UF_STATUS' => MediaFileTable::STATUS_READY,
                    'UF_UPDATED_AT' => new DateTime(),
                ]);
            } catch (MediaException $exception) {
                MediaFileRepository::update($rowId, [
                    'UF_STATUS' => MediaFileTable::STATUS_ERROR,
                    'UF_ERROR' => $exception->error,
                    'UF_UPDATED_AT' => new DateTime(),
                ]);
            }

            return ['item' => MediaFileRepository::item($albumId, $rowId), 'reason' => ''];
        } catch (MediaException $exception) {
            return ['item' => null, 'reason' => $exception->error];
        } finally {
            if ($path !== '' && is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * @param array<string, mixed> $job
     * @param array<string, mixed> $entry
     */
    private static function materialize(int $albumId, array $job, array $entry): string
    {
        $dir = ChunkStore::ensureJob($albumId, (string) $job['id']) . '/extract';
        $name = FileNameCodec::clean((string) $entry['name']);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $dest = $dir . '/' . (int) $job['entries']['cursor'] . ($extension === '' ? '' : '.' . $extension);
        if ($job['kind'] === 'zip') {
            $upload = $job['uploads'][0];
            $part = ChunkStore::partPath($albumId, (string) $job['id'], (string) $upload['id']);
            ArchiveExtractor::extract($part, (int) $entry['index'], (int) $entry['size'], $dest);

            return $dest;
        }

        $part = ChunkStore::partPath($albumId, (string) $job['id'], (string) $entry['uploadId']);
        if (!is_file($part) || !copy($part, $dest)) {
            throw new MediaException('storage');
        }

        return $dest;
    }

    /**
     * @param array<string, mixed> $job
     */
    private static function insert(int $albumId, array $job, string $name, int $fileId, string $hash, int $size, string $mime): int
    {
        $fields = [
            'UF_ALBUM_ID' => $albumId,
            'UF_FILE_ID' => $fileId,
            'UF_STATUS' => MediaFileTable::STATUS_PROCESSING,
            'UF_SORT' => MediaFileRepository::maxSort($albumId) + 1000,
            'UF_TITLE' => FileNameCodec::title($name),
            'UF_ORIGINAL_NAME' => $name,
            'UF_MIME' => $mime,
            'UF_SIZE' => $size,
            'UF_WIDTH' => 0,
            'UF_HEIGHT' => 0,
            'UF_HASH' => $hash,
            'UF_JOB_ID' => (string) $job['id'],
            'UF_CREATED_AT' => new DateTime(),
            'UF_CREATED_BY' => self::userId(),
        ];
        try {
            return MediaFileRepository::add($fields);
        } catch (SqlQueryException $exception) {
            if (stripos($exception->getMessage(), 'duplicate') !== false) {
                \CFile::Delete($fileId);
                throw new MediaException('duplicate');
            }
            \CFile::Delete($fileId);
            throw new MediaException('storage');
        }
    }

    /**
     * @param array<string, mixed> $job
     * @param list<array{name: string, reason: string}> $skipped
     */
    private static function skipRest(array &$job, array &$skipped): void
    {
        $list = $job['entries']['list'] ?? [];
        $cursor = (int) $job['entries']['cursor'];
        $total = is_array($list) ? count($list) : 0;
        for ($i = $cursor; $i < $total; $i++) {
            $name = (string) ($list[$i]['name'] ?? '');
            $row = ['name' => $name, 'reason' => 'album_full'];
            $skipped[] = $row;
            $job['skipped'][] = $row;
            $job['done'] = (int) $job['done'] + 1;
        }
        $job['entries']['cursor'] = $total;
    }

    /**
     * @return array<string, mixed>
     */
    private static function owned(int $albumId, string $jobId): array
    {
        if (!ChunkStore::validId($jobId)) {
            throw new MediaException('invalid');
        }
        $job = UploadJob::load($albumId, $jobId);
        if ((int) ($job['ownerId'] ?? 0) !== self::userId()) {
            throw new MediaException('job');
        }

        return $job;
    }

    /**
     * @param array<string, mixed> $job
     */
    private static function uploadIndex(array $job, string $uploadId): int
    {
        if (!ChunkStore::validId($uploadId)) {
            throw new MediaException('invalid');
        }
        foreach ($job['uploads'] as $index => $upload) {
            if ((string) ($upload['id'] ?? '') === $uploadId) {
                return (int) $index;
            }
        }
        throw new MediaException('job');
    }

    /**
     * @return array{id: int, name: string, counts: array{photos: int, bytes: int}}
     */
    private static function album(int $albumId): array
    {
        $name = '';
        if (Loader::includeModule('iblock')) {
            $row = ElementTable::getRow([
                'filter' => ['=ID' => $albumId],
                'select' => ['NAME'],
            ]);
            $name = is_array($row) ? (string) $row['NAME'] : '';
        }

        return [
            'id' => $albumId,
            'name' => $name,
            'counts' => MediaFileRepository::counts($albumId),
        ];
    }

    /**
     * @param array<string, mixed> $job
     * @return list<array{name: string, reason: string}>
     */
    private static function report(array $job): array
    {
        $report = [];
        foreach ($job['skipped'] ?? [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $report[] = [
                'name' => (string) ($row['name'] ?? ''),
                'reason' => (string) ($row['reason'] ?? ''),
            ];
        }

        return $report;
    }

    private static function assertRoom(string $kind, int $sum): void
    {
        $free = ChunkStore::freeBytes();
        $factor = $kind === 'zip' ? 2.2 : 1.2;
        if ($free !== false && $free < ($sum * $factor)) {
            throw new MediaException('limit');
        }
    }

    /**
     * @param array<string, mixed> $job
     */
    private static function log(string $event, int $albumId, array $job): void
    {
        \CEventLog::Add([
            'SEVERITY' => 'INFO',
            'AUDIT_TYPE_ID' => 'BELVEB_MEDIA_STORAGE',
            'MODULE_ID' => 'main',
            'ITEM_ID' => (string) $albumId,
            'DESCRIPTION' => $event . ' job ' . (string) ($job['id'] ?? '') . ' by ' . self::userId(),
        ]);
    }

    private static function userId(): int
    {
        global $USER;

        return is_object($USER) ? (int) $USER->GetID() : 0;
    }

}
