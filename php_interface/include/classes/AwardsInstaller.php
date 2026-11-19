<?php

namespace Belveb;

use Belveb\Awards\AwardTable;
use Bitrix\Main\Application;

/**
 * Creates the awards table and its indexes. A second run keeps existing rows.
 */
final class AwardsInstaller
{
    /**
     * @return array{created: list<string>}
     */
    public function install(): array
    {
        return ['created' => $this->ensureTable([
            'ix_belveb_award_public' => ['unique' => false, 'columns' => ['TYPE_ID', 'STATUS', 'AWARDED_AT']],
            'ix_belveb_award_user' => ['unique' => false, 'columns' => ['USER_ID', 'STATUS', 'AWARD_YEAR']],
            'ix_belveb_award_batch' => ['unique' => false, 'columns' => ['BATCH_ID']],
            'ux_belveb_award_once' => ['unique' => true, 'columns' => ['USER_ID', 'TYPE_ID', 'AWARDED_AT']],
        ])];
    }

    public static function tableReady(): bool
    {
        return Application::getConnection()->isTableExists(AwardTable::getTableName());
    }

    /**
     * @param array<string, array{unique: bool, columns: list<string>}> $indexes
     * @return list<string>
     */
    private function ensureTable(array $indexes): array
    {
        $created = [];
        $connection = Application::getConnection();
        $table = AwardTable::getTableName();
        if (!$connection->isTableExists($table)) {
            AwardTable::getEntity()->createDbTable();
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
}
