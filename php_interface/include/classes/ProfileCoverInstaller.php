<?php

namespace Belveb;

use Belveb\Profile\CoverThemeTable;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Application;
use Bitrix\Main\DB\Connection;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Creates the cover-theme highload, seeds the four themes, and adds the user fields.
 * A second run keeps rows an admin has changed.
 */
final class ProfileCoverInstaller
{
    private const BLOCK = 'BelvebProfileCoverTheme';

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

        $typeFieldId = 0;
        foreach ($this->fields() as $field) {
            $enum = $field['ENUM'] ?? null;
            unset($field['ENUM']);
            $added = $this->ensureField('HLBLOCK_' . $block['id'], $field, true);
            if ($added['created']) {
                $created[] = $field['FIELD_NAME'];
            }
            if (is_array($enum)) {
                $this->ensureEnum($added['id'], $enum);
            }
            if ($field['FIELD_NAME'] === 'UF_TYPE') {
                $typeFieldId = $added['id'];
            }
        }
        $this->ensureIndexes();
        foreach ($this->seed($typeFieldId) as $code) {
            $created[] = 'theme:' . $code;
        }
        foreach ($this->userFields() as $field) {
            $added = $this->ensureField('USER', $field, false);
            if ($added['created']) {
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
        $table = CoverThemeTable::getTableName();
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
     * @return array{id: int, created: bool}
     */
    private function ensureField(string $entityId, array $field, bool $showInList): array
    {
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $field['FIELD_NAME'],
        ])->Fetch();
        if (is_array($found)) {
            return ['id' => (int) $found['ID'], 'created' => false];
        }

        $field['ENTITY_ID'] = $entityId;
        $field['SHOW_IN_LIST'] = $showInList ? 'Y' : 'N';
        $added = $userField->Add($field);
        if (!$added) {
            throw new RuntimeException($field['FIELD_NAME'] . ' was not created. ' . $this->lastError());
        }

        return ['id' => (int) $added, 'created' => true];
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
        $table = CoverThemeTable::getTableName();
        $columns = ['UF_CODE'];
        $connection = Application::getConnection();
        if ($connection->getIndexName($table, $columns, true) !== null) {
            return;
        }

        // String user fields are TEXT. MySQL needs a prefix, and unique is the fifth argument.
        $connection->createIndex(
            $table,
            'ix_belveb_profile_cover_theme_code',
            $columns,
            ['UF_CODE' => 30],
            Connection::INDEX_UNIQUE
        );
    }

