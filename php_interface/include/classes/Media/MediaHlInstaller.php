<?php

namespace Belveb\Media;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Application;
use Bitrix\Main\DB\Connection;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Creates BelvebMediaFile, its fields, indexes and the album counter properties.
 * A second run adds only what is missing and reports exists when nothing was added.
 */
final class MediaHlInstaller
{
    private const BLOCK = 'BelvebMediaFile';

    /**
     * @return array{id: int, created: list<string>}
     */
    public function install(): array
    {
        if (!Loader::includeModule('highloadblock') || !Loader::includeModule('iblock')) {
            throw new RuntimeException('Modules highloadblock and iblock are required');
        }

        $iblockId = MediaIblock::id();
        if ($iblockId < 1 || !is_array(\CIBlock::GetByID($iblockId)->Fetch())) {
            throw new RuntimeException('BELVEB_MEDIA_IBLOCK_ID is empty or the iblock does not exist');
        }

        $created = [];
        $block = $this->ensureBlock();
        if ($block['created']) {
            $created[] = 'block';
        }
        foreach ($this->fields($iblockId) as $field) {
            if ($this->ensureField($block['id'], $field)) {
                $created[] = $field['FIELD_NAME'];
            }
        }
        foreach ($this->ensureIndexes() as $name) {
            $created[] = $name;
        }
        foreach ($this->properties() as $property) {
            if ($this->ensureProperty($iblockId, $property)) {
                $created[] = $property['CODE'];
            }
        }

        return ['id' => $block['id'], 'created' => $created];
    }

