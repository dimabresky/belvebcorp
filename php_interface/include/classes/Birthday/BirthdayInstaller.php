<?php

namespace Belveb\Birthday;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Application;
use Bitrix\Main\DB\Connection;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Creates the congratulations highload, its fields and indexes.
 * A second run only clears the required flag on the message and the sticker.
 */
final class BirthdayInstaller
{
    private const BLOCK = 'BelvebBirthdayCongrat';

    /**
     * @return array{id: int, created: list<string>}
     */
    public function install(): array
    {
        if (!Loader::includeModule('highloadblock')) {
            throw new RuntimeException('Module highloadblock is required');
        }

        $created = [];
        $block = $this->ensureBlock();
        if ($block['created']) {
            $created[] = 'block';
        }
        foreach ($this->fields() as $field) {
            $added = $this->ensureField($block['id'], $field);
            if ($added) {
                $created[] = $field['FIELD_NAME'];
            }
        }
        foreach ($this->ensureIndexes() as $name) {
            $created[] = $name;
        }

        return ['id' => $block['id'], 'created' => $created];
    }

    /**
     * @return array{id: int, created: bool}
     */
    private function ensureBlock(): array
    {
        $table = CongratTable::getTableName();
        $found = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => $table],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        if (is_array($found)) {
            $id = (int) $found['ID'];
            if ($id <= 0) {
                throw new RuntimeException(self::BLOCK . ' has no id');
            }

            return ['id' => $id, 'created' => false];
        }

        $result = HighloadBlockTable::add([
            'NAME' => self::BLOCK,
            'TABLE_NAME' => $table,
        ]);
        if (!$result->isSuccess()) {
            throw new RuntimeException(self::BLOCK . ' was not created. ' . implode('; ', $result->getErrorMessages()));
        }

        $id = (int) $result->getId();
        if ($id <= 0) {
            throw new RuntimeException(self::BLOCK . ' has no id');
        }

