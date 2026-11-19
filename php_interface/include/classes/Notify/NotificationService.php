<?php

namespace Belveb\Notify;

use Belveb\Notify\Type\TypeInterface;
use Belveb\Notify\Type\TypeRegistry;
use Belveb\People\Employees;
use Belveb\User\Avatar;
use Bitrix\Main\Application;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;
use Bitrix\Main\Web\Json;

final class NotificationService
{
    public const POLL_SECONDS = 30;

    private const RECIPIENT_CHUNK = 500;

    private const USER_CHUNK = 5000;

    private const MAX_USERS = 5000;

    private const MAX_RECIPIENTS = 50000;

    private const MAX_IDS = 100;

    private const MAX_BODY = 10000;

    private const MAX_PAYLOAD = 16384;

    private static ?bool $statusColumn = null;

    public static function requireStorage(): void
    {
        if (!\Belveb\NotifyInstaller::tableReady()) {
            throw new NotifyException('storage');
        }
        if (self::$statusColumn === null) {
            $connection = Application::getConnection();
            $helper = $connection->getSqlHelper();
            $table = $helper->quote(MessageTable::getTableName());
            $row = $connection->query('SHOW COLUMNS FROM ' . $table . " LIKE 'STATUS'")->fetch();
            self::$statusColumn = is_array($row);
        }
        if (!self::$statusColumn) {
            throw new NotifyException('storage');
        }
    }

    /**
     * @return array{recipients: int, title: string, body: string, sample: list<int>}
     */
    public static function preview(Draft $draft): array
    {
        $prepared = self::prepared($draft);
        $userIds = self::recipients($draft);

        return [
            'recipients' => count($userIds),
            'title' => $prepared['title'],
            'body' => $prepared['body'],
            'sample' => array_slice($userIds, 0, 20),
        ];
    }

    public static function send(Draft $draft): SendResult
    {
        $prepared = self::prepared($draft);
        $dedupKey = self::dedupKey($draft->dedupKey);
        if ($dedupKey !== null) {
            $existing = self::messageByDedup($dedupKey);
            if ($existing !== null) {
                return new SendResult($existing, 0, true);
            }
        }
        if ($draft->dispatch === Draft::DISPATCH_NOW && $draft->audience->code() !== Audience::USERS) {
            throw new NotifyException('audience');
        }
        if ($draft->audience->code() === Audience::USERS) {
            $userIds = self::audienceUserIds($draft);
            if ($draft->dispatch === Draft::DISPATCH_NOW && count($userIds) > Dispatcher::NOW_MAX) {
                throw new NotifyException('audience');
            }
            $immediate = $draft->dispatch === Draft::DISPATCH_NOW
                || ($draft->dispatch !== Draft::DISPATCH_QUEUE && count($userIds) <= DispatchSettings::syncLimit());
            if ($immediate) {
                return self::sendNow($draft, $prepared, $dedupKey, $userIds);
            }

            return self::sendQueued($draft, $prepared, $dedupKey, count($userIds), Json::encode($userIds));
        }

        return self::sendQueued($draft, $prepared, $dedupKey, self::groupExpected($draft), null);
    }

    public static function cancel(int $messageId): bool
    {
        self::requireStorage();

        return Dispatcher::cancel($messageId);
    }

    public static function retry(int $messageId): bool
    {
        self::requireStorage();

        return Dispatcher::retry($messageId);
    }

    public static function page(int $userId, int $cursor = 0, int $limit = 20, bool $unreadOnly = false, string $q = '', string $state = ''): Page
    {
        self::requireStorage();
        if ($userId < 1 || $limit < 1 || $limit > 50 || $cursor < 0) {
            throw new NotifyException('ids');
        }
        $resolved = $state !== '' ? $state : ($unreadOnly ? 'unread' : 'all');
        $filter = self::listFilter($userId, $resolved, $q);
        if ($cursor > 0) {
            $filter['<ID'] = $cursor;
        }
        $rows = RecipientTable::getList([
            'filter' => $filter,
            'select' => self::listSelect(),
            'order' => ['ID' => 'DESC'],
            'limit' => $limit + 1,
        ])->fetchAll();

        $nextCursor = null;
        if (count($rows) > $limit) {
            $extra = array_pop($rows);
            $nextCursor = (int) ($extra['ID'] ?? 0);
            if ($nextCursor < 1) {
                $nextCursor = null;
            }
        }

        return new Page(self::items($rows), $nextCursor);
    }

    public static function pageNumbered(int $userId, int $page, int $limit, string $state, string $q): NumberedPage
    {
        self::requireStorage();
        if ($userId < 1 || $limit < 1 || $limit > 50 || $page < 1) {
            throw new NotifyException('ids');
        }
        $filter = self::listFilter($userId, $state, $q);
        $total = (int) RecipientTable::getCount($filter);
        $pages = max(1, (int) ceil($total / $limit));
        $page = min($page, $pages);
        $offset = ($page - 1) * $limit;
        $rows = RecipientTable::getList([
            'filter' => $filter,
            'select' => self::listSelect(),
            'order' => ['ID' => 'DESC'],
            'limit' => $limit,
            'offset' => $offset,
        ])->fetchAll();

        return new NumberedPage(self::items($rows), $total, $page, $pages);
    }

