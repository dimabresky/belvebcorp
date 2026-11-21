<?php

namespace Belveb\Media;

/**
 * One active upload per album. The state file is replaced under a lock.
 */
final class UploadJob
{
    /**
     * @param array<string, mixed> $job
     */
    public static function save(array $job): void
    {
        $albumId = (int) ($job['albumId'] ?? 0);
        $jobId = (string) ($job['id'] ?? '');
        $dir = ChunkStore::ensureJob($albumId, $jobId);
        $job['updatedAt'] = time();
        $lock = fopen($dir . '/job.lock', 'c');
        if ($lock === false) {
            throw new MediaException('storage');
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new MediaException('busy');
            }
            $tmp = $dir . '/job.json.tmp';
            $encoded = json_encode($job, JSON_UNESCAPED_UNICODE);
            if ($encoded === false || file_put_contents($tmp, $encoded) === false) {
                throw new MediaException('storage');
            }
            if (!rename($tmp, $dir . '/job.json')) {
                throw new MediaException('storage');
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function load(int $albumId, string $jobId): array
    {
        $path = ChunkStore::jobDir($albumId, $jobId) . '/job.json';
        if (!is_file($path)) {
            throw new MediaException('job');
        }
        $raw = file_get_contents($path);
        $job = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($job) || (int) ($job['albumId'] ?? 0) !== $albumId) {
            throw new MediaException('job');
        }

        return $job;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function active(int $albumId): ?array
    {
        $dir = UploadLimits::tmpDir() . '/' . $albumId;
        if (!is_dir($dir)) {
            return null;
        }
        $jobs = glob($dir . '/*/job.json');
        if (!is_array($jobs)) {
            return null;
        }
        $newest = null;
        $stamp = 0;
        foreach ($jobs as $path) {
            $raw = file_get_contents($path);
            $job = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($job)) {
                continue;
            }
            $phase = (string) ($job['phase'] ?? '');
            if ($phase === 'done' || $phase === 'cancelled') {
                continue;
            }
            $updated = (int) ($job['updatedAt'] ?? 0);
            if ($newest === null || $updated >= $stamp) {
                $newest = $job;
                $stamp = $updated;
            }
        }

        return $newest;
    }

    public static function hasActive(int $albumId): bool
    {
        return self::active($albumId) !== null;
    }

    /**
     * Drops abandoned jobs of other albums. The open album is left for the user to resume or cancel.
     */
    public static function purgeExpired(int $exceptAlbumId): void
    {
        $root = UploadLimits::tmpDir();
        if (!is_dir($root)) {
            return;
        }
        $dirs = glob($root . '/*', GLOB_ONLYDIR);
        if (!is_array($dirs)) {
            return;
        }
        $deadline = time() - UploadLimits::JOB_TTL_HOURS * 3600;
        $seen = 0;
        foreach ($dirs as $dir) {
            if ($seen >= 20) {
                return;
            }
            $seen++;
            $albumId = (int) basename($dir);
            if ($albumId <= 0 || $albumId === $exceptAlbumId) {
                continue;
            }
            $jobs = glob($dir . '/*/job.json') ?: [];
            $keep = false;
            foreach ($jobs as $path) {
                if (filemtime($path) >= $deadline) {
                    $keep = true;
                    break;
                }
            }
            if (!$keep) {
                ChunkStore::purgeAlbum($albumId);
            }
        }
    }

    /**
     * @param array<string, mixed> $job
     * @return array<string, mixed>
     */
    public static function present(array $job): array
    {
        $uploads = [];
        foreach ($job['uploads'] ?? [] as $upload) {
            if (!is_array($upload)) {
                continue;
            }
            $uploads[] = [
                'id' => (string) ($upload['id'] ?? ''),
                'name' => (string) ($upload['name'] ?? ''),
                'size' => (int) ($upload['size'] ?? 0),
                'received' => (int) ($upload['received'] ?? 0),
            ];
        }
        $skipped = $job['skipped'] ?? [];

        return [
            'id' => (string) ($job['id'] ?? ''),
            'kind' => (string) ($job['kind'] ?? ''),
            'phase' => (string) ($job['phase'] ?? ''),
            'uploads' => $uploads,
            'total' => (int) ($job['entries']['total'] ?? 0),
            'done' => (int) ($job['done'] ?? 0),
            'skipped' => is_array($skipped) ? count($skipped) : 0,
            'ownerId' => (int) ($job['ownerId'] ?? 0),
            'ownerName' => self::ownerName((int) ($job['ownerId'] ?? 0)),
            'updatedAt' => (int) ($job['updatedAt'] ?? 0),
        ];
    }

    public static function ownerName(int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }
        $user = \CUser::GetByID($userId)->Fetch();
        if (!is_array($user)) {
            return '';
        }
        $name = trim((string) ($user['NAME'] ?? '') . ' ' . (string) ($user['LAST_NAME'] ?? ''));

        return $name !== '' ? $name : (string) ($user['LOGIN'] ?? '');
    }
}
