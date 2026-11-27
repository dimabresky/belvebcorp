<?php

namespace Belveb;

use Belveb\Profile\CoverThemeTable;
use Belveb\Profile\CoverThemes;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Application;
use Bitrix\Main\DB\Connection;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Creates the cover-theme highload, seeds the three gradients, and adds the user fields.
 * A second run keeps rows an admin has changed.
 */
final class ProfileCoverInstaller
{
    private const BLOCK = 'BelvebProfileCoverTheme';

    /**
     * @param array<string, mixed> $options
     * @return array{id: int, created: list<string>, updated: list<string>}
     */
    public function install(array $options = []): array
    {
        if (!Loader::includeModule('highloadblock')) {
            throw new RuntimeException('Module highloadblock is required');
        }

        $sync = !empty($options['sync']);
        $created = [];
        $updated = [];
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
        $seedResult = $this->seed($typeFieldId, $sync);
        foreach ($seedResult['created'] as $code) {
            $created[] = 'theme:' . $code;
        }
        foreach ($seedResult['updated'] as $code) {
            $updated[] = 'theme:' . $code;
        }
        foreach ($this->userFields() as $field) {
            $added = $this->ensureField('USER', $field, false);
            if ($added['created']) {
                $created[] = $field['FIELD_NAME'];
            }
        }

        CoverThemes::clearCache();

        return ['id' => $block['id'], 'created' => $created, 'updated' => $updated];
    }

