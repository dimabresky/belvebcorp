<?php

namespace Belveb\Awards;

use Bitrix\Main\Application;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\DB\TransactionException;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

final class AwardService
{
    public const BULK_MAX = 100;

    public const REASON_MAX = 2000;

    public const BADGE_MAX = 128;

    public static function create(AwardInput $input, int $actorId, bool $publish): BulkResult
    {
        self::assertManage($actorId);
        $category = self::category($input->typeId, null);
        $reason = self::text($input->reason, self::REASON_MAX, 'reason_long');
        $badge = self::badge($input->badgeText);
        $date = self::date($input->awardedAt);
        $photo = self::upload($input->photo, Files::KIND_PHOTO);
        $scan = self::upload($input->scan, Files::KIND_SCAN);
        $userIds = self::userIds($input->userIds);
        $bulk = count($userIds) > 1;

        $ready = [];
        $skipped = [];
        foreach ($userIds as $userId) {
            try {
                self::requireEmployee($userId);
                $ready[] = $userId;
            } catch (AwardsException $exception) {
                if ($bulk && $exception->error === 'user') {
                    $skipped[] = self::skip($userId, $exception);
                    continue;
                }
                throw $exception;
            }
        }
        if ($ready === []) {
            return new BulkResult(null, [], $skipped);
        }

        $photoId = $photo === null ? null : Files::save($photo, Files::KIND_PHOTO);
        try {
            $scanId = $scan === null ? null : Files::save($scan, Files::KIND_SCAN);
        } catch (\Throwable $exception) {
            Files::delete($photoId);
            throw $exception;
        }
        $batchId = count($ready) >= 2 ? bin2hex(random_bytes(16)) : null;
        $created = [];
        $attached = false;
        try {
            foreach ($ready as $userId) {
                $rowPhoto = null;
                $rowScan = null;
                try {
                    $snapshot = Employee::snapshot($userId);
                    $context = self::duplicateContext($snapshot['SNAP_FULL_NAME'], $category, $date);
                    if (self::hasDuplicate($userId, $input->typeId, $date, 0)) {
                        throw new AwardsException('duplicate', '', $context);
                    }
                    if ($photoId !== null) {
                        $rowPhoto = $attached ? Files::copy($photoId) : $photoId;
                    }
                    if ($scanId !== null) {
                        $rowScan = $attached ? Files::copy($scanId) : $scanId;
                    }
                    $fields = array_merge($snapshot, [
                        'TYPE_ID' => $input->typeId,
                        'USER_ID' => $userId,
                        'AWARDED_AT' => $date,
                        'AWARD_YEAR' => (int) $date->format('Y'),
                        'STATUS' => $publish ? AwardTable::STATUS_PUBLISHED : AwardTable::STATUS_DRAFT,
                        'REASON' => $reason,
                        'BADGE_TEXT' => $badge,
                        'PHOTO_ID' => $rowPhoto,
                        'SCAN_ID' => $rowScan,
                        'BATCH_ID' => $batchId,
                        'CREATED_AT' => new DateTime(),
                        'CREATED_BY' => $actorId,
                    ]);
                    if ($publish) {
                        $fields['PUBLISHED_AT'] = new DateTime();
                        $fields['PUBLISHED_BY'] = $actorId;
                    }
                    $id = self::guard(static function () use ($fields, $context): int {
                        $result = AwardTable::add($fields);
                        if (!$result->isSuccess()) {
                            $message = implode(' ', $result->getErrorMessages());
                            if (self::isDuplicateText($message)) {
                                throw new AwardsException('duplicate', '', $context);
                            }
                            throw new \RuntimeException($message);
                        }

                        return (int) $result->getId();
                    });
                    $attached = true;
                    $created[] = $id;
                    $stored = self::get($id);
                    if ($stored !== null) {
                        AdminLog::created($stored);
                        if ($publish) {
                            AdminLog::published($stored);
                        }
                    }
                } catch (AwardsException $exception) {
                    if ($exception->error === 'duplicate' && $exception->context === []) {
                        $exception = new AwardsException('duplicate', '', self::duplicateContext(
                            self::personName($userId),
                            $category,
                            $date
                        ));
                    }
                    if ($rowPhoto !== null && $rowPhoto !== $photoId) {
                        Files::delete($rowPhoto);
                    }
                    if ($rowScan !== null && $rowScan !== $scanId) {
                        Files::delete($rowScan);
                    }
                    if ($bulk && in_array($exception->error, ['user', 'duplicate'], true)) {
                        $skipped[] = self::skip($userId, $exception);
                        continue;
                    }
                    throw $exception;
                }
            }
        } catch (AwardsException $exception) {
            if ($created === []) {
                Files::delete($photoId);
                Files::delete($scanId);
            }
            throw $exception;
        }
        if ($created === []) {
            Files::delete($photoId);
            Files::delete($scanId);

            return new BulkResult(null, [], $skipped);
        }

        AwardReader::clearCache();

        return new BulkResult($batchId, $created, $skipped);
    }

