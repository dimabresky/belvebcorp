<?php

namespace Belveb\Notify;

use Bitrix\Main\Application;
use Bitrix\Main\DB\SqlHelper;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;
use Bitrix\Main\Web\Json;

final class Dispatcher
{
    public const NOW_MAX = 500;

    /** @var null|callable(int):void Test seam: runs after a batch insert and before the cursor moves. */
    public static $afterInsert = null;

    public static function runQueue(?int $seconds = null, ?int $batch = null): int
    {
        NotificationService::requireStorage();
        $deadline = microtime(true) + ($seconds ?? DispatchSettings::seconds());
        $batchSize = $batch ?? DispatchSettings::batch();
        $token = bin2hex(random_bytes(16));
        $batches = 0;
        $taken = 0;
        while ($taken < DispatchSettings::MESSAGES_PER_RUN && microtime(true) < $deadline) {
            $id = self::claimNext($token);
            if ($id === null) {
                break;
            }
            $taken++;
            try {
                $batches += self::pump($id, $token, 0, $deadline, $batchSize);
            } catch (\Throwable $exception) {
                self::fail($id, $token, $exception);
            }
        }

        return $batches;
    }

    public static function process(int $messageId, int $maxBatches = 0, ?int $seconds = null, ?int $batch = null): string
    {
        NotificationService::requireStorage();
        if ($messageId < 1) {
            return '';
        }
        $deadline = microtime(true) + ($seconds ?? DispatchSettings::seconds());
        $batchSize = $batch ?? DispatchSettings::batch();
        $token = bin2hex(random_bytes(16));
        if (!self::claim($messageId, $token)) {
            return self::statusOf($messageId);
        }
        try {
            self::pump($messageId, $token, $maxBatches, $deadline, $batchSize);
        } catch (\Throwable $exception) {
            self::fail($messageId, $token, $exception);
        }

        return self::statusOf($messageId);
    }

    public static function cancel(int $messageId): bool
    {
        if ($messageId < 1 || !self::stop($messageId, [
            MessageTable::STATUS_QUEUED,
            MessageTable::STATUS_SENDING,
            MessageTable::STATUS_FAILED,
        ], MessageTable::STATUS_CANCELLED)) {
            return false;
        }
        self::recount($messageId);

        return true;
    }

    public static function retry(int $messageId): bool
    {
        if ($messageId < 1) {
            return false;
        }
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_QUEUED . "'"
            . ', ' . $helper->quote('ATTEMPTS') . ' = 0'
            . ', ' . $helper->quote('ERROR') . ' = NULL'
            . ', ' . $helper->quote('LOCK_TOKEN') . ' = NULL'
            . ', ' . $helper->quote('LOCKED_UNTIL') . ' = NULL'
            . ', ' . $helper->quote('RECIPIENTS_TOTAL') . ' = (' . self::countSql($helper, $messageId) . ')'
            . ' WHERE ' . $helper->quote('ID') . ' = ' . $messageId
            . ' AND ' . $helper->quote('STATUS') . " IN ('"
            . MessageTable::STATUS_FAILED . "', '" . MessageTable::STATUS_CANCELLED . "')"
        );