    /**
     * @return array{all: int, unread: int, read: int, newer: int, latestId: int}
     */
    public static function counts(int $userId, string $q, int $afterId): array
    {
        self::requireStorage();
        if ($userId < 1 || $afterId < 0) {
            throw new NotifyException('ids');
        }
        $row = RecipientTable::query()
            ->setFilter(self::listFilter($userId, 'all', $q))
            ->setSelect(['TOTAL', 'UNREAD_CNT'])
            ->registerRuntimeField(new ExpressionField('TOTAL', 'COUNT(*)'))
            ->registerRuntimeField(new ExpressionField('UNREAD_CNT', "SUM(CASE WHEN %s = 'N' THEN 1 ELSE 0 END)", 'IS_READ'))
            ->exec()
            ->fetch();
        $all = (int) ($row['TOTAL'] ?? 0);
        $unread = (int) ($row['UNREAD_CNT'] ?? 0);
        $newer = 0;
        if ($afterId > 0) {
            $newerFilter = self::visibleFilter($userId);
            $newerFilter['>ID'] = $afterId;
            $newer = (int) RecipientTable::getCount($newerFilter);
        }

        return [
            'all' => $all,
            'unread' => $unread,
            'read' => max(0, $all - $unread),
            'newer' => $newer,
            'latestId' => self::latestId($userId),
        ];
    }

    public static function unreadCount(int $userId): int
    {
        return UnreadCounter::get($userId);
    }

    public static function latestId(int $userId): int
    {
        self::requireStorage();
        if ($userId < 1) {
            return 0;
        }
        $row = RecipientTable::getList([
            'filter' => self::visibleFilter($userId),
            'select' => ['ID'],
            'order' => ['ID' => 'DESC'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) ($row['ID'] ?? 0) : 0;
    }

    public static function seenId(int $userId): int
    {
        if ($userId < 1) {
            return 0;
        }

        return (int) \CUserOptions::GetOption('belveb.notify', 'seen', 0, $userId);
    }

    public static function markSeen(int $userId, int $latestId): int
    {
        if ($userId < 1 || $latestId < 0) {
            throw new NotifyException('ids');
        }
        $current = self::seenId($userId);
        $capped = min($latestId, self::latestId($userId));
        if ($capped <= $current) {
            return $current;
        }
        \CUserOptions::SetOption('belveb.notify', 'seen', $capped, false, $userId);

        return $capped;
    }

    /**
     * @param list<int> $messageIds
     */
    public static function markRead(int $userId, array $messageIds): int
    {
        self::requireStorage();
        $ids = self::messageIds($messageIds);
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(RecipientTable::getTableName());
        $now = $helper->forSql((new DateTime())->format('Y-m-d H:i:s'));
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('IS_READ') . " = 'Y', "
            . $helper->quote('READ_AT') . " = '" . $now . "'"
            . ' WHERE ' . $helper->quote('USER_ID') . ' = ' . $userId
            . ' AND ' . $helper->quote('MESSAGE_ID') . ' IN (' . implode(',', $ids) . ')'
            . ' AND ' . $helper->quote('IS_READ') . " = 'N'"
        );
        $updated = $connection->getAffectedRowsCount();
        UnreadCounter::forget($userId);

        return $updated;
    }

    public static function markAllRead(int $userId): int
    {
        self::requireStorage();
        if ($userId < 1) {
            throw new NotifyException('ids');
        }
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(RecipientTable::getTableName());
        $now = $helper->forSql((new DateTime())->format('Y-m-d H:i:s'));
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('IS_READ') . " = 'Y', "
            . $helper->quote('READ_AT') . " = '" . $now . "'"
            . ' WHERE ' . $helper->quote('USER_ID') . ' = ' . $userId
            . ' AND ' . $helper->quote('IS_READ') . " = 'N'"
            . ' AND ' . $helper->quote('IS_HIDDEN') . " = 'N'"
        );
        $updated = $connection->getAffectedRowsCount();
        UnreadCounter::forget($userId);

        return $updated;
    }

    /**
     * @param list<int> $messageIds
     */
    public static function hide(int $userId, array $messageIds): int
    {
        self::requireStorage();
        $ids = self::messageIds($messageIds);
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(RecipientTable::getTableName());
        $now = $helper->forSql((new DateTime())->format('Y-m-d H:i:s'));
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('IS_HIDDEN') . " = 'Y', "
            . $helper->quote('HIDDEN_AT') . " = '" . $now . "'"
            . ' WHERE ' . $helper->quote('USER_ID') . ' = ' . $userId
            . ' AND ' . $helper->quote('MESSAGE_ID') . ' IN (' . implode(',', $ids) . ')'
            . ' AND ' . $helper->quote('IS_HIDDEN') . " = 'N'"
        );
        $updated = $connection->getAffectedRowsCount();
        UnreadCounter::forget($userId);

