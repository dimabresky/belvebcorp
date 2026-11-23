<?php

namespace Belveb;

use Belveb\Absence\AbsenceTable;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Application;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Creates the absence highload and adds any missing user fields, enum values and indexes.
 * A second run keeps existing rows.
 */
final class AbsenceInstaller
{
    public const GROUP_CODE = 'editor_absence';

    private static bool $groupResolved = false;

    private static ?int $groupId = null;

    /**
     * @return array{id: int, created: bool}
     */
    public function install(): array
    {
        if (!Loader::includeModule('highloadblock')) {
            throw new RuntimeException('Module highloadblock is required');
        }

        $block = $this->ensureBlock();
        foreach ($this->fields() as $field) {
            $enum = $field['ENUM'] ?? null;
            unset($field['ENUM']);
            $fieldId = $this->ensureField($block['id'], $field);
            if (is_array($enum)) {
                $this->ensureEnum($fieldId, $enum);
            }
        }
        $this->ensureIndexes();
        $this->ensureGroup();

        return $block;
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
     * @return array{id: int, created: bool}
     */
    private function ensureBlock(): array
    {
        $table = AbsenceTable::getTableName();
        $found = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => $table],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        if (is_array($found)) {
            $id = (int) $found['ID'];
            if ($id <= 0) {
                throw new RuntimeException('BelvebAbsence has no id');
            }

            return ['id' => $id, 'created' => false];
        }

        $result = HighloadBlockTable::add([
            'NAME' => 'BelvebAbsence',
            'TABLE_NAME' => $table,
        ]);
        if (!$result->isSuccess()) {
            throw new RuntimeException('BelvebAbsence was not created. ' . implode('; ', $result->getErrorMessages()));
        }

        $id = (int) $result->getId();
        if ($id <= 0) {
            throw new RuntimeException('BelvebAbsence has no id');
        }

        return ['id' => $id, 'created' => true];
    }