        return ['id' => $id, 'created' => true];
    }

    /**
     * @param array<string, mixed> $field
     */
    private function ensureField(int $blockId, array $field): bool
    {
        $entityId = 'HLBLOCK_' . $blockId;
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $field['FIELD_NAME'],
        ])->Fetch();
        if (is_array($found)) {
            $wanted = (string) ($field['MANDATORY'] ?? 'N');
            if ((string) ($found['MANDATORY'] ?? 'N') === $wanted) {
                return false;
            }
            $updated = $userField->Update((int) $found['ID'], ['MANDATORY' => $wanted]);
            if (!$updated) {
                throw new RuntimeException($field['FIELD_NAME'] . ' was not updated. ' . $this->lastError());
            }

            return true;
        }

        $field['ENTITY_ID'] = $entityId;
        $field['SHOW_IN_LIST'] = 'Y';
        $added = $userField->Add($field);
        if (!$added) {
            throw new RuntimeException($field['FIELD_NAME'] . ' was not created. ' . $this->lastError());
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private function ensureIndexes(): array
    {
        $table = CongratTable::getTableName();
        $present = $this->indexNames($table);
        $connection = Application::getConnection();
        $created = [];
        $plan = [
            'ux_belveb_bday_congrat' => [
                ['UF_TO_USER', 'UF_CELEBRATED', 'UF_FROM_USER'],
                null,
                Connection::INDEX_UNIQUE,
            ],
            'ix_belveb_bday_congrat_from' => [
                ['UF_FROM_USER', 'UF_CELEBRATED'],
                null,
                null,
            ],
            'ix_belveb_bday_congrat_notify' => [
                ['UF_NOTIFY_STATUS'],
                ['UF_NOTIFY_STATUS' => 16],
                null,
            ],
        ];
        foreach ($plan as $name => $index) {
            if (isset($present[$name])) {
                continue;
            }
            $connection->createIndex($table, $name, $index[0], $index[1], $index[2]);
            $created[] = $name;
        }

        return $created;
    }

    /**
     * @return array<string, true>
     */
    private function indexNames(string $table): array
    {
        $names = [];
        $result = Application::getConnection()->query('SHOW INDEX FROM `' . $table . '`');
        while ($row = $result->fetch()) {
            $names[(string) ($row['Key_name'] ?? '')] = true;
        }

        return $names;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fields(): array
    {
        return [
            $this->userField('UF_FROM_USER', 'integer', 'BELVEB_BIRTHDAY_UF_FROM_USER', true, 100, $this->integerSettings()),
            $this->userField('UF_TO_USER', 'integer', 'BELVEB_BIRTHDAY_UF_TO_USER', true, 200, $this->integerSettings()),
            $this->userField('UF_CELEBRATED', 'date', 'BELVEB_BIRTHDAY_UF_CELEBRATED', true, 300, $this->daySettings()),
            $this->userField('UF_MESSAGE', 'string', 'BELVEB_BIRTHDAY_UF_MESSAGE', false, 400, $this->messageSettings()),
            $this->userField('UF_STICKER', 'string', 'BELVEB_BIRTHDAY_UF_STICKER', false, 500, $this->stringSettings(32, 60)),
            $this->userField('UF_PRESET', 'string', 'BELVEB_BIRTHDAY_UF_PRESET', false, 600, $this->stringSettings(32, 60)),
            $this->userField('UF_CREATED', 'datetime', 'BELVEB_BIRTHDAY_UF_CREATED', true, 700, $this->dateSettings()),
            $this->userField('UF_NOTIFY_STATUS', 'string', 'BELVEB_BIRTHDAY_UF_NOTIFY_STATUS', true, 800, $this->stringSettings(16, 16, 'pending')),
            $this->userField('UF_NOTIFIED_AT', 'datetime', 'BELVEB_BIRTHDAY_UF_NOTIFIED_AT', false, 900, $this->dateSettings()),
        ];
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private function userField(string $name, string $type, string $labelCode, bool $required, int $sort, array $settings): array
    {
        $labels = ['ru' => $this->phrase($labelCode)];

        return [
            'FIELD_NAME' => $name,
            'USER_TYPE_ID' => $type,
            'XML_ID' => $name,
            'SORT' => $sort,
            'MULTIPLE' => 'N',
            'MANDATORY' => $required ? 'Y' : 'N',
            'SHOW_FILTER' => 'N',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => $settings,
            'EDIT_FORM_LABEL' => $labels,
            'LIST_COLUMN_LABEL' => $labels,
            'LIST_FILTER_LABEL' => $labels,
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function integerSettings(): array
    {
        return [
            'DEFAULT_VALUE' => '',
            'SIZE' => 20,
            'MIN_VALUE' => 0,
            'MAX_VALUE' => 0,
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function stringSettings(int $max, int $size, string $default = ''): array
    {
        return [
            'DEFAULT_VALUE' => $default,
            'SIZE' => $size,
            'ROWS' => 1,
            'MIN_LENGTH' => 0,
            'MAX_LENGTH' => $max,
            'REGEXP' => '',
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function messageSettings(): array
    {
        return [
            'DEFAULT_VALUE' => '',
            'SIZE' => 60,
            'ROWS' => 5,
            'MIN_LENGTH' => 0,
            'MAX_LENGTH' => 2500,
            'REGEXP' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function daySettings(): array
    {
        return [
            'DEFAULT_VALUE' => [
                'TYPE' => 'NONE',
                'VALUE' => '',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dateSettings(): array
    {
        return [
            'DEFAULT_VALUE' => [
                'TYPE' => 'NONE',
                'VALUE' => '',
            ],
            'USE_SECOND' => 'Y',
            'USE_TIMEZONE' => 'N',
        ];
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
        $error = is_object($exception) ? (string) $exception->GetString() : '';
        if (is_object($APPLICATION)) {
            $APPLICATION->ResetException();
        }

        return $error;
    }
}