    /**
     * @return array{id: int, created: bool}
     */
    private function ensureBlock(): array
    {
        $table = MediaFileRepository::tableName();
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
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => 'HLBLOCK_' . $blockId,
            'FIELD_NAME' => $field['FIELD_NAME'],
        ])->Fetch();
        if (is_array($found)) {
            return false;
        }

        $field['ENTITY_ID'] = 'HLBLOCK_' . $blockId;
        $field['SHOW_IN_LIST'] = 'Y';
        $field['EDIT_IN_LIST'] = 'N';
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
        $table = MediaFileRepository::tableName();
        $present = $this->indexNames($table);
        $connection = Application::getConnection();
        $created = [];
        $plan = [
            'ix_belveb_media_file_list' => [
                ['UF_ALBUM_ID', 'UF_STATUS', 'UF_SORT', 'ID'],
                ['UF_STATUS' => 16],
                null,
            ],
            'ux_belveb_media_file_hash' => [
                ['UF_ALBUM_ID', 'UF_HASH'],
                ['UF_HASH' => 40],
                Connection::INDEX_UNIQUE,
            ],
            'ix_belveb_media_file_job' => [
                ['UF_JOB_ID'],
                ['UF_JOB_ID' => 32],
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
     * @param array<string, mixed> $fields
     */
    private function ensureProperty(int $iblockId, array $fields): bool
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $fields['CODE'],
        ])->Fetch();
        if (is_array($found)) {
            return false;
        }

        $fields['IBLOCK_ID'] = $iblockId;
        $property = new \CIBlockProperty();
        $id = $property->Add($fields);
        if (!$id) {
            throw new RuntimeException($fields['CODE'] . ' was not created. ' . $property->LAST_ERROR);
        }

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fields(int $iblockId): array
    {
        return [
            $this->userField('UF_ALBUM_ID', 'iblock_element', 'BELVEB_MEDIA_UF_ALBUM_ID', true, 100, [
                'DISPLAY' => 'LIST',
                'LIST_HEIGHT' => 5,
                'IBLOCK_ID' => $iblockId,
                'DEFAULT_VALUE' => '',
                'ACTIVE_FILTER' => 'N',
            ]),
            $this->userField('UF_FILE_ID', 'file', 'BELVEB_MEDIA_UF_FILE_ID', true, 200, $this->fileSettings()),
            $this->userField('UF_STATUS', 'string', 'BELVEB_MEDIA_UF_STATUS', true, 300, $this->stringSettings(16, 16, 'processing')),
            $this->userField('UF_ERROR', 'string', 'BELVEB_MEDIA_UF_ERROR', false, 400, $this->stringSettings(64, 40)),
            $this->userField('UF_SORT', 'integer', 'BELVEB_MEDIA_UF_SORT', true, 500, $this->integerSettings()),
            $this->userField('UF_TITLE', 'string', 'BELVEB_MEDIA_UF_TITLE', true, 600, $this->stringSettings(255, 60)),
            $this->userField('UF_ORIGINAL_NAME', 'string', 'BELVEB_MEDIA_UF_ORIGINAL_NAME', true, 700, $this->stringSettings(255, 60)),
            $this->userField('UF_MIME', 'string', 'BELVEB_MEDIA_UF_MIME', true, 800, $this->stringSettings(64, 40)),
            $this->userField('UF_SIZE', 'integer', 'BELVEB_MEDIA_UF_SIZE', true, 900, $this->integerSettings()),
            $this->userField('UF_WIDTH', 'integer', 'BELVEB_MEDIA_UF_WIDTH', true, 1000, $this->integerSettings()),
            $this->userField('UF_HEIGHT', 'integer', 'BELVEB_MEDIA_UF_HEIGHT', true, 1100, $this->integerSettings()),
            $this->userField('UF_ORIG_WIDTH', 'integer', 'BELVEB_MEDIA_UF_ORIG_WIDTH', false, 1200, $this->integerSettings()),
            $this->userField('UF_ORIG_HEIGHT', 'integer', 'BELVEB_MEDIA_UF_ORIG_HEIGHT', false, 1300, $this->integerSettings()),
            $this->userField('UF_PREVIEW_ID', 'file', 'BELVEB_MEDIA_UF_PREVIEW_ID', false, 1400, $this->fileSettings()),
            $this->userField('UF_LARGE_ID', 'file', 'BELVEB_MEDIA_UF_LARGE_ID', false, 1500, $this->fileSettings()),
            $this->userField('UF_HASH', 'string', 'BELVEB_MEDIA_UF_HASH', true, 1600, $this->stringSettings(40, 40)),
            $this->userField('UF_JOB_ID', 'string', 'BELVEB_MEDIA_UF_JOB_ID', false, 1700, $this->stringSettings(32, 32)),
            $this->userField('UF_CREATED_AT', 'datetime', 'BELVEB_MEDIA_UF_CREATED_AT', true, 1800, $this->dateSettings()),
            $this->userField('UF_UPDATED_AT', 'datetime', 'BELVEB_MEDIA_UF_UPDATED_AT', false, 1900, $this->dateSettings()),
            $this->userField('UF_CREATED_BY', 'integer', 'BELVEB_MEDIA_UF_CREATED_BY', false, 2000, $this->integerSettings()),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function properties(): array
    {
        return [
            [
                'NAME' => $this->phrase('BELVEB_MEDIA_PROP_GALLERY'),
                'CODE' => 'GALLERY',
                'PROPERTY_TYPE' => 'S',
                'USER_TYPE' => 'belveb_media_gallery',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'FILTRABLE' => 'N',
                'SORT' => 100,
            ],
            [
                'NAME' => $this->phrase('BELVEB_MEDIA_PROP_FILES_COUNT_PHOTO'),
                'CODE' => 'FILES_COUNT_PHOTO',
                'PROPERTY_TYPE' => 'N',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'FILTRABLE' => 'N',
                'SORT' => 200,
            ],
            [
                'NAME' => $this->phrase('BELVEB_MEDIA_PROP_FILES_SIZE'),
                'CODE' => 'FILES_SIZE',
                'PROPERTY_TYPE' => 'N',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'FILTRABLE' => 'N',
                'SORT' => 300,
            ],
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
            'EDIT_IN_LIST' => 'N',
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
     * @return array<string, mixed>
     */
    private function fileSettings(): array
    {
        return [
            'SIZE' => 20,
            'LIST_WIDTH' => 200,
            'LIST_HEIGHT' => 200,
            'MAX_SHOW_SIZE' => 0,
            'MAX_ALLOWED_SIZE' => 0,
            'EXTENSIONS' => [],
            'TARGET_BLANK' => 'Y',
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