        return $updated;
    }

    /**
     * @param array{type?: string, audience?: string, sourceType?: string, status?: string, dateFrom?: Date, dateTo?: Date, authorId?: int, createdBy?: int, search?: string} $filter
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function messages(array $filter, int $offset, int $limit, string $order = 'CREATED_AT', string $direction = 'DESC'): array
    {
        self::requireStorage();
        if ($limit < 1 || $limit > 200 || $offset < 0) {
            throw new NotifyException('ids');
        }
        $allowed = ['ID' => true, 'CREATED_AT' => true, 'TYPE' => true];
        if (!isset($allowed[$order])) {
            $order = 'CREATED_AT';
        }
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        $where = self::adminFilter($filter);
        $total = (int) MessageTable::getCount($where);
        $rows = MessageTable::getList([
            'filter' => $where,
            'select' => [
                'ID',
                'TYPE',
                'TITLE',
                'BODY',
                'PAYLOAD',
                'AUDIENCE',
                'AUTHOR_ID',
                'CREATED_BY',
                'CREATED_AT',
                'EXPIRES_AT',
                'SOURCE_TYPE',
                'SOURCE_ID',
                'RECIPIENTS_TOTAL',
                'RECIPIENTS_EXPECTED',
                'STATUS',
                'SENT_AT',
                'ATTEMPTS',
                'ERROR',
            ],
            'order' => [$order => $direction, 'ID' => 'DESC'],
            'limit' => $limit,
            'offset' => $offset,
        ]);
        $items = [];
        while ($row = $rows->fetch()) {
            $payload = $row['PAYLOAD'] ?? [];
            if (!is_array($payload)) {
                $payload = [];
            }
            $items[] = [
                'id' => (int) $row['ID'],
                'type' => (string) $row['TYPE'],
                'title' => (string) ($row['TITLE'] ?? ''),
                'body' => (string) ($row['BODY'] ?? ''),
                'payload' => $payload,
                'audience' => (string) $row['AUDIENCE'],
                'authorId' => self::nullableInt($row['AUTHOR_ID'] ?? null),
                'createdBy' => self::nullableInt($row['CREATED_BY'] ?? null),
                'createdAt' => $row['CREATED_AT'],
                'expiresAt' => $row['EXPIRES_AT'] instanceof DateTime ? $row['EXPIRES_AT'] : null,
                'sourceType' => $row['SOURCE_TYPE'] !== null && $row['SOURCE_TYPE'] !== '' ? (string) $row['SOURCE_TYPE'] : null,
                'sourceId' => $row['SOURCE_ID'] !== null && $row['SOURCE_ID'] !== '' ? (string) $row['SOURCE_ID'] : null,
                'recipients' => (int) ($row['RECIPIENTS_TOTAL'] ?? 0),
                'status' => (string) ($row['STATUS'] ?? MessageTable::STATUS_SENT),
                'expected' => (int) ($row['RECIPIENTS_EXPECTED'] ?? 0),
                'sentAt' => $row['SENT_AT'] instanceof DateTime ? $row['SENT_AT'] : null,
                'attempts' => (int) ($row['ATTEMPTS'] ?? 0),
                'error' => $row['ERROR'] !== null && $row['ERROR'] !== '' ? (string) $row['ERROR'] : null,
            ];
        }

        return ['items' => $items, 'total' => $total];
    }

    public static function message(int $messageId): ?array
    {
        self::requireStorage();
        if ($messageId < 1) {
            return null;
        }
        $row = MessageTable::getList([
            'filter' => ['=ID' => $messageId],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return null;
        }
        $payload = $row['PAYLOAD'] ?? [];
        if (!is_array($payload)) {
            $payload = [];
        }

        return [
            'id' => (int) $row['ID'],
            'type' => (string) $row['TYPE'],
            'title' => (string) ($row['TITLE'] ?? ''),
            'body' => (string) ($row['BODY'] ?? ''),
            'payload' => $payload,
            'authorId' => self::nullableInt($row['AUTHOR_ID'] ?? null),
            'createdBy' => self::nullableInt($row['CREATED_BY'] ?? null),
            'audience' => (string) $row['AUDIENCE'],
            'recipients' => (int) ($row['RECIPIENTS_TOTAL'] ?? 0),
            'sourceType' => $row['SOURCE_TYPE'] !== null && $row['SOURCE_TYPE'] !== '' ? (string) $row['SOURCE_TYPE'] : null,
            'sourceId' => $row['SOURCE_ID'] !== null && $row['SOURCE_ID'] !== '' ? (string) $row['SOURCE_ID'] : null,
            'dedupKey' => $row['DEDUP_KEY'] !== null && $row['DEDUP_KEY'] !== '' ? (string) $row['DEDUP_KEY'] : null,
            'createdAt' => $row['CREATED_AT'],
            'expiresAt' => $row['EXPIRES_AT'] instanceof DateTime ? $row['EXPIRES_AT'] : null,
            'status' => (string) ($row['STATUS'] ?? MessageTable::STATUS_SENT),
            'expected' => (int) ($row['RECIPIENTS_EXPECTED'] ?? 0),
            'sentAt' => $row['SENT_AT'] instanceof DateTime ? $row['SENT_AT'] : null,
            'attempts' => (int) ($row['ATTEMPTS'] ?? 0),
            'error' => $row['ERROR'] !== null && $row['ERROR'] !== '' ? (string) $row['ERROR'] : null,
            'cursor' => (int) ($row['DISPATCH_CURSOR'] ?? 0),
            'audienceUsers' => self::audienceUsers($row['AUDIENCE_USERS'] ?? null),
        ];
    }

    /**
     * @param array{status?: 'all'|'read'|'unread'|'hidden'} $filter
     * @return array{items: list<array{userId:int, name:string, login:string, active:bool, exists:bool, isRead:bool, readAt:?DateTime, isHidden:bool, hiddenAt:?DateTime}>, total:int}
     */
    public static function recipientList(int $messageId, array $filter, int $offset, int $limit): array
    {
        self::requireStorage();
        if ($messageId < 1 || $limit < 1 || $limit > 200 || $offset < 0) {
            throw new NotifyException('ids');
        }
        $where = ['=MESSAGE_ID' => $messageId];
        $status = (string) ($filter['status'] ?? 'all');
        if ($status === 'read') {
            $where['=IS_READ'] = 'Y';
        } elseif ($status === 'unread') {
            $where['=IS_READ'] = 'N';
            $where['=IS_HIDDEN'] = 'N';
        } elseif ($status === 'hidden') {
            $where['=IS_HIDDEN'] = 'Y';
        }
        $total = (int) RecipientTable::getCount($where);
        $rows = RecipientTable::getList([
            'filter' => $where,
            'select' => ['USER_ID', 'IS_READ', 'READ_AT', 'IS_HIDDEN', 'HIDDEN_AT'],
            'order' => ['USER_ID' => 'ASC'],
            'limit' => $limit,
            'offset' => $offset,
        ]);
        $raw = [];
        $userIds = [];
        while ($row = $rows->fetch()) {
            $userId = (int) ($row['USER_ID'] ?? 0);
            if ($userId < 1) {
                continue;
            }
            $userIds[] = $userId;
            $raw[] = $row;
        }
        $users = [];
        if ($userIds !== []) {
            $found = UserTable::getList([
                'filter' => ['@ID' => $userIds],
                'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'ACTIVE'],
            ]);
            while ($user = $found->fetch()) {
                $users[(int) $user['ID']] = $user;
            }
        }
        $items = [];
        foreach ($raw as $row) {
            $userId = (int) $row['USER_ID'];
            $user = $users[$userId] ?? null;
            $exists = is_array($user);
            $name = '';
            $login = '';
            $active = false;
            if ($exists) {
                $name = trim(
                    (string) ($user['LAST_NAME'] ?? '')
                    . ' ' . (string) ($user['NAME'] ?? '')
                    . ' ' . (string) ($user['SECOND_NAME'] ?? '')
                );
                $login = (string) ($user['LOGIN'] ?? '');
                $active = ($user['ACTIVE'] ?? 'N') === 'Y';
            }
            $items[] = [
                'userId' => $userId,
                'name' => $name,
                'login' => $login,
                'active' => $active,
                'exists' => $exists,
                'isRead' => self::isYes($row['IS_READ'] ?? 'N'),
                'readAt' => $row['READ_AT'] instanceof DateTime ? $row['READ_AT'] : null,
                'isHidden' => self::isYes($row['IS_HIDDEN'] ?? 'N'),
                'hiddenAt' => $row['HIDDEN_AT'] instanceof DateTime ? $row['HIDDEN_AT'] : null,
            ];
        }

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @param list<int> $messageIds
     * @return array<int, array{total: int, read: int, hidden: int}>
     */
    public static function stats(array $messageIds): array
    {
        self::requireStorage();
        $ids = [];
        foreach ($messageIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if ($ids === []) {
            return [];
        }
        $rows = RecipientTable::query()
            ->setSelect(['MESSAGE_ID', 'TOTAL', 'READ_CNT', 'HIDDEN_CNT'])
            ->whereIn('MESSAGE_ID', array_values($ids))
            ->registerRuntimeField(new ExpressionField('TOTAL', 'COUNT(*)'))
            ->registerRuntimeField(new ExpressionField('READ_CNT', "SUM(CASE WHEN %s = 'Y' THEN 1 ELSE 0 END)", 'IS_READ'))
            ->registerRuntimeField(new ExpressionField('HIDDEN_CNT', "SUM(CASE WHEN %s = 'Y' THEN 1 ELSE 0 END)", 'IS_HIDDEN'))
            ->setGroup(['MESSAGE_ID'])
            ->exec();
        $stats = [];
        while ($row = $rows->fetch()) {
            $id = (int) ($row['MESSAGE_ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $stats[$id] = [
                'total' => (int) ($row['TOTAL'] ?? 0),
                'read' => (int) ($row['READ_CNT'] ?? 0),
                'hidden' => (int) ($row['HIDDEN_CNT'] ?? 0),
            ];
        }

        return $stats;
    }

    public static function delete(int $messageId): void
    {
        self::requireStorage();
        if ($messageId < 1) {
            return;
        }
        self::deleteRows($messageId);
        UnreadCounter::forgetAll();
    }

    /**
     * @param list<int> $messageIds
     */
    public static function deleteMany(array $messageIds): int
    {
        self::requireStorage();
        $ids = self::messageIds($messageIds);
        $deleted = 0;
        foreach ($ids as $id) {
            if (self::message($id) === null) {
                continue;
            }
            self::deleteRows($id);
            $deleted++;
        }
        if ($deleted > 0) {
            UnreadCounter::forgetAll();
        }

        return $deleted;
    }

    /**
     * @return array<int|string, mixed>
     */
    public static function visibleFilter(int $userId, bool $unreadOnly = false): array
    {
        $filter = [
            '=USER_ID' => $userId,
            '=IS_HIDDEN' => 'N',
            [
                'LOGIC' => 'OR',
                '=MESSAGE.EXPIRES_AT' => null,
                '>MESSAGE.EXPIRES_AT' => new DateTime(),
            ],
        ];
        if ($unreadOnly) {
            $filter['=IS_READ'] = 'N';
        }

        return $filter;
    }

    /**
     * @return array<int|string, mixed>
     */
    private static function listFilter(int $userId, string $state, string $q): array
    {
        if (!in_array($state, ['all', 'unread', 'read'], true)) {
            throw new NotifyException('ids');
        }
        $filter = self::visibleFilter($userId, $state === 'unread');
        if ($state === 'read') {
            $filter['=IS_READ'] = 'Y';
        }
        if ($q !== '') {
            $filter[] = [
                'LOGIC' => 'OR',
                '%MESSAGE.TITLE' => $q,
                '%MESSAGE.BODY' => $q,
            ];
        }

        return $filter;
    }

    /**
     * @return array<string, string>
     */
    private static function listSelect(): array
    {
        return [
            'ID',
            'MESSAGE_ID',
            'IS_READ',
            'READ_AT',
            'CREATED_AT',
            'TYPE' => 'MESSAGE.TYPE',
            'TITLE' => 'MESSAGE.TITLE',
            'BODY' => 'MESSAGE.BODY',
            'PAYLOAD' => 'MESSAGE.PAYLOAD',
            'AUTHOR_ID' => 'MESSAGE.AUTHOR_ID',
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array{id: int, recipientId: int, type: string, isRead: bool, readAt: DateTime|null, createdAt: DateTime, view: array<string, mixed>}>
     */
    private static function items(array $rows): array
    {
        $authorIds = [];
        foreach ($rows as $row) {
            $authorId = (int) ($row['AUTHOR_ID'] ?? 0);
            if ($authorId > 0) {
                $authorIds[] = $authorId;
            }
        }
        $authors = self::authors($authorIds);

        $items = [];
        foreach ($rows as $row) {
            $typeCode = (string) ($row['TYPE'] ?? '');
            $type = TypeRegistry::get($typeCode);
            if ($type === null) {
                continue;
            }
            $createdAt = $row['CREATED_AT'] ?? null;
            if (!$createdAt instanceof DateTime) {
                continue;
            }
            $authorId = (int) ($row['AUTHOR_ID'] ?? 0);
            $payload = $row['PAYLOAD'] ?? [];
            if (!is_array($payload)) {
                $payload = [];
            }
            $items[] = [
                'id' => (int) $row['MESSAGE_ID'],
                'recipientId' => (int) $row['ID'],
                'type' => $typeCode,
                'isRead' => self::isYes($row['IS_READ'] ?? 'N'),
                'readAt' => $row['READ_AT'] instanceof DateTime ? $row['READ_AT'] : null,
                'createdAt' => $createdAt,
                'view' => $type->view([
                    'id' => (int) $row['MESSAGE_ID'],
                    'title' => (string) ($row['TITLE'] ?? ''),
                    'body' => (string) ($row['BODY'] ?? ''),
                    'payload' => $payload,
                    'authorId' => $authorId > 0 ? $authorId : null,
                    'createdAt' => $createdAt,
                ], $authors),
            ];
        }

        return $items;
    }

    /**
     * @return array{type: TypeInterface, payload: array<string, mixed>, body: string, title: string}
     */
    private static function prepared(Draft $draft): array
    {
        self::requireStorage();
        $type = TypeRegistry::get($draft->type);
        if ($type === null) {
            throw new NotifyException('type');
        }
        $payload = $type->normalizePayload($draft->payload);
        $encoded = Json::encode($payload);
        if (!is_string($encoded) || strlen($encoded) > self::MAX_PAYLOAD) {
            throw new NotifyException('payload');
        }
        $body = $type->cleanBody($draft->body);
        if (mb_strlen($body) > self::MAX_BODY) {
            throw new NotifyException('payload');
        }

        return [
            'type' => $type,
            'payload' => $payload,
            'body' => $body,
            'title' => mb_substr($draft->title, 0, 255),
        ];
    }

    private static function deleteRows(int $messageId): void
    {
        $row = MessageTable::getList([
            'filter' => ['=ID' => $messageId],
            'select' => ['STATUS'],
            'limit' => 1,
        ])->fetch();
        $status = is_array($row) ? (string) ($row['STATUS'] ?? '') : '';
        if ($status === MessageTable::STATUS_QUEUED || $status === MessageTable::STATUS_SENDING) {
            Dispatcher::cancel($messageId);
        }
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(RecipientTable::getTableName());
        do {
            $connection->queryExecute(
                'DELETE FROM ' . $table
                . ' WHERE ' . $helper->quote('MESSAGE_ID') . ' = ' . $messageId
                . ' LIMIT 5000'
            );
        } while ($connection->getAffectedRowsCount() > 0);
        MessageTable::delete($messageId);
    }

    /**
     * @param array{type: TypeInterface, payload: array<string, mixed>, body: string, title: string} $prepared
     * @param list<int> $userIds
     */
    private static function sendNow(Draft $draft, array $prepared, ?string $dedupKey, array $userIds): SendResult
    {
        $createdAt = new DateTime();
        $count = count($userIds);
        $stored = self::transaction(function () use ($draft, $prepared, $dedupKey, $userIds, $createdAt, $count) {
            $messageId = self::insertMessage(self::messageFields($draft, $prepared, $dedupKey, $createdAt, [
                'STATUS' => MessageTable::STATUS_SENT,
                'SENT_AT' => $createdAt,
                'RECIPIENTS_TOTAL' => 0,
                'RECIPIENTS_EXPECTED' => $count,
                'AUDIENCE_USERS' => Json::encode($userIds),
                'DISPATCH_CURSOR' => 0,
            ]), $dedupKey);
            $rows = [];
            foreach ($userIds as $userId) {
                $rows[] = [
                    'MESSAGE_ID' => $messageId,
                    'USER_ID' => $userId,
                    'IS_READ' => 'N',
                    'IS_HIDDEN' => 'N',
                    'CREATED_AT' => $createdAt,
                ];
                if (count($rows) === self::RECIPIENT_CHUNK) {
                    self::addRecipients($rows);
                    $rows = [];
                }
            }
            if ($rows !== []) {
                self::addRecipients($rows);
            }
            $updated = MessageTable::update($messageId, ['RECIPIENTS_TOTAL' => $count]);
            if (!$updated->isSuccess()) {
                throw new \RuntimeException(implode('; ', $updated->getErrorMessages()));
            }

            return $messageId;
        }, $dedupKey);
        if ($stored instanceof SendResult) {
            return $stored;
        }
        self::forgetAfterSend($draft->audience, $userIds);

        return new SendResult($stored, $count, false, false, $count);
    }

    /**
     * @param array{type: TypeInterface, payload: array<string, mixed>, body: string, title: string} $prepared
     */
    private static function sendQueued(Draft $draft, array $prepared, ?string $dedupKey, int $expected, ?string $audienceUsers): SendResult
    {
        $createdAt = new DateTime();
        $stored = self::transaction(function () use ($draft, $prepared, $dedupKey, $expected, $audienceUsers, $createdAt) {
            return self::insertMessage(self::messageFields($draft, $prepared, $dedupKey, $createdAt, [
                'STATUS' => MessageTable::STATUS_QUEUED,
                'RECIPIENTS_TOTAL' => 0,
                'RECIPIENTS_EXPECTED' => $expected,
                'AUDIENCE_USERS' => $audienceUsers,
                'DISPATCH_CURSOR' => 0,
            ]), $dedupKey);
        }, $dedupKey);
        if ($stored instanceof SendResult) {
            return $stored;
        }

        return new SendResult($stored, 0, false, true, $expected);
    }

    /**
     * @param array{type: TypeInterface, payload: array<string, mixed>, body: string, title: string} $prepared
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private static function messageFields(Draft $draft, array $prepared, ?string $dedupKey, DateTime $createdAt, array $extra): array
    {
        return array_merge([
            'TYPE' => $prepared['type']->code(),
            'TITLE' => $prepared['title'],
            'BODY' => $prepared['body'],
            'PAYLOAD' => $prepared['payload'],
            'AUTHOR_ID' => $draft->authorId,
            'CREATED_BY' => $draft->createdBy,
            'AUDIENCE' => $draft->audience->code(),
            'SOURCE_TYPE' => $draft->sourceType,
            'SOURCE_ID' => $draft->sourceId,
            'DEDUP_KEY' => $dedupKey,
            'CREATED_AT' => $createdAt,
            'EXPIRES_AT' => $draft->expiresAt,
            'NOTIFY_AUTHOR' => $draft->notifyAuthor,
        ], $extra);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function insertMessage(array $fields, ?string $dedupKey): int
    {
        $result = MessageTable::add($fields);
        if (!$result->isSuccess()) {
            $errors = implode('; ', $result->getErrorMessages());
            if ($dedupKey !== null && self::duplicate($errors)) {
                throw new SqlQueryException($errors);
            }
            throw new \RuntimeException($errors);
        }

        return (int) $result->getId();
    }

    /**
     * @return int|SendResult
     */
    private static function transaction(callable $write, ?string $dedupKey): int|SendResult
    {
        $connection = Application::getConnection();
        $connection->startTransaction();
        try {
            $value = $write();
            $connection->commitTransaction();

            return $value;
        } catch (SqlQueryException $exception) {
            $connection->rollbackTransaction();
            if ($dedupKey !== null && self::duplicate($exception->getMessage())) {
                return self::existingDuplicate($dedupKey);
            }
            throw $exception;
        } catch (\Throwable $exception) {
            $connection->rollbackTransaction();
            throw $exception;
        }
    }

    /**
     * @return list<int>
     */
    private static function audienceUserIds(Draft $draft): array
    {
        $ids = self::explicitUsers($draft->audience->userIds());
        if (!$draft->notifyAuthor && $draft->authorId !== null && $draft->authorId > 0) {
            $ids = array_values(array_filter($ids, static fn (int $id): bool => $id !== $draft->authorId));
        }
        $ids = array_values(array_unique($ids));
        sort($ids);
        if ($ids === []) {
            throw new NotifyException('empty');
        }
        if (count($ids) > self::MAX_RECIPIENTS) {
            throw new NotifyException('too_many');
        }

        return $ids;
    }

    private static function groupExpected(Draft $draft): int
    {
        $groups = $draft->audience->groups();
        if ($groups === []) {
            throw new NotifyException('audience');
        }
        $filter = array_merge(Employees::baseFilter(), [
            '@GROUPS.GROUP.STRING_ID' => $groups,
        ]);
        $row = UserTable::query()
            ->setFilter($filter)
            ->registerRuntimeField(new ExpressionField('CNT', 'COUNT(DISTINCT %s)', 'ID'))
            ->setSelect(['CNT'])
            ->disableDataDoubling()
            ->exec()
            ->fetch();
        $count = (int) ($row['CNT'] ?? 0);
        if (!$draft->notifyAuthor && $draft->authorId !== null && $draft->authorId > 0) {
            $author = UserTable::getList([
                'filter' => array_merge($filter, ['=ID' => $draft->authorId]),
                'select' => ['ID'],
                'limit' => 1,
                'data_doubling' => false,
            ])->fetch();
            if (is_array($author)) {
                $count--;
            }
        }
        if ($count < 1) {
            throw new NotifyException('empty');
        }
        if ($count > self::MAX_RECIPIENTS) {
            throw new NotifyException('too_many');
        }

        return $count;
    }

    /**
     * @return list<int>
     */
    private static function audienceUsers(mixed $raw): array
    {
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        try {
            $decoded = Json::decode($raw);
        } catch (\Throwable) {
            return [];
        }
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
     * @return list<int>
     */
    private static function recipients(Draft $draft): array
    {
        $audience = $draft->audience;
        if ($audience->code() === Audience::USERS) {
            $ids = self::explicitUsers($audience->userIds());
        } else {
            $groups = $audience->groups();
            if ($groups === []) {
                throw new NotifyException('audience');
            }
            $ids = self::groupUsers($groups);
        }
        if (!$draft->notifyAuthor && $draft->authorId !== null && $draft->authorId > 0) {
            $ids = array_values(array_filter($ids, static fn (int $id): bool => $id !== $draft->authorId));
        }
        $ids = array_values(array_unique($ids));
        sort($ids);
        if ($ids === []) {
            throw new NotifyException('empty');
        }
        if (count($ids) > self::MAX_RECIPIENTS) {
            throw new NotifyException('too_many');
        }

        return $ids;
    }

    /**
     * @param list<int|string> $raw
     * @return list<int>
     */
    private static function explicitUsers(array $raw): array
    {
        $ids = [];
        foreach ($raw as $value) {
            if (is_int($value)) {
                $id = $value;
            } elseif (is_string($value) && ctype_digit($value)) {
                $id = (int) $value;
            } else {
                throw new NotifyException('audience');
            }
            if ($id < 1) {
                throw new NotifyException('audience');
            }
            $ids[$id] = $id;
        }
        $ids = array_values($ids);
        if ($ids === [] || count($ids) > self::MAX_USERS) {
            throw new NotifyException('audience');
        }
        $found = [];
        $rows = UserTable::getList([
            'filter' => ['@ID' => $ids, '=ACTIVE' => 'Y'],
            'select' => ['ID'],
        ]);
        while ($row = $rows->fetch()) {
            $found[(int) $row['ID']] = true;
        }
        $missing = [];
        foreach ($ids as $id) {
            if (!isset($found[$id])) {
                $missing[] = (string) $id;
            }
        }
        if ($missing !== []) {
            throw new NotifyException('users', implode(', ', $missing));
        }

        return $ids;
    }

    /**
     * @param list<string> $groups
     * @return list<int>
     */
    private static function groupUsers(array $groups): array
    {
        $ids = [];
        $lastId = 0;
        while (true) {
            $chunk = self::groupUsersAfter($groups, $lastId, self::USER_CHUNK);
            if ($chunk === []) {
                break;
            }
            foreach ($chunk as $id) {
                $ids[] = $id;
                $lastId = $id;
                if (count($ids) > self::MAX_RECIPIENTS) {
                    throw new NotifyException('too_many');
                }
            }
            if (count($chunk) < self::USER_CHUNK) {
                break;
            }
        }

        return $ids;
    }

    /**
     * @param list<string> $groups
     * @return list<int>
     */
    public static function groupUsersAfter(array $groups, int $afterId, int $limit): array
    {
        if ($groups === [] || $limit < 1) {
            return [];
        }
        $filter = array_merge(Employees::baseFilter(), [
            '@GROUPS.GROUP.STRING_ID' => $groups,
        ]);
        if ($afterId > 0) {
            $filter['>ID'] = $afterId;
        }
        $rows = UserTable::getList([
            'filter' => $filter,
            'select' => ['ID'],
            'order' => ['ID' => 'ASC'],
            'limit' => $limit,
            'data_doubling' => false,
        ])->fetchAll();
        $ids = [];
        foreach ($rows as $row) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private static function addRecipients(array $rows): void
    {
        $result = RecipientTable::addMulti($rows, true);
        if (!$result->isSuccess()) {
            throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
        }
    }

    /**
     * @param list<int> $ids
     */
    public static function forgetAfterSend(Audience $audience, array $ids): void
    {
        if ($audience->code() !== Audience::USERS || count($ids) > 200) {
            UnreadCounter::forgetAll();

            return;
        }
        foreach ($ids as $id) {
            UnreadCounter::forget($id);
        }
    }

    /**
     * @param list<int> $messageIds
     * @return list<int>
     */
    private static function messageIds(array $messageIds): array
    {
        $ids = [];
        foreach ($messageIds as $id) {
            if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
                throw new NotifyException('ids');
            }
            $id = (int) $id;
            if ($id < 1) {
                throw new NotifyException('ids');
            }
            $ids[$id] = $id;
        }
        $ids = array_values($ids);
        if ($ids === [] || count($ids) > self::MAX_IDS) {
            throw new NotifyException('ids');
        }

        return $ids;
    }

    /**
     * @param array{type?: string, audience?: string, sourceType?: string, status?: string, dateFrom?: Date, dateTo?: Date, authorId?: int, createdBy?: int, search?: string} $filter
     * @return array<int|string, mixed>
     */
    private static function adminFilter(array $filter): array
    {
        $where = [];
        $status = (string) ($filter['status'] ?? '');
        if ($status !== '' && in_array($status, MessageTable::STATUSES, true)) {
            $where['=STATUS'] = $status;
        }
        if (($filter['type'] ?? '') !== '') {
            $where['=TYPE'] = (string) $filter['type'];
        }
        if (($filter['audience'] ?? '') !== '') {
            $where['=AUDIENCE'] = (string) $filter['audience'];
        }
        if (($filter['sourceType'] ?? '') !== '') {
            $where['=SOURCE_TYPE'] = (string) $filter['sourceType'];
        }
        if (isset($filter['authorId'])) {
            $where['=AUTHOR_ID'] = (int) $filter['authorId'];
        }
        if (isset($filter['createdBy'])) {
            $where['=CREATED_BY'] = (int) $filter['createdBy'];
        }
        $search = trim((string) ($filter['search'] ?? ''));
        if ($search !== '') {
            $where['%TITLE'] = $search;
        }
        $from = $filter['dateFrom'] ?? null;
        if ($from instanceof Date) {
            $where['>=CREATED_AT'] = new DateTime($from->format('Y-m-d') . ' 00:00:00', 'Y-m-d H:i:s');
        }
        $to = $filter['dateTo'] ?? null;
        if ($to instanceof Date) {
            $where['<=CREATED_AT'] = new DateTime($to->format('Y-m-d') . ' 23:59:59', 'Y-m-d H:i:s');
        }

        return $where;
    }

    /**
     * @param list<int> $ids
     * @return array<int, array{id: int, name: string, avatar: array<string, mixed>}>
     */
    private static function authors(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $rows = UserTable::getList([
            'filter' => ['@ID' => $ids],
            'select' => Avatar::select(),
        ])->fetchAll();
        $views = [];
        foreach (Avatar::viewMany($rows, 40) as $view) {
            $views[$view['id']] = $view;
        }
        $authors = [];
        foreach ($rows as $row) {
            $id = (int) $row['ID'];
            $name = self::personName($row);
            $authors[$id] = [
                'id' => $id,
                'name' => $name,
                'avatar' => $views[$id] ?? Avatar::unnamed($id, $name, 40),
            ];
        }

        return $authors;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function personName(array $row): string
    {
        $name = trim((string) ($row['LAST_NAME'] ?? '') . ' ' . (string) ($row['NAME'] ?? ''));
        if ($name === '') {
            return (string) ($row['LOGIN'] ?? '');
        }

        return $name;
    }

    private static function existingDuplicate(string $key): SendResult
    {
        for ($i = 0; $i < 5; $i++) {
            $id = self::messageByDedup($key);
            if ($id !== null && $id > 0) {
                return new SendResult($id, 0, true);
            }
            usleep(50000);
        }

        throw new \RuntimeException('Duplicate notification was not readable');
    }

    private static function messageByDedup(string $key): ?int
    {
        $row = MessageTable::getList([
            'filter' => ['=DEDUP_KEY' => $key],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return null;
        }

        return (int) $row['ID'];
    }

    private static function dedupKey(?string $key): ?string
    {
        if ($key === null) {
            return null;
        }
        $key = trim($key);
        if ($key === '') {
            return null;
        }
        if (mb_strlen($key) > 191) {
            throw new NotifyException('payload');
        }

        return $key;
    }

    private static function duplicate(string $message): bool
    {
        return str_contains($message, 'ux_belveb_notify_dedup')
            || str_contains($message, '1062')
            || str_contains($message, 'Duplicate');
    }

    private static function isYes(mixed $value): bool
    {
        return $value === true || $value === 'Y' || $value === 1 || $value === '1';
    }

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