    /**
     * @return array<string, mixed>
     */
    public static function update(int $id, AwardInput $input, int $actorId, bool $publish = false): array
    {
        self::assertManage($actorId);
        $current = self::row($id);
        $category = self::category($input->typeId, (int) $current['TYPE_ID']);
        $userIds = self::userIds($input->userIds);
        $userId = $userIds[0];
        $date = self::date($input->awardedAt);
        $reason = self::text($input->reason, self::REASON_MAX, 'reason_long');
        $badge = self::badge($input->badgeText);
        $photo = self::upload($input->photo, Files::KIND_PHOTO);
        $scan = self::upload($input->scan, Files::KIND_SCAN);

        $fields = [
            'TYPE_ID' => $input->typeId,
            'AWARDED_AT' => $date,
            'AWARD_YEAR' => (int) $date->format('Y'),
            'REASON' => $reason,
            'BADGE_TEXT' => $badge,
            'UPDATED_AT' => new DateTime(),
            'UPDATED_BY' => $actorId,
        ];
        $changed = [];
        if ((int) $current['TYPE_ID'] !== $input->typeId) {
            $changed[] = 'typeId';
        }
        if (self::day($current['AWARDED_AT']) !== $date->format('Y-m-d')) {
            $changed[] = 'awardedAt';
        }
        if ((string) ($current['REASON'] ?? '') !== (string) $reason) {
            $changed[] = 'reason';
        }
        if ((string) ($current['BADGE_TEXT'] ?? '') !== (string) $badge) {
            $changed[] = 'badgeText';
        }

        $snapshot = null;
        if ($userId !== (int) $current['USER_ID']) {
            if ((string) $current['STATUS'] !== AwardTable::STATUS_DRAFT) {
                throw new AwardsException('employee_locked');
            }
            self::requireEmployee($userId);
            $snapshot = Employee::snapshot($userId);
            $fields = array_merge($fields, $snapshot);
            $fields['USER_ID'] = $userId;
            $changed[] = 'userId';
        } else {
            $snapshot = [
                'SNAP_FULL_NAME' => (string) $current['SNAP_FULL_NAME'],
            ];
        }
        $context = self::duplicateContext($snapshot['SNAP_FULL_NAME'], $category, $date);
        if (self::hasDuplicate($userId, $input->typeId, $date, $id)) {
            throw new AwardsException('duplicate', '', $context);
        }
        if ($publish) {
            $from = (string) $current['STATUS'];
            $allowed = AwardTable::TRANSITIONS[$from] ?? [];
            if (!in_array(AwardTable::STATUS_PUBLISHED, $allowed, true)) {
                throw new AwardsException('transition', '', ['STATUS' => $from]);
            }
            if ($category['active'] !== true) {
                throw new AwardsException('category_inactive', '', ['NAME' => (string) ($category['name'] ?? '')]);
            }
            self::requireEmployee($userId);
            $fields['STATUS'] = AwardTable::STATUS_PUBLISHED;
            $fields['PUBLISHED_AT'] = new DateTime();
            $fields['PUBLISHED_BY'] = $actorId;
            $fields['UNPUBLISHED_AT'] = null;
        }

        $oldPhoto = (int) ($current['PHOTO_ID'] ?? 0);
        $oldScan = (int) ($current['SCAN_ID'] ?? 0);
        $newPhoto = null;
        $newScan = null;
        try {
            if ($photo !== null) {
                $newPhoto = Files::save($photo, Files::KIND_PHOTO);
                $fields['PHOTO_ID'] = $newPhoto;
                $changed[] = 'photo';
            } elseif ($input->removePhoto && $oldPhoto > 0) {
                $fields['PHOTO_ID'] = null;
                $changed[] = 'photo';
            }
            if ($scan !== null) {
                $newScan = Files::save($scan, Files::KIND_SCAN);
                $fields['SCAN_ID'] = $newScan;
                $changed[] = 'scan';
            } elseif ($input->removeScan && $oldScan > 0) {
                $fields['SCAN_ID'] = null;
                $changed[] = 'scan';
            }
            self::guard(static function () use ($id, $fields, $context): void {
                $result = AwardTable::update($id, $fields);
                if (!$result->isSuccess()) {
                    $message = implode(' ', $result->getErrorMessages());
                    if (self::isDuplicateText($message)) {
                        throw new AwardsException('duplicate', '', $context);
                    }
                    throw new \RuntimeException($message);
                }
            });
        } catch (\Throwable $exception) {
            Files::delete($newPhoto);
            Files::delete($newScan);
            if ($exception instanceof AwardsException) {
                throw $exception;
            }
            \AddMessage2Log($exception->getMessage(), 'belveb.awards');
            throw new AwardsException('generic');
        }
        if ($newPhoto !== null) {
            Files::delete($oldPhoto > 0 ? $oldPhoto : null);
        } elseif ($input->removePhoto) {
            Files::delete($oldPhoto > 0 ? $oldPhoto : null);
        }
        if ($newScan !== null) {
            Files::delete($oldScan > 0 ? $oldScan : null);
        } elseif ($input->removeScan) {
            Files::delete($oldScan > 0 ? $oldScan : null);
        }

        $stored = self::get($id);
        if ($stored !== null) {
            AdminLog::updated($stored, $changed);
            if ($publish) {
                AdminLog::published($stored);
            }
        }

        AwardReader::clearCache();

        return $stored ?? $current;
    }

