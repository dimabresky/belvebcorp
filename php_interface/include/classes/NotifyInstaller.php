<?php

namespace Belveb;

use Belveb\Notify\MessageTable;
use Belveb\Notify\RecipientTable;
use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Data\DataManager;

Loc::loadMessages(__FILE__);

/**
 * Creates notification tables, indexes and the cleanup and dispatch agents.
 * A second run keeps existing rows.
 */
final class NotifyInstaller
{
    /**
     * @return array{created: list<string>}
     */
    public function install(): array
    {
        $created = [];
        $created = array_merge($created, $this->ensureTable(MessageTable::class, [
            'ux_belveb_notify_dedup' => ['unique' => true, 'columns' => ['DEDUP_KEY']],
            'ix_belveb_notify_created' => ['unique' => false, 'columns' => ['CREATED_AT']],
            'ix_belveb_notify_source' => ['unique' => false, 'columns' => ['SOURCE_TYPE', 'SOURCE_ID']],
            'ix_belveb_notify_type' => ['unique' => false, 'columns' => ['TYPE', 'CREATED_AT']],
        ]));
        $created = array_merge($created, $this->ensurePayloadText());
        $created = array_merge($created, $this->ensureDispatchColumns());
        $created = array_merge($created, $this->ensureTable(MessageTable::class, [
            'ix_belveb_notify_queue' => ['unique' => false, 'columns' => ['STATUS', 'ID']],
        ]));
        $created = array_merge($created, $this->ensureTable(RecipientTable::class, [
            'ux_belveb_notify_rcpt' => ['unique' => true, 'columns' => ['MESSAGE_ID', 'USER_ID']],
            'ix_belveb_notify_rcpt_list' => ['unique' => false, 'columns' => ['USER_ID', 'IS_HIDDEN', 'ID']],
            'ix_belveb_notify_rcpt_unread' => ['unique' => false, 'columns' => ['USER_ID', 'IS_READ', 'IS_HIDDEN']],
            'ix_belveb_notify_rcpt_msg' => ['unique' => false, 'columns' => ['MESSAGE_ID', 'IS_READ', 'IS_HIDDEN']],
        ]));
        $cleanupAt = (new \DateTime('tomorrow 03:30:00'))->format('d.m.Y H:i:s');
        if ($this->ensureAgent('\\Belveb\\Notify\\CleanupAgent::run();', 86400, $cleanupAt)) {
            $created[] = 'agent:cleanup';
        }
        $dispatchAt = (new \DateTime('+1 minute'))->format('d.m.Y H:i:s');
        if ($this->ensureAgent('\\Belveb\\Notify\\DispatchAgent::run();', 60, $dispatchAt)) {
            $created[] = 'agent:dispatch';
        }

        return ['created' => $created];
    }

    public static function tableReady(): bool
    {
        $connection = Application::getConnection();

        return $connection->isTableExists(MessageTable::getTableName())
            && $connection->isTableExists(RecipientTable::getTableName());
    }

    /**
     * @param class-string<DataManager> $class
     * @param array<string, array{unique: bool, columns: list<string>}> $indexes
     * @return list<string>
     */
    private function ensureTable(string $class, array $indexes): array
    {
        $created = [];
        $connection = Application::getConnection();
        $table = $class::getTableName();
        if (!$connection->isTableExists($table)) {
            $class::getEntity()->createDbTable();
            $created[] = 'table:' . $table;
        }

        $helper = $connection->getSqlHelper();
        $quoted = $helper->quote($table);
        foreach ($indexes as $name => $index) {
            $found = $connection->query(
                'SHOW INDEX FROM ' . $quoted . " WHERE Key_name = '" . $helper->forSql($name) . "'"
            )->fetch();
            if (is_array($found)) {
                continue;
            }
            $columns = [];
            foreach ($index['columns'] as $column) {
                $columns[] = $helper->quote($column);
            }
            $unique = $index['unique'] ? 'UNIQUE ' : '';
            $connection->queryExecute(
                'CREATE ' . $unique . 'INDEX ' . $helper->quote($name)
                . ' ON ' . $quoted
                . ' (' . implode(', ', $columns) . ')'
            );
            $created[] = 'index:' . $name;
        }

        return $created;
    }