        return $connection->getAffectedRowsCount() === 1;
    }

    private static function pump(int $id, string $token, int $maxBatches, float $deadline, int $batch): int
    {
        $done = 0;
        while (microtime(true) < $deadline) {
            if ($maxBatches > 0 && $done >= $maxBatches) {
                self::release($id, $token);

                return $done;
            }
            $message = self::row($id);
            if ($message === null || (string) ($message['LOCK_TOKEN'] ?? '') !== $token) {
                return $done;
            }
            $slice = self::nextIds($message, $batch);
            if ($slice === []) {
                self::markSent($id, $token);

                return $done;
            }
            $insertIds = self::deliverable($message, $slice);
            $inserted = $insertIds === [] ? 0 : self::insertIgnore($message, $insertIds);
            if (self::$afterInsert !== null) {
                (self::$afterInsert)($id);
            }
            $last = $slice[array_key_last($slice)];
            if (!self::advance($id, $token, $last, $inserted)) {
                if ($insertIds !== []) {
                    self::forget($message, $insertIds);
                }

                return $done;
            }
            if ($insertIds !== []) {
                self::forget($message, $insertIds);
            }
            $done++;
        }
        self::release($id, $token);

        return $done;
    }

    /**
     * @return list<int>
     */
    private static function nextIds(array $message, int $batch): array
    {
        $cursor = (int) ($message['DISPATCH_CURSOR'] ?? 0);
        $audience = (string) ($message['AUDIENCE'] ?? '');
        if ($audience === Audience::USERS) {
            $ids = [];
            foreach (self::storedUsers($message) as $userId) {
                if ($userId <= $cursor) {
                    continue;
                }
                $ids[] = $userId;
                if (count($ids) >= $batch) {
                    break;
                }
            }

            return $ids;
        }
        $groups = Audience::fromCode($audience)->groups();
        if ($groups === []) {
            throw new NotifyException('audience');
        }

        return NotificationService::groupUsersAfter($groups, $cursor, $batch);
    }

    /**
     * @return list<int>
     */
    private static function storedUsers(array $message): array
    {
        $raw = $message['AUDIENCE_USERS'] ?? null;
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = Json::decode($raw);
        if (!is_array($decoded)) {
            return [];
        }
        $ids = [];
        foreach ($decoded as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    private static function deliverable(array $message, array $ids): array
    {
        if (!self::wantsAuthor($message)) {
            $authorId = (int) ($message['AUTHOR_ID'] ?? 0);
            if ($authorId > 0) {
                $ids = array_values(array_filter($ids, static fn (int $id): bool => $id !== $authorId));
            }
        }
        if ((string) ($message['AUDIENCE'] ?? '') !== Audience::USERS || $ids === []) {
            return $ids;
        }
        $found = [];
        $rows = UserTable::getList([
            'filter' => ['@ID' => $ids, '=ACTIVE' => 'Y'],
            'select' => ['ID'],
        ]);
        while ($row = $rows->fetch()) {
            $found[(int) $row['ID']] = true;
        }
        $active = [];
        foreach ($ids as $id) {
            if (isset($found[$id])) {
                $active[] = $id;
            }
        }

        return $active;
    }

    /**
     * @param list<int> $ids
     */
    private static function insertIgnore(array $message, array $ids): int
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $created = $message['CREATED_AT'] ?? null;
        if (!$created instanceof DateTime) {
            $created = new DateTime();
        }
        $createdSql = $helper->convertToDbDateTime($created);
        $messageId = (int) $message['ID'];
        $values = [];
        foreach ($ids as $userId) {
            $values[] = '(' . $messageId . ', ' . $userId . ", 'N', 'N', " . $createdSql . ')';
        }
        $fields = ' (' . implode(', ', [
            $helper->quote('MESSAGE_ID'),
            $helper->quote('USER_ID'),
            $helper->quote('IS_READ'),
            $helper->quote('IS_HIDDEN'),
            $helper->quote('CREATED_AT'),
        ]) . ')';
        $connection->queryExecute($helper->getInsertIgnore(
            $helper->quote(RecipientTable::getTableName()),
            $fields,
            ' VALUES ' . implode(', ', $values)
        ));

        return $connection->getAffectedRowsCount();
    }

    /**
     * @param list<int> $ids
     */
    private static function forget(array $message, array $ids): void
    {
        $audience = (string) ($message['AUDIENCE'] ?? '') === Audience::USERS
            ? Audience::users($ids)
            : Audience::employees();
        NotificationService::forgetAfterSend($audience, $ids);
    }

    private static function claimNext(string $token): ?int
    {
        $rows = MessageTable::getList([
            'filter' => ['@STATUS' => [MessageTable::STATUS_QUEUED, MessageTable::STATUS_SENDING]],
            'select' => ['ID'],
            'order' => ['ID' => 'ASC'],
            'limit' => 5,
        ]);
        while ($row = $rows->fetch()) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id > 0 && self::claim($id, $token)) {
                return $id;
            }
        }

        return null;
    }

    private static function claim(int $id, string $token): bool
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_SENDING . "'"
            . ', ' . $helper->quote('LOCK_TOKEN') . " = '" . $helper->forSql($token) . "'"
            . ', ' . $helper->quote('LOCKED_UNTIL') . ' = ' . self::leaseSql()
            . ' WHERE ' . $helper->quote('ID') . ' = ' . $id
            . ' AND (' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_QUEUED . "'"
            . ' OR (' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_SENDING . "'"
            . ' AND (' . $helper->quote('LOCKED_UNTIL') . ' IS NULL OR ' . $helper->quote('LOCKED_UNTIL') . ' < NOW())))'
        );

        return $connection->getAffectedRowsCount() === 1;
    }

    private static function advance(int $id, string $token, int $last, int $inserted): bool
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('DISPATCH_CURSOR') . ' = ' . $last
            . ', ' . $helper->quote('RECIPIENTS_TOTAL') . ' = ' . $helper->quote('RECIPIENTS_TOTAL') . ' + ' . $inserted
            . ', ' . $helper->quote('LOCKED_UNTIL') . ' = ' . self::leaseSql()
            . ' WHERE ' . $helper->quote('ID') . ' = ' . $id
            . ' AND ' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_SENDING . "'"
            . ' AND ' . $helper->quote('LOCK_TOKEN') . " = '" . $helper->forSql($token) . "'"
        );

        return $connection->getAffectedRowsCount() === 1;
    }

    private static function markSent(int $id, string $token): void
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_SENT . "'"
            . ', ' . $helper->quote('SENT_AT') . ' = NOW()'
            . ', ' . $helper->quote('LOCK_TOKEN') . ' = NULL'
            . ', ' . $helper->quote('LOCKED_UNTIL') . ' = NULL'
            . ', ' . $helper->quote('ATTEMPTS') . ' = 0'
            . ', ' . $helper->quote('ERROR') . ' = NULL'
            . ' WHERE ' . $helper->quote('ID') . ' = ' . $id
            . ' AND ' . $helper->quote('LOCK_TOKEN') . " = '" . $helper->forSql($token) . "'"
        );
    }

    private static function release(int $id, string $token): void
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('LOCKED_UNTIL') . ' = NULL'
            . ' WHERE ' . $helper->quote('ID') . ' = ' . $id
            . ' AND ' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_SENDING . "'"
            . ' AND ' . $helper->quote('LOCK_TOKEN') . " = '" . $helper->forSql($token) . "'"
        );
    }

    private static function fail(int $id, string $token, \Throwable $exception): void
    {
        AddMessage2Log('dispatch #' . $id . ': ' . $exception->getMessage(), 'belveb.notify');
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $error = "'" . $helper->forSql(mb_substr($exception->getMessage(), 0, 1000)) . "'";
        $max = DispatchSettings::attempts();
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('ATTEMPTS') . ' = ' . $helper->quote('ATTEMPTS') . ' + 1'
            . ', ' . $helper->quote('ERROR') . ' = ' . $error
            . ', ' . $helper->quote('STATUS') . ' = IF(' . $helper->quote('ATTEMPTS') . ' + 1 < ' . $max
            . ", '" . MessageTable::STATUS_QUEUED . "', '" . MessageTable::STATUS_FAILED . "')"
            . ', ' . $helper->quote('LOCK_TOKEN') . ' = NULL'
            . ', ' . $helper->quote('LOCKED_UNTIL') . ' = NULL'
            . ' WHERE ' . $helper->quote('ID') . ' = ' . $id
            . ' AND ' . $helper->quote('LOCK_TOKEN') . " = '" . $helper->forSql($token) . "'"
        );
    }

    /**
     * @param list<string> $from
     */
    private static function stop(int $messageId, array $from, string $status): bool
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $allowed = [];
        foreach ($from as $item) {
            $allowed[] = "'" . $helper->forSql($item) . "'";
        }
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('STATUS') . " = '" . $helper->forSql($status) . "'"
            . ', ' . $helper->quote('LOCK_TOKEN') . ' = NULL'
            . ', ' . $helper->quote('LOCKED_UNTIL') . ' = NULL'
            . ' WHERE ' . $helper->quote('ID') . ' = ' . $messageId
            . ' AND ' . $helper->quote('STATUS') . ' IN (' . implode(', ', $allowed) . ')'
        );

        return $connection->getAffectedRowsCount() === 1;
    }

    private static function recount(int $messageId): void
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('RECIPIENTS_TOTAL') . ' = (' . self::countSql($helper, $messageId) . ')'
            . ' WHERE ' . $helper->quote('ID') . ' = ' . $messageId
        );
    }

    private static function countSql(SqlHelper $helper, int $messageId): string
    {
        return 'SELECT COUNT(*) FROM ' . $helper->quote(RecipientTable::getTableName())
            . ' WHERE ' . $helper->quote('MESSAGE_ID') . ' = ' . $messageId;
    }

    private static function leaseSql(): string
    {
        return 'DATE_ADD(NOW(), INTERVAL ' . DispatchSettings::LEASE_SECONDS . ' SECOND)';
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function row(int $id): ?array
    {
        $row = MessageTable::getList([
            'filter' => ['=ID' => $id],
            'select' => [
                'ID',
                'AUDIENCE',
                'AUDIENCE_USERS',
                'AUTHOR_ID',
                'CREATED_AT',
                'DISPATCH_CURSOR',
                'LOCK_TOKEN',
                'NOTIFY_AUTHOR',
                'STATUS',
            ],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? $row : null;
    }

    private static function statusOf(int $id): string
    {
        $row = MessageTable::getList([
            'filter' => ['=ID' => $id],
            'select' => ['STATUS'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (string) ($row['STATUS'] ?? '') : '';
    }

    private static function wantsAuthor(array $message): bool
    {
        $value = $message['NOTIFY_AUTHOR'] ?? 'N';

        return $value === true || $value === 'Y' || $value === 1 || $value === '1';
    }
}