    /**
     * @return array<string, mixed>
     */
    public static function publish(int $id, int $actorId): array
    {
        return self::transition($id, $actorId, AwardTable::STATUS_PUBLISHED);
    }

    /**
     * @return array<string, mixed>
     */
    public static function unpublish(int $id, int $actorId): array
    {
        return self::transition($id, $actorId, AwardTable::STATUS_UNPUBLISHED);
    }

    public static function delete(int $id, int $actorId): void
    {
        if (!Access::canDelete($actorId)) {
            throw new AwardsException('access');
        }
        $current = self::row($id);
        self::guard(static function () use ($id): void {
            $result = AwardTable::delete($id);
            if (!$result->isSuccess()) {
                throw new \RuntimeException(implode(' ', $result->getErrorMessages()));
            }
        });
        Files::delete((int) ($current['PHOTO_ID'] ?? 0) > 0 ? (int) $current['PHOTO_ID'] : null);
        Files::delete((int) ($current['SCAN_ID'] ?? 0) > 0 ? (int) $current['SCAN_ID'] : null);
        AdminLog::deleted($current);
        AwardReader::clearCache();
    }

    /**
     * @return array<string, mixed>
     */
    public static function refreshSnapshot(int $id, int $actorId): array
    {
        self::assertManage($actorId);
        $current = self::row($id);
        $before = self::snapshotValues($current);
        try {
            $snapshot = Employee::snapshot((int) $current['USER_ID']);
        } catch (AwardsException $exception) {
            if ($exception->error === 'user') {
                throw new AwardsException('user', '', [
                    'NAME' => (string) ($current['SNAP_FULL_NAME'] ?? ('#' . (int) $current['USER_ID'])),
                ]);
            }
            throw $exception;
        }
        $fields = array_merge($snapshot, [
            'UPDATED_AT' => new DateTime(),
            'UPDATED_BY' => $actorId,
        ]);
        self::guard(static function () use ($id, $fields): void {
            $result = AwardTable::update($id, $fields);
            if (!$result->isSuccess()) {
                throw new \RuntimeException(implode(' ', $result->getErrorMessages()));
            }
        });
        $stored = self::get($id);
        if ($stored !== null) {
            AdminLog::snapshot($stored, $before, self::snapshotValues($stored));
        }

        AwardReader::clearCache();

        return $stored ?? $current;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }
        $row = AwardTable::getList([
            'filter' => ['=ID' => $id],
            'select' => ['*'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return null;
        }
        $user = UserTable::getList([
            'filter' => ['=ID' => (int) $row['USER_ID']],
            'select' => array_values(array_filter([
                'ID',
                'ACTIVE',
                Employee::dismissField(),
            ])),
            'limit' => 1,
        ])->fetch();
        $row['category'] = Categories::byId((int) $row['TYPE_ID']);
        $row['user'] = [
            'exists' => is_array($user),
            'active' => is_array($user) && (string) ($user['ACTIVE'] ?? '') === 'Y',
            'dismissed' => !is_array($user) || (string) ($user['ACTIVE'] ?? '') !== 'Y' || self::left((array) $user),
        ];

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private static function transition(int $id, int $actorId, string $status): array
    {
        self::assertManage($actorId);
        $current = self::row($id);
        $from = (string) $current['STATUS'];
        $allowed = AwardTable::TRANSITIONS[$from] ?? [];
        if (!in_array($status, $allowed, true)) {
            throw new AwardsException('transition', '', ['STATUS' => $from]);
        }
        $fields = ['STATUS' => $status];
        if ($status === AwardTable::STATUS_PUBLISHED) {
            $category = Categories::byId((int) $current['TYPE_ID']);
            if ($category === null) {
                throw new AwardsException('category');
            }
            if ($category['active'] !== true) {
                throw new AwardsException('category_inactive', '', ['NAME' => (string) $category['name']]);
            }
            self::requireEmployee((int) $current['USER_ID']);
            $fields['PUBLISHED_AT'] = new DateTime();
            $fields['PUBLISHED_BY'] = $actorId;
            $fields['UNPUBLISHED_AT'] = null;
        } else {
            $fields['UNPUBLISHED_AT'] = new DateTime();
        }
        self::guard(static function () use ($id, $fields): void {
            $result = AwardTable::update($id, $fields);
            if (!$result->isSuccess()) {
                throw new \RuntimeException(implode(' ', $result->getErrorMessages()));
            }
        });
        $stored = self::get($id);
        if ($stored !== null) {
            if ($status === AwardTable::STATUS_PUBLISHED) {
                AdminLog::published($stored);
            } else {
                AdminLog::unpublished($stored);
            }
        }

        AwardReader::clearCache();

        return $stored ?? $current;
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(int $id): array
    {
        $row = self::get($id);
        if ($row === null) {
            throw new AwardsException('not_found');
        }

        return $row;
    }

    private static function assertManage(int $actorId): void
    {
        if (!Access::canManage($actorId)) {
            throw new AwardsException('access');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function category(int $typeId, ?int $currentTypeId): array
    {
        $category = Categories::byId($typeId);
        if ($category === null) {
            throw new AwardsException('category');
        }
        $same = $currentTypeId !== null && $currentTypeId === $typeId;
        if ($category['active'] !== true && !$same) {
            throw new AwardsException('category_inactive', '', ['NAME' => (string) $category['name']]);
        }

        return $category;
    }

    private static function date(?Date $date): Date
    {
        $today = new Date();
        if (!$date instanceof Date || $date->format('Y-m-d') > $today->format('Y-m-d')) {
            throw new AwardsException('date');
        }

        return $date;
    }

    private static function text(string $value, int $max, string $error): ?string
    {
        $value = trim($value);
        if (mb_strlen($value) > $max) {
            throw new AwardsException($error);
        }

        return $value === '' ? null : $value;
    }

    private static function badge(string $value): ?string
    {
        return self::text($value, self::BADGE_MAX, 'badge_long');
    }

    /**
     * @param list<int> $userIds
     * @return list<int>
     */
    private static function userIds(array $userIds): array
    {
        $ids = [];
        foreach ($userIds as $userId) {
            $userId = (int) $userId;
            if ($userId > 0 && !in_array($userId, $ids, true)) {
                $ids[] = $userId;
            }
        }
        if ($ids === []) {
            throw new AwardsException('no_users');
        }
        if (count($ids) > self::BULK_MAX) {
            throw new AwardsException('bulk_limit');
        }

        return $ids;
    }

    private static function requireEmployee(int $userId): void
    {
        $filter = array_merge(EmployeeSearch::employedFilter(), ['=ID' => $userId]);
        $row = UserTable::getList([
            'filter' => $filter,
            'select' => ['ID'],
            'limit' => 1,
            'data_doubling' => false,
        ])->fetch();
        if (!is_array($row)) {
            throw new AwardsException('user', '', ['NAME' => self::personName($userId)]);
        }
    }

    private static function personName(int $userId): string
    {
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'SECOND_NAME'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return '#' . $userId;
        }
        $parts = array_filter([
            trim((string) ($row['LAST_NAME'] ?? '')),
            trim((string) ($row['NAME'] ?? '')),
            trim((string) ($row['SECOND_NAME'] ?? '')),
        ], static fn (string $part): bool => $part !== '');
        $name = trim(implode(' ', $parts));

        return $name !== '' ? $name : (string) ($row['LOGIN'] ?? ('#' . $userId));
    }

    /**
     * @param array<string, mixed>|null $file
     * @return array<string, mixed>|null
     */
    private static function upload(?array $file, string $kind): ?array
    {
        if ($file === null) {
            return null;
        }
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $name = (string) ($file['name'] ?? '');
        if ($error !== UPLOAD_ERR_OK) {
            throw new AwardsException('file_upload', '', ['FILE' => $name]);
        }
        $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        $photo = $kind === Files::KIND_PHOTO;
        $allowed = $photo ? ['jpg', 'jpeg', 'png', 'webp'] : ['jpg', 'jpeg', 'png', 'pdf'];
        $max = $photo ? Files::PHOTO_BYTES : Files::SCAN_BYTES;
        $mb = (string) (int) ($max / 1048576);
        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($size < 1 && $tmp !== '' && is_file($tmp)) {
            $size = (int) filesize($tmp);
        }
        if (!in_array($extension, $allowed, true) || $tmp === '' || !is_file($tmp)) {
            throw new AwardsException('file_type', '', ['FILE' => $name, 'MB' => $mb]);
        }
        if ($size > $max) {
            throw new AwardsException('file_size', '', ['FILE' => $name, 'MB' => $mb]);
        }
        if ($photo) {
            $check = \CFile::CheckImageFile($file, $max, 0, 0, $allowed);
            if (is_string($check) && $check !== '') {
                throw new AwardsException('file_type', '', ['FILE' => $name, 'MB' => $mb]);
            }
        } else {
            $mime = '';
            if (class_exists(\finfo::class)) {
                $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
            }
            $expected = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'pdf' => 'application/pdf',
            ];
            if ($mime === '' || $mime !== ($expected[$extension] ?? '')) {
                throw new AwardsException('file_type', '', ['FILE' => $name, 'MB' => $mb]);
            }
        }

        return $file;
    }

    /**
     * @param array<string, mixed> $category
     * @return array<string, string>
     */
    private static function duplicateContext(string $name, array $category, Date $date): array
    {
        return [
            'NAME' => $name,
            'CATEGORY' => (string) ($category['name'] ?? ''),
            'DATE' => $date->format('d.m.Y'),
        ];
    }

    private static function hasDuplicate(int $userId, int $typeId, Date $date, int $exceptId): bool
    {
        $filter = [
            '=USER_ID' => $userId,
            '=TYPE_ID' => $typeId,
            '=AWARDED_AT' => $date,
        ];
        if ($exceptId > 0) {
            $filter['!=ID'] = $exceptId;
        }
        $row = AwardTable::getList([
            'filter' => $filter,
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    /**
     * @param array<string, mixed> $user
     */
    private static function left(array $user): bool
    {
        $field = Employee::dismissField();
        if ($field === null) {
            return false;
        }
        $value = $user[$field] ?? null;
        if ($value instanceof Date) {
            return $value->format('Y-m-d') < (new Date())->format('Y-m-d');
        }
        $text = trim((string) $value);

        return $text !== '' && $text < (new Date())->format('Y-m-d');
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, string>
     */
    private static function snapshotValues(array $row): array
    {
        return [
            'name' => (string) ($row['SNAP_FULL_NAME'] ?? ''),
            'position' => (string) ($row['SNAP_POSITION'] ?? ''),
            'department' => (string) ($row['SNAP_DEPARTMENT'] ?? ''),
            'tabNumber' => (string) ($row['SNAP_TAB_NUMBER'] ?? ''),
        ];
    }

    private static function day(mixed $value): string
    {
        return $value instanceof Date ? $value->format('Y-m-d') : '';
    }

    /**
     * @return array{userId: int, name: string, error: string}
     */
    private static function skip(int $userId, AwardsException $exception): array
    {
        $name = (string) ($exception->context['NAME'] ?? '');
        if ($name === '') {
            $name = self::personName($userId);
        }

        return [
            'userId' => $userId,
            'name' => $name,
            'error' => $exception->error,
            'context' => $exception->context,
        ];
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    private static function guard(callable $callback): mixed
    {
        $connection = Application::getConnection();
        $connection->startTransaction();
        try {
            $result = $callback();
            $connection->commitTransaction();

            return $result;
        } catch (AwardsException $exception) {
            self::rollback();
            throw $exception;
        } catch (SqlQueryException $exception) {
            self::rollback();
            if (self::isDuplicateText($exception->getMessage())) {
                throw new AwardsException('duplicate');
            }
            \AddMessage2Log($exception->getMessage(), 'belveb.awards');
            throw new AwardsException('generic');
        } catch (\Throwable $exception) {
            self::rollback();
            \AddMessage2Log($exception->getMessage(), 'belveb.awards');
            throw new AwardsException('generic');
        }
    }

    private static function rollback(): void
    {
        try {
            Application::getConnection()->rollbackTransaction();
        } catch (TransactionException $exception) {
            // Bitrix throws after a nested savepoint rollback; the savepoint is already undone.
            if (!str_contains($exception->getMessage(), 'Nested rollbacks')) {
                throw $exception;
            }
        }
    }

    private static function isDuplicateText(string $message): bool
    {
        return str_contains($message, 'ux_belveb_award_once')
            || str_contains($message, '1062')
            || str_contains($message, 'Duplicate');
    }
}
