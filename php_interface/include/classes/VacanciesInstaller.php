<?php

namespace Belveb;

use Belveb\Vacancies\ApplicationTable;
use Bitrix\Main\Application;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the applications table, the HR group and the mail event. A second run keeps existing rows.
 */
final class VacanciesInstaller
{
    public const GROUP_CODE = 'editor_career';

    public const MAIL_EVENT = 'BELVEB_VACANCY_APPLICATION';

    private static bool $groupResolved = false;

    private static ?int $groupId = null;

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{created: list<string>}
     */
    public function install(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $created = $this->ensureTable([
            'ux_belveb_vacancy_app_once' => ['unique' => true, 'columns' => ['VACANCY_ID', 'USER_ID']],
            'ix_belveb_vacancy_app_user' => ['unique' => false, 'columns' => ['USER_ID', 'CREATED_AT']],
            'ix_belveb_vacancy_app_list' => ['unique' => false, 'columns' => ['STATUS', 'CREATED_AT']],
            'ix_belveb_vacancy_app_resp' => ['unique' => false, 'columns' => ['RESPONSIBLE_ID', 'CREATED_AT']],
        ]);
        $this->ensureGroup($created);
        $this->ensureMail($created);

        return ['created' => $created];
    }

    public static function tableReady(): bool
    {
        return Application::getConnection()->isTableExists(ApplicationTable::getTableName());
    }

    public static function groupId(): ?int
    {
        if (self::$groupResolved) {
            return self::$groupId;
        }
        self::$groupResolved = true;
        $row = GroupTable::getList([
            'filter' => ['=STRING_ID' => self::GROUP_CODE],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        self::$groupId = is_array($row) && (int) $row['ID'] > 0 ? (int) $row['ID'] : null;

        return self::$groupId;
    }

    /**
     * @param array<string, array{unique: bool, columns: list<string>}> $indexes
     * @return list<string>
     */
    private function ensureTable(array $indexes): array
    {
        $created = [];
        $connection = Application::getConnection();
        $table = ApplicationTable::getTableName();
        if (!$connection->isTableExists($table)) {
            ApplicationTable::getEntity()->createDbTable();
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
     * @param list<string> $created
     */
    private function ensureGroup(array &$created): void
    {
        if (self::groupId() !== null) {
            return;
        }
        $group = new \CGroup();
        $id = (int) $group->Add([
            'ACTIVE' => 'Y',
            'C_SORT' => 300,
            'NAME' => $this->phrase('BELVEB_VACANCIES_GROUP_NAME'),
            'STRING_ID' => self::GROUP_CODE,
            'DESCRIPTION' => $this->phrase('BELVEB_VACANCIES_GROUP_DESCRIPTION'),
        ]);
        if ($id < 1) {
            throw new RuntimeException('Group was not created. ' . $group->LAST_ERROR);
        }
        self::$groupResolved = true;
        self::$groupId = $id;
        $created[] = 'group:' . self::GROUP_CODE;
    }

    /**
     * @param list<string> $created
     */
    private function ensureMail(array &$created): void
    {
        $typeResult = \CEventType::GetList([
            'TYPE_ID' => self::MAIL_EVENT,
            'LID' => 'ru',
        ]);
        $type = is_object($typeResult) ? $typeResult->Fetch() : false;
        $description = $this->phrase('BELVEB_VACANCIES_MAIL_TYPE_DESCRIPTION');
        if (!is_array($type)) {
            $added = \CEventType::Add([
                'LID' => 'ru',
                'EVENT_NAME' => self::MAIL_EVENT,
                'NAME' => $this->phrase('BELVEB_VACANCIES_MAIL_TYPE_NAME'),
                'DESCRIPTION' => $description,
                'EVENT_TYPE' => 'email',
            ]);
            if (!$added) {
                throw new RuntimeException('Mail event type was not created. ' . $this->lastError());
            }
            $created[] = 'event_type:' . self::MAIL_EVENT;
        } elseif (!str_contains((string) ($type['DESCRIPTION'] ?? ''), '#APPLICANT_NAME#')) {
            // The first template used other placeholders. Rewrite it once; a later edit is kept.
            \CEventType::Update(
                ['ID' => (int) ($type['ID'] ?? 0)],
                ['DESCRIPTION' => $description]
            );
        }

        $by = 'id';
        $order = 'desc';
        $existingResult = \CEventMessage::GetList($by, $order, ['TYPE_ID' => self::MAIL_EVENT]);
        $existing = is_object($existingResult) ? $existingResult->Fetch() : false;
        $subject = $this->phrase('BELVEB_VACANCIES_MAIL_SUBJECT');
        $body = $this->phrase('BELVEB_VACANCIES_MAIL_BODY');
        if (is_array($existing)) {
            if (!str_contains((string) ($existing['MESSAGE'] ?? ''), '#APPLICANT_NAME#')) {
                $message = new \CEventMessage();
                $updated = $message->Update((int) $existing['ID'], [
                    'SUBJECT' => $subject,
                    'MESSAGE' => $body,
                    'BODY_TYPE' => 'html',
                    'EMAIL_TO' => '#EMAIL_TO#',
                    'BCC' => '',
                ]);
                if (!$updated) {
                    throw new RuntimeException('Mail template was not updated. ' . $this->lastError());
                }
            }

            return;
        }
        $message = new \CEventMessage();
        $added = $message->Add([
            'ACTIVE' => 'Y',
            'EVENT_NAME' => self::MAIL_EVENT,
            'LID' => $this->sites(),
            'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#',
            'EMAIL_TO' => '#EMAIL_TO#',
            'SUBJECT' => $subject,
            'MESSAGE' => $body,
            'BODY_TYPE' => 'html',
        ]);
        if (!$added) {
            throw new RuntimeException('Mail template was not created. ' . $this->lastError());
        }
        $created[] = 'event_message:' . self::MAIL_EVENT;
    }

    /**
     * @return list<string>
     */
    private function sites(): array
    {
        $sites = [];
        $by = 'SORT';
        $order = 'ASC';
        $result = \CSite::GetList($by, $order, ['ACTIVE' => 'Y']);
        while ($site = $result->Fetch()) {
            if (!empty($site['LID'])) {
                $sites[] = (string) $site['LID'];
            }
        }
        if ($sites === []) {
            throw new RuntimeException('No active site for the vacancy mail template');
        }

        return $sites;
    }

    private function phrase(string $code): string
    {
        $message = Loc::getMessage($code);
        if (!is_string($message) || $message === '') {
            throw new RuntimeException('Missing phrase ' . $code);
        }

        return $message;
    }

    private function lastError(): string
    {
        global $APPLICATION;
        $exception = is_object($APPLICATION) ? $APPLICATION->GetException() : null;

        return is_object($exception) ? (string) $exception->GetString() : '';
    }
}