    /**
     * @return list<string>
     */
    private function seed(int $typeFieldId): array
    {
        $gradient = \CUserFieldEnum::GetList([], [
            'USER_FIELD_ID' => $typeFieldId,
            'XML_ID' => 'gradient',
        ])->Fetch();
        $typeId = is_array($gradient) ? (int) $gradient['ID'] : 0;
        if ($typeId < 1) {
            throw new RuntimeException('Gradient enumeration is missing');
        }

        $created = [];
        foreach ($this->themes() as $theme) {
            if ($theme['code'] === 'custom') {
                throw new RuntimeException('Theme code custom is reserved');
            }
            $found = CoverThemeTable::getList([
                'filter' => ['=UF_CODE' => $theme['code']],
                'select' => ['ID'],
                'limit' => 1,
            ])->fetch();
            if (is_array($found)) {
                continue;
            }

            $result = CoverThemeTable::add([
                'UF_NAME' => $theme['name'],
                'UF_CODE' => $theme['code'],
                'UF_TYPE' => $typeId,
                'UF_CSS' => $theme['css'],
                'UF_SORT' => $theme['sort'],
                'UF_ACTIVE' => 1,
            ]);
            if (!$result->isSuccess()) {
                throw new RuntimeException($theme['code'] . ' was not seeded. ' . implode('; ', $result->getErrorMessages()));
            }
            $created[] = $theme['code'];
        }

        return $created;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fields(): array
    {
        return [
            $this->userField('UF_NAME', 'string', 'BELVEB_COVER_UF_NAME', true, 100, $this->stringSettings(60)),
            $this->userField('UF_CODE', 'string', 'BELVEB_COVER_UF_CODE', true, 200, $this->codeSettings(), 'BELVEB_COVER_UF_CODE_HELP'),
            $this->enumField('UF_TYPE', 'BELVEB_COVER_UF_TYPE', true, 300, [
                $this->enumValue('BELVEB_COVER_UF_TYPE_GRADIENT', 'gradient', true, 100),
                $this->enumValue('BELVEB_COVER_UF_TYPE_IMAGE', 'image', false, 200),
            ]),
            $this->userField('UF_CSS', 'string', 'BELVEB_COVER_UF_CSS', false, 400, $this->stringSettings(255), 'BELVEB_COVER_UF_CSS_HELP'),
            $this->userField('UF_IMAGE', 'file', 'BELVEB_COVER_UF_IMAGE', false, 500, $this->fileSettings()),
            $this->userField('UF_SORT', 'integer', 'BELVEB_COVER_UF_SORT', false, 600, $this->integerSettings(500, 0, 0)),
            $this->userField('UF_ACTIVE', 'boolean', 'BELVEB_COVER_UF_ACTIVE', false, 700, $this->booleanSettings()),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function userFields(): array
    {
        return [
            $this->userField('UF_COVER_THEME', 'string', 'BELVEB_COVER_USER_THEME', false, 100, $this->stringSettings(30)),
            $this->userField('UF_COVER_FILE', 'file', 'BELVEB_COVER_USER_FILE', false, 200, $this->fileSettings()),
            $this->userField('UF_COVER_DIM', 'integer', 'BELVEB_COVER_USER_DIM', false, 300, $this->integerSettings(40, 0, 80)),
        ];
    }

    /**
     * @return list<array{code: string, name: string, css: string, sort: int}>
     */
    private function themes(): array
    {
        return [
            ['code' => 'neon', 'name' => 'Фиолетовый неон', 'css' => 'linear-gradient(120deg, #3a1c8e 0%, #a42ae2 50%, #1e1b4b 100%)', 'sort' => 100],
            ['code' => 'ocean', 'name' => 'Океан', 'css' => 'linear-gradient(120deg, #0c4a6e 0%, #1dc5e7 50%, #082f49 100%)', 'sort' => 200],
            ['code' => 'sunset', 'name' => 'Закат', 'css' => 'linear-gradient(120deg, #7d2e12 0%, #ed603c 40%, #f26e9c 60%, #4c1d95 100%)', 'sort' => 300],
            ['code' => 'forest', 'name' => 'Лес', 'css' => 'linear-gradient(120deg, #042e16 0%, #3ac26c 50%, #064e3b 100%)', 'sort' => 400],
        ];
    }

    /**
     * @param list<array{VALUE: string, XML_ID: string, DEF: string, SORT: int}> $values
     * @return array<string, mixed>
     */
    private function enumField(string $name, string $labelCode, bool $required, int $sort, array $values): array
    {
        $field = $this->userField($name, 'enumeration', $labelCode, $required, $sort, $this->enumSettings());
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
     * @return array<string, int|string>
     */
    private function codeSettings(): array
    {
        $settings = $this->stringSettings(30);
        $settings['REGEXP'] = '^[A-Za-z0-9_-]+$';

        return $settings;
    }

    /**
     * @return array<string, int>
     */
    private function integerSettings(int $default, int $min, int $max): array
    {
        return [
            'DEFAULT_VALUE' => $default,
            'SIZE' => 20,
            'MIN_VALUE' => $min,
            'MAX_VALUE' => $max,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function booleanSettings(): array
    {
        return [
            'DEFAULT_VALUE' => 1,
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

    /**
     * @return array<string, mixed>
     */
    private function fileSettings(): array
    {
        return [
            'SIZE' => 20,
            'LIST_WIDTH' => 0,
            'LIST_HEIGHT' => 0,
            'MAX_SHOW_SIZE' => 0,
            'MAX_ALLOWED_SIZE' => 5242880,
            'EXTENSIONS' => [
                'jpg' => true,
                'jpeg' => true,
                'png' => true,
                'webp' => true,
            ],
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
