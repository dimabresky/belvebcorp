<?php

namespace Belveb\Welcome;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Application;
use Bitrix\Main\DB\Connection;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Creates the welcome highload and the user fields a card needs.
 * A second run leaves existing fields and rows as they are.
 */
final class WelcomeInstaller
{
    private const BLOCK = 'BelvebWelcome';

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
            if ($this->ensureField('HLBLOCK_' . $block['id'], $field)) {
                $created[] = $field['FIELD_NAME'];
            }
        }
        foreach ($this->ensureIndexes() as $name) {
            $created[] = $name;
        }
        foreach ($this->userFields() as $field) {
            if ($this->ensureField('USER', $field)) {
                $created[] = $field['FIELD_NAME'];
            }
        }

        return ['id' => $block['id'], 'created' => $created];
    }

    /**
     * @return array{id: int, created: bool}
     */
    private function ensureBlock(): array
    {
        $table = WelcomeTable::getTableName();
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
    private function ensureField(string $entityId, array $field): bool
    {
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $field['FIELD_NAME'],
        ])->Fetch();
        if (is_array($found)) {
            return false;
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
        $table = WelcomeTable::getTableName();
        $present = $this->indexNames($table);
        $connection = Application::getConnection();
        $created = [];
        $plan = [
            'ux_belveb_welcome' => [
                ['UF_FROM', 'UF_TO', 'UF_START_DATE'],
                null,
                Connection::INDEX_UNIQUE,
            ],
            'ix_belveb_welcome_to' => [
                ['UF_TO', 'UF_CREATED'],
                null,
                null,
            ],
            'ix_belveb_welcome_from' => [
                ['UF_FROM', 'UF_TO'],
                null,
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
            $this->userField('UF_FROM', 'integer', 'BELVEB_WELCOME_UF_FROM', true, 100, $this->integerSettings()),
            $this->userField('UF_TO', 'integer', 'BELVEB_WELCOME_UF_TO', true, 200, $this->integerSettings()),
            $this->userField('UF_START_DATE', 'date', 'BELVEB_WELCOME_UF_START_DATE', true, 300, $this->daySettings()),
            $this->userField('UF_MESSAGE', 'string', 'BELVEB_WELCOME_UF_MESSAGE', true, 400, $this->messageSettings()),
            $this->userField('UF_CREATED', 'datetime', 'BELVEB_WELCOME_UF_CREATED', true, 500, $this->dateSettings()),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function userFields(): array
    {
        return [
            $this->userField('UF_START_DATE', 'date', 'BELVEB_WELCOME_UF_START_DATE', false, 500, $this->daySettings()),
            $this->userField('UF_DUTIES', 'string', 'BELVEB_WELCOME_UF_DUTIES', false, 510, $this->stringSettings(500, 50)),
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
    private function stringSettings(int $max, int $size): array
    {
        return [
            'DEFAULT_VALUE' => '',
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