    /**
     * ArrayField is created as varchar(255). Payload needs TEXT.
     *
     * @return list<string>
     */
    private function ensurePayloadText(): array
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $row = $connection->query('SHOW COLUMNS FROM ' . $table . " LIKE 'PAYLOAD'")->fetch();
        if (!is_array($row)) {
            return [];
        }
        $type = strtolower((string) ($row['Type'] ?? ''));
        if (str_contains($type, 'text')) {
            return [];
        }
        $connection->queryExecute('ALTER TABLE ' . $table . ' MODIFY ' . $helper->quote('PAYLOAD') . ' TEXT');

        return ['column:PAYLOAD'];
    }

    /**
     * Columns added after the first install. createDbTable already has them on a new table.
     *
     * @return list<string>
     */
    private function ensureDispatchColumns(): array
    {
        $created = [];
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(MessageTable::getTableName());
        $columns = [
            'STATUS' => "VARCHAR(16) NOT NULL DEFAULT 'sent'",
            'AUDIENCE_USERS' => 'TEXT NULL',
            'RECIPIENTS_EXPECTED' => 'INT NOT NULL DEFAULT 0',
            'DISPATCH_CURSOR' => 'INT NOT NULL DEFAULT 0',
            'ATTEMPTS' => 'INT NOT NULL DEFAULT 0',
            'LOCK_TOKEN' => 'VARCHAR(32) NULL',
            'LOCKED_UNTIL' => 'DATETIME NULL',
            'SENT_AT' => 'DATETIME NULL',
            'ERROR' => 'TEXT NULL',
            'NOTIFY_AUTHOR' => "CHAR(1) NOT NULL DEFAULT 'N'",
        ];
        foreach ($columns as $name => $ddl) {
            if ($this->column($table, $name) !== null) {
                continue;
            }
            $connection->queryExecute(
                'ALTER TABLE ' . $table . ' ADD COLUMN ' . $helper->quote($name) . ' ' . $ddl
            );
            $created[] = 'column:' . $name;
        }
        foreach (['AUDIENCE_USERS', 'ERROR'] as $name) {
            $row = $this->column($table, $name);
            if ($row === null) {
                continue;
            }
            $type = strtolower((string) ($row['Type'] ?? ''));
            if (str_contains($type, 'text')) {
                continue;
            }
            $connection->queryExecute(
                'ALTER TABLE ' . $table . ' MODIFY ' . $helper->quote($name) . ' TEXT NULL'
            );
            $created[] = 'column:' . $name;
        }
        $connection->queryExecute(
            'UPDATE ' . $table
            . ' SET ' . $helper->quote('SENT_AT') . ' = ' . $helper->quote('CREATED_AT')
            . ', ' . $helper->quote('RECIPIENTS_EXPECTED') . ' = ' . $helper->quote('RECIPIENTS_TOTAL')
            . ' WHERE ' . $helper->quote('STATUS') . " = 'sent'"
            . ' AND ' . $helper->quote('SENT_AT') . ' IS NULL'
        );

        return $created;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function column(string $quotedTable, string $name): ?array
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $row = $connection->query(
            'SHOW COLUMNS FROM ' . $quotedTable . " LIKE '" . $helper->forSql($name) . "'"
        )->fetch();

        return is_array($row) ? $row : null;
    }

    private function ensureAgent(string $call, int $interval, string $firstRun): bool
    {
        $found = \CAgent::GetList(['ID' => 'ASC'], ['NAME' => $call])->Fetch();
        if (is_array($found)) {
            return false;
        }
        \CAgent::AddAgent($call, '', 'N', $interval, '', 'Y', $firstRun);

        return true;
    }
}
