<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Adds the committees iblock to the About the bank type and turns sections on.
 * A second run adds only missing fields.
 */
final class CommitteesIblockInstaller
{
    public const TYPE_ID = 'belveb_about';

    public const IBLOCK_CODE = 'committees';

    private const API_CODE = 'Committees';

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{id: int, created: bool, message: string}
     */
    public function install(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $this->enableSections();
        $found = $this->findIblock();
        $created = false;
        if ($found === null) {
            $id = $this->createIblock();
            $created = true;
        } else {
            $id = $found;
        }

        IblockHtmlText::ensure($id);
        $this->ensureProperty($id, [
            'NAME' => $this->phrase('BELVEB_COMMITTEES_PROP_POST'),
            'CODE' => 'POST',
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => 100,
        ]);
        $this->ensureProperty($id, [
            'NAME' => $this->phrase('BELVEB_COMMITTEES_PROP_PHONE'),
            'CODE' => 'PHONE',
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => 200,
        ]);
        $this->ensureProperty($id, [
            'NAME' => $this->phrase('BELVEB_COMMITTEES_PROP_EMAIL'),
            'CODE' => 'EMAIL',
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => 300,
        ]);
        $this->ensureProperty($id, [
            'NAME' => $this->phrase('BELVEB_COMMITTEES_PROP_CHAIR'),
            'CODE' => 'CHAIRMAN',
            'PROPERTY_TYPE' => 'L',
            'LIST_TYPE' => 'C',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => 400,
            'VALUES' => [
                [
                    'VALUE' => $this->phrase('BELVEB_COMMITTEES_PROP_CHAIR_YES'),
                    'XML_ID' => 'Y',
                    'DEF' => 'N',
                    'SORT' => 100,
                ],
            ],
        ]);
        $this->ensureSectionField($id, 'UF_REGULATION', 'BELVEB_COMMITTEES_UF_REGULATION', 100);
        $this->ensureSectionField($id, 'UF_MINUTES', 'BELVEB_COMMITTEES_UF_MINUTES', 200);
        $this->ensureSectionField($id, 'UF_SCHEDULE', 'BELVEB_COMMITTEES_UF_SCHEDULE', 300);

        return [
            'id' => $id,
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_COMMITTEES_CREATED' : 'BELVEB_COMMITTEES_EXISTS'),
        ];
    }

    private function enableSections(): void
    {
        $found = \CIBlockType::GetByID(self::TYPE_ID)->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_NO_TYPE'));
        }
        if ((string) ($found['SECTIONS'] ?? '') === 'Y') {
            return;
        }

        $type = new \CIBlockType();
        if (!$type->Update(self::TYPE_ID, ['SECTIONS' => 'Y'])) {
            throw new RuntimeException('Iblock type sections were not enabled. ' . $type->LAST_ERROR);
        }
    }

    private function findIblock(): ?int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => self::TYPE_ID,
            'CODE' => self::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            return null;
        }

        return (int) $found['ID'];
    }

    private function createIblock(): int
    {
        $iblock = new \CIBlock();
        $sites = $this->sites();
        $id = $iblock->Add([
            'ACTIVE' => 'Y',
            'NAME' => $this->phrase('BELVEB_COMMITTEES_IBLOCK_NAME'),
            'CODE' => self::IBLOCK_CODE,
            'API_CODE' => self::API_CODE,
            'XML_ID' => self::IBLOCK_CODE,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 200,
            'GROUP_ID' => ['2' => 'R', '1' => 'X'],
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED,
            'LIST_PAGE_URL' => '#SITE_DIR#about/supervisors/',
            'DETAIL_PAGE_URL' => '',
            'SECTION_PAGE_URL' => '',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $this->lastError($iblock->LAST_ERROR));
        }

        return (int) $id;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function ensureProperty(int $iblockId, array $fields): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $fields['CODE'],
        ])->Fetch();
        if (is_array($found)) {
            return;
        }

        $fields['IBLOCK_ID'] = $iblockId;
        $property = new \CIBlockProperty();
        $id = $property->Add($fields);
        if (!$id) {
            throw new RuntimeException($fields['CODE'] . ' was not created. ' . $property->LAST_ERROR);
        }
    }

    private function ensureSectionField(int $iblockId, string $name, string $phrase, int $sort): void
    {
        $entityId = 'IBLOCK_' . $iblockId . '_SECTION';
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $name,
        ])->Fetch();
        if (is_array($found)) {
            return;
        }

        $label = $this->phrase($phrase);
        $added = $userField->Add([
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => $name,
            'USER_TYPE_ID' => 'file',
            'XML_ID' => $name,
            'SORT' => $sort,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'N',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'SIZE' => 20,
                'LIST_WIDTH' => 0,
                'LIST_HEIGHT' => 0,
                'MAX_SHOW_SIZE' => 0,
                'MAX_ALLOWED_SIZE' => 0,
                'EXTENSIONS' => [
                    'pdf' => true,
                    'doc' => true,
                    'docx' => true,
                    'xls' => true,
                    'xlsx' => true,
                    'ppt' => true,
                    'pptx' => true,
                    'odt' => true,
                    'ods' => true,
                ],
            ],
            'EDIT_FORM_LABEL' => ['ru' => $label],
            'LIST_COLUMN_LABEL' => ['ru' => $label],
            'LIST_FILTER_LABEL' => ['ru' => $label],
        ]);
        if (!$added) {
            throw new RuntimeException($name . ' was not created. ' . $this->lastError(''));
        }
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
            throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_NO_SITE'));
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

    private function lastError(string $error): string
    {
        global $APPLICATION;
        $exception = is_object($APPLICATION) ? $APPLICATION->GetException() : null;
        $extra = is_object($exception) ? $exception->GetString() : '';

        return trim($error . ' ' . $extra);
    }
}
