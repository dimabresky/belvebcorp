<?php

namespace Belveb\Notify;

use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;

Loc::loadMessages(__FILE__);

final class CleanupAgent
{
    private const CALL = '\\Belveb\\Notify\\CleanupAgent::run();';

    public static function run(): string
    {
        try {
            if (!\Belveb\NotifyInstaller::tableReady()) {
                return self::CALL;
            }
            $boundary = new DateTime();
            $boundary->add('-' . Retention::days() . ' days');
            $started = time();
            $deleted = false;
            $connection = Application::getConnection();
            $helper = $connection->getSqlHelper();
            $messages = $helper->quote(MessageTable::getTableName());
            $recipients = $helper->quote(RecipientTable::getTableName());
            while ((time() - $started) < 20) {
                $ids = self::expiredIds($boundary);
                if ($ids === []) {
                    break;
                }
                $in = implode(',', $ids);
                do {
                    $connection->queryExecute(
                        'DELETE FROM ' . $recipients
                        . ' WHERE ' . $helper->quote('MESSAGE_ID') . ' IN (' . $in . ')'
                        . ' LIMIT 5000'
                    );
                } while ($connection->getAffectedRowsCount() > 0);
                $connection->queryExecute(
                    'DELETE FROM ' . $messages
                    . ' WHERE ' . $helper->quote('ID') . ' IN (' . $in . ')'
                );
                $deleted = true;
            }
            if ($deleted) {
                UnreadCounter::forgetAll();
            }
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.notify');
        }

        return self::CALL;
    }

    /**
     * @return list<int>
     */
    private static function expiredIds(DateTime $boundary): array
    {
        $ids = [];
        $rows = MessageTable::getList([
            'filter' => [
                '<CREATED_AT' => $boundary,
                '!@STATUS' => [MessageTable::STATUS_QUEUED, MessageTable::STATUS_SENDING],
            ],
            'select' => ['ID'],
            'order' => ['CREATED_AT' => 'ASC', 'ID' => 'ASC'],
            'limit' => 500,
        ]);
        while ($row = $rows->fetch()) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