    /**
     * @return list<string>
     */
    public function cleanup(bool $dryRun): array
    {
        if (!Loader::includeModule('highloadblock')) {
            throw new RuntimeException('Module highloadblock is required');
        }

        $reference = [];
        foreach (CoverThemes::presets() as $preset) {
            $reference[$preset['code']] = true;
        }
        foreach (CoverThemes::pictureSeeds() as $seed) {
            $reference[$seed['code']] = true;
        }

        $rows = CoverThemeTable::getList([
            'select' => ['ID', 'UF_CODE', 'UF_IMAGE'],
        ])->fetchAll();

        $deleted = [];
        foreach ($rows as $row) {
            $code = trim((string) ($row['UF_CODE'] ?? ''));
            if ($code !== '' && isset($reference[$code])) {
                continue;
            }

            $id = (int) $row['ID'];
            $fileId = (int) ($row['UF_IMAGE'] ?? 0);
            $deleted[] = 'ID=' . $id . ', CODE=' . ($code !== '' ? $code : '(empty)') . ', IMAGE=' . $fileId;

            if (!$dryRun) {
                if ($fileId > 0) {
                    \CFile::Delete($fileId);
                }
                CoverThemeTable::delete($id);
            }
        }

        if (!$dryRun && $deleted !== []) {
            CoverThemes::clearCache();
        }

        return $deleted;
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
     * @return array{created: list<string>, updated: list<string>}
     */
    private function seed(int $typeFieldId, bool $sync): array
    {
        $gradientId = $this->resolveEnumId($typeFieldId, 'gradient');
        $imageId = $this->resolveEnumId($typeFieldId, 'image');

        $created = [];
        $updated = [];

        foreach (CoverThemes::presets() as $preset) {
            if ($preset['code'] === 'custom') {
                throw new RuntimeException('Theme code custom is reserved');
            }

            $found = CoverThemeTable::getList([
                'filter' => ['=UF_CODE' => $preset['code']],
                'select' => ['ID'],
                'limit' => 1,
            ])->fetch();

            if (is_array($found)) {
                if ($sync) {
                    $id = (int) $found['ID'];
                    CoverThemeTable::update($id, [
                        'UF_NAME' => $preset['name'],
                        'UF_TYPE' => $gradientId,
                        'UF_CSS' => $preset['css'],
                        'UF_SORT' => $preset['sort'],
                        'UF_ACTIVE' => 1,
                    ]);
                    $updated[] = $preset['code'];
                }
                continue;
            }

            $result = CoverThemeTable::add([
                'UF_NAME' => $preset['name'],
                'UF_CODE' => $preset['code'],
                'UF_TYPE' => $gradientId,
                'UF_CSS' => $preset['css'],
                'UF_SORT' => $preset['sort'],
                'UF_ACTIVE' => 1,
            ]);
            if (!$result->isSuccess()) {
                throw new RuntimeException($preset['code'] . ' was not seeded. ' . implode('; ', $result->getErrorMessages()));
            }
            $created[] = $preset['code'];
        }

        foreach (CoverThemes::pictureSeeds() as $seed) {
            if ($seed['code'] === 'custom') {
                throw new RuntimeException('Theme code custom is reserved');
            }

            $found = CoverThemeTable::getList([
                'filter' => ['=UF_CODE' => $seed['code']],
                'select' => ['ID', 'UF_IMAGE'],
                'limit' => 1,
            ])->fetch();

            $fileId = 0;
            if (is_array($found)) {
                $existingFileId = (int) ($found['UF_IMAGE'] ?? 0);
                
                if (!$sync) {
                    continue;
                }
                
                $id = (int) $found['ID'];
                if ($existingFileId > 0 && $this->fileReadable($existingFileId)) {
                    CoverThemeTable::update($id, [
                        'UF_NAME' => $seed['name'],
                        'UF_TYPE' => $imageId,
                        'UF_SORT' => $seed['sort'],
                        'UF_ACTIVE' => 1,
                    ]);
                } else {
                    $fileId = $this->uploadPicture($seed['file']);
                    CoverThemeTable::update($id, [
                        'UF_NAME' => $seed['name'],
                        'UF_TYPE' => $imageId,
                        'UF_IMAGE' => $fileId,
                        'UF_SORT' => $seed['sort'],
                        'UF_ACTIVE' => 1,
                    ]);
                }
                $updated[] = $seed['code'];
                continue;
            }

            $fileId = $this->uploadPicture($seed['file']);
            $result = CoverThemeTable::add([
                'UF_NAME' => $seed['name'],
                'UF_CODE' => $seed['code'],
                'UF_TYPE' => $imageId,
                'UF_IMAGE' => $fileId,
                'UF_SORT' => $seed['sort'],
                'UF_ACTIVE' => 1,
            ]);
            if (!$result->isSuccess()) {
                throw new RuntimeException($seed['code'] . ' was not seeded. ' . implode('; ', $result->getErrorMessages()));
            }
            $created[] = $seed['code'];
        }

        return ['created' => $created, 'updated' => $updated];
    }

    private function resolveEnumId(int $typeFieldId, string $xmlId): int
    {
        $enum = \CUserFieldEnum::GetList([], [
            'USER_FIELD_ID' => $typeFieldId,
            'XML_ID' => $xmlId,
        ])->Fetch();
        $id = is_array($enum) ? (int) $enum['ID'] : 0;
        if ($id < 1) {
            throw new RuntimeException('Enumeration ' . $xmlId . ' is missing');
        }

        return $id;
    }

    private function uploadPicture(string $fileName): int
    {
        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $path = $documentRoot . '/local/templates/belvebcorp/images/profile/' . $fileName;
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Picture file not found: ' . $fileName);
        }

        $arr = \CFile::MakeFileArray($path);
        if (!is_array($arr)) {
            throw new RuntimeException('MakeFileArray failed for: ' . $fileName);
        }

        $arr['MODULE_ID'] = 'belveb';
        $fileId = (int) \CFile::SaveFile($arr, 'belveb/profile_cover');
        if ($fileId < 1) {
            throw new RuntimeException('SaveFile failed for: ' . $fileName);
        }

        return $fileId;
    }

    private function fileReadable(int $fileId): bool
    {
        if ($fileId < 1) {
            return false;
        }
        $file = \CFile::GetFileArray($fileId);

        return is_array($file) && !empty($file['SRC']);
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
