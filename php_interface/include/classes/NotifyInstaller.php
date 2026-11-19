<?php

namespace Belveb;

use Belveb\Notify\CleanupAgent;
use Belveb\Notify\MessageTable;
use Belveb\Notify\RecipientTable;
use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Data\DataManager;

Loc::loadMessages(__FILE__);

/**
 * Creates notification tables, indexes and the cleanup agent.
 * A second run keeps existing rows.
 */
final class NotifyInstaller
{
    private const AGENT = '\\Belveb\\Notify\\CleanupAgent::run();';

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
        $created = array_merge($created, $this->ensureTable(RecipientTable::class, [
            'ux_belveb_notify_rcpt' => ['unique' => true, 'columns' => ['MESSAGE_ID', 'USER_ID']],
            'ix_belveb_notify_rcpt_list' => ['unique' => false, 'columns' => ['USER_ID', 'IS_HIDDEN', 'ID']],
            'ix_belveb_notify_rcpt_unread' => ['unique' => false, 'columns' => ['USER_ID', 'IS_READ', 'IS_HIDDEN']],
            'ix_belveb_notify_rcpt_msg' => ['unique' => false, 'columns' => ['MESSAGE_ID', 'IS_READ', 'IS_HIDDEN']],
        ]));
        if ($this->ensureAgent()) {
            $created[] = 'agent';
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

    private function ensureAgent(): bool
    {
        $found = \CAgent::GetList(['ID' => 'ASC'], ['NAME' => self::AGENT])->Fetch();
        if (is_array($found)) {
            return false;
        }

        $next = (new \DateTime('tomorrow 03:30:00'))->format('d.m.Y H:i:s');
        \CAgent::AddAgent(self::AGENT, '', 'N', 86400, '', 'Y', $next);

        return true;
    }
}
