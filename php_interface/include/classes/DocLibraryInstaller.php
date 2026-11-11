<?php

namespace Belveb;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Creates the personal document highloads and adds any missing user fields.
 * A second run keeps existing rows.
 */
final class DocLibraryInstaller
{
    /**
     * @return array{folderId: int, fileId: int, folderCreated: bool, fileCreated: bool}
     */
    public function install(): array
    {
        if (!Loader::includeModule('highloadblock')) {
            throw new RuntimeException('Module highloadblock is required');
        }

        $folder = $this->ensureBlock('BelvebDocFolder', 'belveb_doc_folder', $this->folderFields());
        $file = $this->ensureBlock('BelvebDocFile', 'belveb_doc_file', $this->fileFields());

        return [
            'folderId' => $folder['id'],
            'fileId' => $file['id'],
            'folderCreated' => $folder['created'],
            'fileCreated' => $file['created'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $fields
     * @return array{id: int, created: bool}
     */
    private function ensureBlock(string $name, string $table, array $fields): array
    {
        $found = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => $table],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        $created = false;
        if (is_array($found)) {
            $id = (int) $found['ID'];
        } else {
            $result = HighloadBlockTable::add([
                'NAME' => $name,
                'TABLE_NAME' => $table,
            ]);
            if (!$result->isSuccess()) {
                throw new RuntimeException($name . ' was not created. ' . implode('; ', $result->getErrorMessages()));
            }
            $id = (int) $result->getId();
            $created = true;
        }

        if ($id <= 0) {
            throw new RuntimeException($name . ' has no id');
        }

        foreach ($fields as $field) {
            $this->ensureField($id, $field);
        }

        return ['id' => $id, 'created' => $created];
    }

    /**
     * @param array<string, mixed> $field
     */
    private function ensureField(int $blockId, array $field): void
    {
        $entityId = 'HLBLOCK_' . $blockId;
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $field['FIELD_NAME'],
        ])->Fetch();
        if (is_array($found)) {
            return;
        }

        $field['ENTITY_ID'] = $entityId;
        $added = $userField->Add($field);
        if (!$added) {
            throw new RuntimeException($field['FIELD_NAME'] . ' was not created. ' . $this->lastError());
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function folderFields(): array
    {
        return [
            $this->userField('UF_USER_ID', 'integer', 'BELVEB_DOC_UF_USER', true, 100, $this->integerSettings()),
            $this->userField('UF_NAME', 'string', 'BELVEB_DOC_UF_NAME', true, 200, $this->stringSettings(255)),
            $this->userField('UF_SORT', 'integer', 'BELVEB_DOC_UF_SORT', false, 300, $this->integerSettings()),
            $this->userField('UF_DATE', 'datetime', 'BELVEB_DOC_UF_DATE_FOLDER', true, 400, $this->dateSettings()),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fileFields(): array
    {
        return [
            $this->userField('UF_USER_ID', 'integer', 'BELVEB_DOC_UF_USER', true, 100, $this->integerSettings()),
            $this->userField('UF_FOLDER_ID', 'integer', 'BELVEB_DOC_UF_FOLDER', false, 200, $this->integerSettings(0)),
            $this->userField('UF_NAME', 'string', 'BELVEB_DOC_UF_NAME', true, 300, $this->stringSettings(255)),
            $this->userField('UF_SOURCE', 'string', 'BELVEB_DOC_UF_SOURCE', true, 400, $this->stringSettings(20), 'BELVEB_DOC_UF_SOURCE_HELP'),
            $this->userField('UF_FILE_ID', 'integer', 'BELVEB_DOC_UF_FILE', true, 500, $this->integerSettings()),
            $this->userField('UF_SRC_IBLOCK_ID', 'integer', 'BELVEB_DOC_UF_IBLOCK', false, 600, $this->integerSettings()),
            $this->userField('UF_SRC_ELEMENT_ID', 'integer', 'BELVEB_DOC_UF_ELEMENT', false, 700, $this->integerSettings()),
            $this->userField('UF_FAVORITE', 'boolean', 'BELVEB_DOC_UF_FAVORITE', true, 800, $this->booleanSettings()),
            $this->userField('UF_SORT', 'integer', 'BELVEB_DOC_UF_SORT', false, 900, $this->integerSettings()),
            $this->userField('UF_DATE', 'datetime', 'BELVEB_DOC_UF_DATE_FILE', true, 1000, $this->dateSettings()),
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
    private function integerSettings(?int $default = null): array
    {
        return [
            'DEFAULT_VALUE' => $default === null ? '' : $default,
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
    private function booleanSettings(): array
    {
        return [
            'DEFAULT_VALUE' => 1,
            'DISPLAY' => 'CHECKBOX',
            'LABEL' => ['', ''],
            'LABEL_CHECKBOX' => '',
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