    /**
     * @param array<string, mixed> $field
     */
    private function ensureField(int $blockId, array $field): int
    {
        $entityId = 'HLBLOCK_' . $blockId;
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $field['FIELD_NAME'],
        ])->Fetch();
        if (is_array($found)) {
            return (int) $found['ID'];
        }

        $field['ENTITY_ID'] = $entityId;
        $added = $userField->Add($field);
        if (!$added) {
            throw new RuntimeException($field['FIELD_NAME'] . ' was not created. ' . $this->lastError());
        }

        return (int) $added;
    }

    /**
     * @param list<array{VALUE: string, XML_ID: string, DEF: string, SORT: int}> $values
     */
    private function ensureEnum(int $fieldId, array $values): void
    {
        $existing = [];
        $list = \CUserFieldEnum::GetList([], ['USER_FIELD_ID' => $fieldId]);
        while ($row = $list->Fetch()) {
            $existing[(string) $row['XML_ID']] = true;
        }

        $add = [];
        $index = 0;
        foreach ($values as $value) {
            if (isset($existing[$value['XML_ID']])) {
                continue;
            }
            $add['n' . $index] = $value;
            $index++;
        }
        if ($add === []) {
            return;
        }

        $enum = new \CUserFieldEnum();
        if ($enum->SetEnumValues($fieldId, $add) !== true) {
            throw new RuntimeException('Enumeration was not saved. ' . $this->lastError());
        }
    }

    private function ensureIndexes(): void
    {
        $table = AbsenceTable::getTableName();
        $connection = Application::getConnection();
        $indexes = [
            'ix_belveb_absence_user' => [['UF_USER_ID'], null],
            'ix_belveb_absence_user_dates' => [['UF_USER_ID', 'UF_DATE_FROM', 'UF_DATE_TO'], null],
            'ix_belveb_absence_dates' => [['UF_DATE_FROM', 'UF_DATE_TO'], null],
            'ix_belveb_absence_source_active' => [['UF_SOURCE', 'UF_ACTIVE'], null],
            // String user fields are TEXT. Empty external ids are shared, so the index stays non-unique.
            'ix_belveb_absence_external' => [['UF_EXTERNAL_ID'], ['UF_EXTERNAL_ID' => 64]],
        ];
        foreach ($indexes as $name => $index) {
            if ($connection->getIndexName($table, $index[0], true) !== null) {
                continue;
            }
            $connection->createIndex($table, $name, $index[0], $index[1]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fields(): array
    {
        return [
            $this->userField('UF_USER_ID', 'integer', 'BELVEB_ABSENCE_UF_USER', true, 100, $this->integerSettings(), 'BELVEB_ABSENCE_UF_USER_HELP'),
            $this->enumField('UF_TYPE', 'BELVEB_ABSENCE_UF_TYPE', true, 200, [
                $this->enumValue('BELVEB_ABSENCE_UF_TYPE_SICK', 'sick', true, 100),
                $this->enumValue('BELVEB_ABSENCE_UF_TYPE_VACATION', 'vacation', false, 200),
                $this->enumValue('BELVEB_ABSENCE_UF_TYPE_TRIP', 'trip', false, 300),
                $this->enumValue('BELVEB_ABSENCE_UF_TYPE_TRAINING', 'training', false, 400),
                $this->enumValue('BELVEB_ABSENCE_UF_TYPE_OTHER', 'other', false, 500),
            ]),
            $this->userField('UF_DATE_FROM', 'date', 'BELVEB_ABSENCE_UF_DATE_FROM', true, 300, $this->daySettings()),
            $this->userField('UF_DATE_TO', 'date', 'BELVEB_ABSENCE_UF_DATE_TO', false, 400, $this->daySettings(), 'BELVEB_ABSENCE_UF_DATE_TO_HELP'),
            $this->userField('UF_NUM', 'string', 'BELVEB_ABSENCE_UF_NUM', false, 500, $this->stringSettings(20)),
            $this->userField('UF_SUBSTITUTE', 'integer', 'BELVEB_ABSENCE_UF_SUBSTITUTE', false, 600, $this->integerSettings(), 'BELVEB_ABSENCE_UF_SUBSTITUTE_HELP'),
            $this->userField('UF_NOTIFY', 'boolean', 'BELVEB_ABSENCE_UF_NOTIFY', false, 700, $this->booleanSettings(), 'BELVEB_ABSENCE_UF_NOTIFY_HELP'),
            $this->userField('UF_ACTING', 'boolean', 'BELVEB_ABSENCE_UF_ACTING', false, 650, $this->booleanSettings(0)),
            $this->enumField('UF_SCOPE', 'BELVEB_ABSENCE_UF_SCOPE', false, 660, [
                $this->enumValue('BELVEB_ABSENCE_UF_SCOPE_FULL', 'full', false, 100),
                $this->enumValue('BELVEB_ABSENCE_UF_SCOPE_PARTIAL', 'partial', false, 200),
            ]),
            $this->userField('UF_SCOPE_TEXT', 'string', 'BELVEB_ABSENCE_UF_SCOPE_TEXT', false, 670, $this->stringSettings(255)),
            $this->userField('UF_ORDER_NUM', 'string', 'BELVEB_ABSENCE_UF_ORDER_NUM', false, 680, $this->stringSettings(50)),
            $this->userField('UF_ORDER_DATE', 'date', 'BELVEB_ABSENCE_UF_ORDER_DATE', false, 690, $this->daySettings()),
            $this->userField('UF_ORDER_TEXT', 'string', 'BELVEB_ABSENCE_UF_ORDER_TEXT', false, 700, $this->stringSettings(255)),
            $this->enumField('UF_SOURCE', 'BELVEB_ABSENCE_UF_SOURCE', true, 800, [
                $this->enumValue('BELVEB_ABSENCE_UF_SOURCE_SELF', 'self', true, 100),
                $this->enumValue('BELVEB_ABSENCE_UF_SOURCE_HR', 'hr', false, 200),
                $this->enumValue('BELVEB_ABSENCE_UF_SOURCE_UP', 'up', false, 300),
            ], 'BELVEB_ABSENCE_UF_SOURCE_HELP'),
            $this->userField('UF_TAB_NUMBER', 'string', 'BELVEB_ABSENCE_UF_TAB_NUMBER', false, 810, $this->stringSettings(32)),
            $this->userField('UF_EXTERNAL_ID', 'string', 'BELVEB_ABSENCE_UF_EXTERNAL_ID', false, 820, $this->stringSettings(64)),
            $this->userField('UF_TYPE_CODE', 'string', 'BELVEB_ABSENCE_UF_TYPE_CODE', false, 830, $this->stringSettings(64)),
            $this->userField('UF_TYPE_TITLE', 'string', 'BELVEB_ABSENCE_UF_TYPE_TITLE', false, 840, $this->stringSettings(100)),
            $this->userField('UF_ACTIVE', 'boolean', 'BELVEB_ABSENCE_UF_ACTIVE', false, 850, $this->booleanSettings(1)),
            $this->userField('UF_CREATED_BY', 'integer', 'BELVEB_ABSENCE_UF_CREATED_BY', true, 900, $this->integerSettings()),
            $this->userField('UF_DATE_CREATE', 'datetime', 'BELVEB_ABSENCE_UF_DATE_CREATE', true, 1000, $this->dateSettings()),
            $this->userField('UF_UPDATED_BY', 'integer', 'BELVEB_ABSENCE_UF_UPDATED_BY', false, 1100, $this->integerSettings()),
            $this->userField('UF_DATE_UPDATE', 'datetime', 'BELVEB_ABSENCE_UF_DATE_UPDATE', false, 1200, $this->dateSettings()),
        ];
    }

    /**
     * @param list<array{VALUE: string, XML_ID: string, DEF: string, SORT: int}> $values
     * @return array<string, mixed>
     */
    private function enumField(string $name, string $labelCode, bool $required, int $sort, array $values, string $helpCode = ''): array
    {
        $field = $this->userField($name, 'enumeration', $labelCode, $required, $sort, $this->enumSettings(), $helpCode);
        $field['ENUM'] = $values;

        return $field;
    }

    /**
     * @return array{VALUE: string, XML_ID: string, DEF: string, SORT: int}
     */
    private function enumValue(string $labelCode, string $xmlId, bool $default, int $sort): array
    {
        return [
            'VALUE' => $this->phrase($labelCode),
            'XML_ID' => $xmlId,
            'DEF' => $default ? 'Y' : 'N',
            'SORT' => $sort,
        ];
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private function userField(
        string $name,
        string $type,
        string $labelCode,
        bool $required,
        int $sort,
        array $settings,
        string $helpCode = ''
    ): array {
        $labels = ['ru' => $this->phrase($labelCode)];
        $field = [
            'FIELD_NAME' => $name,
            'USER_TYPE_ID' => $type,
            'XML_ID' => $name,
            'SORT' => $sort,
            'MULTIPLE' => 'N',
            'MANDATORY' => $required ? 'Y' : 'N',
            'SHOW_FILTER' => 'N',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => $settings,
            'EDIT_FORM_LABEL' => $labels,
            'LIST_COLUMN_LABEL' => $labels,
            'LIST_FILTER_LABEL' => $labels,
        ];
        if ($helpCode !== '') {
            $field['HELP_MESSAGE'] = ['ru' => $this->phrase($helpCode)];
        }

        return $field;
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
    private function stringSettings(int $max): array
    {
        return [
            'DEFAULT_VALUE' => '',
            'SIZE' => $max,
            'ROWS' => 1,
            'MIN_LENGTH' => 0,
            'MAX_LENGTH' => $max,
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

    /**
     * @return array<string, mixed>
     */
    private function booleanSettings(int $default = 1): array
    {
        return [
            'DEFAULT_VALUE' => $default,
            'DISPLAY' => 'CHECKBOX',
            'LABEL' => ['', ''],
            'LABEL_CHECKBOX' => '',
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function enumSettings(): array
    {
        return [
            'DISPLAY' => 'LIST',
            'LIST_HEIGHT' => 1,
            'CAPTION_NO_VALUE' => '',
            'SHOW_NO_VALUE' => 'Y',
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

    private function ensureGroup(): void
    {
        if (self::groupId() !== null) {
            return;
        }

        $group = new \CGroup();
        $id = (int) $group->Add([
            'ACTIVE' => 'Y',
            'C_SORT' => 310,
            'NAME' => $this->phrase('BELVEB_ABSENCE_GROUP_NAME'),
            'STRING_ID' => self::GROUP_CODE,
            'DESCRIPTION' => $this->phrase('BELVEB_ABSENCE_GROUP_DESCRIPTION'),
        ]);
        if ($id < 1) {
            throw new RuntimeException('Group was not created. ' . $group->LAST_ERROR);
        }
        self::$groupResolved = true;
        self::$groupId = $id;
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
