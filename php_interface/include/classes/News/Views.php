<?php

namespace Belveb\News;

use Bitrix\Main\Application;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\Type\Date;

/**
 * The iblock counter is the number shown on a card.
 * This table only answers which news were opened most often during the last days.
 */
final class Views
{
    public const DAYS = 14;

    public static function tableReady(): bool
    {
        $connection = Application::getConnection();

        return $connection->isTableExists(ViewTable::getTableName());
    }

    public static function ensureTable(): void
    {
        $connection = Application::getConnection();
        $table = ViewTable::getTableName();
        if (!$connection->isTableExists($table)) {
            ViewTable::getEntity()->createDbTable();
        }
        $helper = $connection->getSqlHelper();
        $quoted = $helper->quote($table);
        $indexes = $connection->query('SHOW INDEX FROM ' . $quoted . " WHERE Key_name = 'ux_belveb_news_view'")->fetch();
        if (!is_array($indexes)) {
            $connection->queryExecute(
                'CREATE UNIQUE INDEX ' . $helper->quote('ux_belveb_news_view')
                . ' ON ' . $quoted
                . ' (' . $helper->quote('ELEMENT_ID') . ', ' . $helper->quote('VIEW_DATE') . ')'
            );
        }
    }

    /**
     * Counts one opening. The same visitor is counted once per element in the session,
     * the same way CIBlockElement::CounterInc counts the total.
     */
    public static function record(int $elementId): void
    {
        if ($elementId <= 0 || !self::tableReady()) {
            return;
        }
        if (!isset($_SESSION['BELVEB_NEWS_VIEW']) || !is_array($_SESSION['BELVEB_NEWS_VIEW'])) {
            $_SESSION['BELVEB_NEWS_VIEW'] = [];
        }
        if (in_array($elementId, $_SESSION['BELVEB_NEWS_VIEW'], true)) {
            return;
        }

        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(ViewTable::getTableName());
        $day = $helper->forSql((new Date())->format('Y-m-d'));
        $connection->queryExecute(
            'INSERT INTO ' . $table
            . ' (' . $helper->quote('ELEMENT_ID') . ', ' . $helper->quote('VIEW_DATE') . ', ' . $helper->quote('CNT') . ')'
            . ' VALUES (' . $elementId . ", '" . $day . "', 1)"
            . ' ON DUPLICATE KEY UPDATE ' . $helper->quote('CNT') . ' = ' . $helper->quote('CNT') . ' + 1'
        );
        $_SESSION['BELVEB_NEWS_VIEW'][] = $elementId;
    }

    /**
     * @return list<int>
     */
    public static function popularIds(int $limit = 5): array
    {
        if ($limit <= 0 || !self::tableReady()) {
            return [];
        }

        $from = new Date();
        $from->add('-' . (self::DAYS - 1) . ' days');
        $rows = ViewTable::query()
            ->setSelect(['ELEMENT_ID', 'HITS'])
            ->registerRuntimeField(new ExpressionField('HITS', 'SUM(%s)', 'CNT'))
            ->where('VIEW_DATE', '>=', $from)
            ->setGroup(['ELEMENT_ID'])
            ->setOrder(['HITS' => 'DESC', 'ELEMENT_ID' => 'DESC'])
            ->setLimit($limit)
            ->exec();

        $scores = [];
        while ($row = $rows->fetch()) {
            $id = (int) ($row['ELEMENT_ID'] ?? 0);
            if ($id > 0) {
                $scores[$id] = (int) ($row['HITS'] ?? 0);
            }
        }
        foreach (Reactions::windowPoints($from) as $id => $points) {
            $scores[$id] = ($scores[$id] ?? 0) + $points;
        }
        arsort($scores);

        return array_slice(array_map('intval', array_keys($scores)), 0, $limit);
    }
}
