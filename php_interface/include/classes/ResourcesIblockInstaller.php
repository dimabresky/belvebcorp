<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the resources iblock once. A second run adds only missing fields.
 */
final class ResourcesIblockInstaller
{
    private const TYPE_ID = 'belveb_resources';

    private const IBLOCK_CODE = 'belveb_resources';

    private const API_CODE = 'Resources';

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

        $this->installType();
        $found = $this->findIblock();
        $created = false;
        if ($found === null) {
            $id = $this->createIblock();
            $created = true;
        } else {
            $id = $found;
        }

        $this->ensureCombinedList($id);
        $this->ensureCodeTranslit($id);
        $this->ensureProperty($id, $this->linkProperty());
        $this->ensureProperty($id, $this->authProperty());
        $this->ensureProperty($id, $this->markerProperty());
        $this->ensureProperty($id, $this->iconProperty());
        $this->ensurePageKind($id);
        $this->ensureSectionField($id, $this->colorField(
            'UF_BADGE_BG',
            $this->phrase('BELVEB_RESOURCES_UF_BADGE_BG'),
            $this->phrase('BELVEB_RESOURCES_UF_BADGE_BG_HELP'),
            '#D1FAE5',
            100
        ));
        $this->ensureSectionField($id, $this->colorField(
            'UF_BADGE_TEXT',
            $this->phrase('BELVEB_RESOURCES_UF_BADGE_TEXT'),
            $this->phrase('BELVEB_RESOURCES_UF_BADGE_TEXT_HELP'),
            '#055740',
            200
        ));
        // Favorite ids live on the user, not on the element. Re-run does not clear them.
        ResourcesFavorites::ensureField($id);
        $this->ensureTextFields($id);

        return [
            'id' => $id,
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_RESOURCES_CREATED' : 'BELVEB_RESOURCES_EXISTS'),
        ];
    }

    private function installType(): void
    {
        $found = \CIBlockType::GetByID(self::TYPE_ID)->Fetch();
        if (is_array($found)) {
            return;
        }

        $type = new \CIBlockType();
        $added = $type->Add([
            'ID' => self::TYPE_ID,
            'SECTIONS' => 'Y',
            'IN_RSS' => 'N',
            'SORT' => 500,
            'LANG' => [
                'ru' => [
                    'NAME' => $this->phrase('BELVEB_RESOURCES_IBLOCK_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_RESOURCES_IBLOCK_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_RESOURCES_IBLOCK_TYPE_ELEMENT'),
                ],
            ],
        ]);
        if (!$added) {
            throw new RuntimeException('Iblock type was not created. ' . $type->LAST_ERROR);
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
            'NAME' => $this->phrase('BELVEB_RESOURCES_IBLOCK_NAME'),
            'CODE' => self::IBLOCK_CODE,
            'API_CODE' => self::API_CODE,
            'XML_ID' => self::IBLOCK_CODE,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 100,
            'GROUP_ID' => ['2' => 'R', '1' => 'X'],
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED,
            'LIST_PAGE_URL' => '#SITE_DIR#resources/',
            'DETAIL_PAGE_URL' => '#SITE_DIR#resources/#ELEMENT_CODE#/',
            'SECTION_PAGE_URL' => '',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $this->lastError($iblock->LAST_ERROR));
        }

        $this->ensureCodeTranslit((int) $id);

        return (int) $id;
    }

    private function ensureCodeTranslit(int $iblockId): void
    {
        $fields = \CIBlock::GetFields($iblockId);
        if (!is_array($fields)) {
            throw new RuntimeException('Iblock fields were not loaded.');
        }

        $code = is_array($fields['CODE'] ?? null) ? $fields['CODE'] : [];
        $defaults = is_array($code['DEFAULT_VALUE'] ?? null) ? $code['DEFAULT_VALUE'] : [];
        \CIBlock::SetFields($iblockId, array_replace_recursive($fields, [
            'CODE' => [
                'IS_REQUIRED' => (string) ($code['IS_REQUIRED'] ?? 'N'),
                'DEFAULT_VALUE' => array_replace($defaults, [
                    'UNIQUE' => 'Y',
                    'TRANSLITERATION' => 'Y',
                    'TRANS_LEN' => 100,
                    'TRANS_CASE' => 'L',
                    'TRANS_SPACE' => '-',
                    'TRANS_OTHER' => '-',
                    'TRANS_EAT' => 'Y',
                    'USE_GOOGLE' => 'N',
                ]),
            ],
        ]));
    }

    /**
     * Preview stays plain text. Detail text is the simple resource page and starts as HTML.
     */
    private function ensureTextFields(int $iblockId): void
    {
        $fields = \CIBlock::GetFields($iblockId);
        if (!is_array($fields)) {
            throw new RuntimeException('Iblock fields were not loaded.');
        }

        $preview = is_array($fields['PREVIEW_TEXT_TYPE'] ?? null) ? $fields['PREVIEW_TEXT_TYPE'] : [];
        $detail = is_array($fields['DETAIL_TEXT_TYPE'] ?? null) ? $fields['DETAIL_TEXT_TYPE'] : [];
        \CIBlock::SetFields($iblockId, array_replace_recursive($fields, [
            'PREVIEW_TEXT_TYPE' => [
                'IS_REQUIRED' => (string) ($preview['IS_REQUIRED'] ?? 'N'),
                'DEFAULT_VALUE' => 'text',
            ],
            'PREVIEW_TEXT_TYPE_ALLOW_CHANGE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'N',
            ],
            'DETAIL_TEXT_TYPE' => [
                'IS_REQUIRED' => (string) ($detail['IS_REQUIRED'] ?? 'N'),
                'DEFAULT_VALUE' => 'html',
            ],
            'DETAIL_TEXT_TYPE_ALLOW_CHANGE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'Y',
            ],
        ]));
    }

    private function ensureCombinedList(int $iblockId): void
    {
        $found = \CIBlock::GetList([], [
            'ID' => $iblockId,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (is_array($found) && (string) $found['LIST_MODE'] === \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED) {
            return;
        }

        $iblock = new \CIBlock();
        if (!$iblock->Update($iblockId, ['LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED])) {
            throw new RuntimeException('List mode was not set. ' . $this->lastError($iblock->LAST_ERROR));
        }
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

    /**
     * @param array<string, mixed> $field
     */
    private function ensureSectionField(int $iblockId, array $field): void
    {
        $entityId = 'IBLOCK_' . $iblockId . '_SECTION';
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
            throw new RuntimeException($field['FIELD_NAME'] . ' was not created. ' . $this->lastError(''));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function linkProperty(): array
    {
        return [
            'NAME' => $this->phrase('BELVEB_RESOURCES_PROP_LINK'),
            'CODE' => 'LINK',
            'HINT' => $this->phrase('BELVEB_RESOURCES_PROP_LINK_HINT'),
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => 100,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function authProperty(): array
    {
        return [
            'NAME' => $this->phrase('BELVEB_RESOURCES_PROP_AUTH'),
            'CODE' => 'AUTH_REQUIRED',
            'PROPERTY_TYPE' => 'L',
            'LIST_TYPE' => 'C',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => 200,
            'VALUES' => [
                [
                    'VALUE' => $this->phrase('BELVEB_RESOURCES_PROP_AUTH_YES'),
                    'XML_ID' => 'Y',
                    'DEF' => 'N',
                    'SORT' => 100,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function iconProperty(): array
    {
        return [
            'NAME' => $this->phrase('BELVEB_RESOURCES_PROP_ICON'),
            'CODE' => 'ICON',
            'HINT' => $this->phrase('BELVEB_RESOURCES_PROP_ICON_HINT'),
            'PROPERTY_TYPE' => 'F',
            'FILE_TYPE' => 'svg,png,jpg,jpeg,webp,gif',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => 400,
        ];
    }

    private function ensurePageKind(int $iblockId): void
    {
        $fields = $this->pageKindProperty();
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'LANDING',
        ])->Fetch();
        $property = new \CIBlockProperty();
        if (!is_array($found)) {
            $fields['IBLOCK_ID'] = $iblockId;
            $id = $property->Add($fields);
            if (!$id) {
                throw new RuntimeException('LANDING was not created. ' . $property->LAST_ERROR);
            }
            $propertyId = (int) $id;
        } else {
            $propertyId = (int) $found['ID'];
            if (!$property->Update($propertyId, [
                'NAME' => $fields['NAME'],
                'HINT' => $fields['HINT'],
                'LIST_TYPE' => 'L',
                'FILTRABLE' => 'Y',
            ])) {
                throw new RuntimeException('LANDING was not updated. ' . $property->LAST_ERROR);
            }
        }

        $enums = [];
        $list = \CIBlockPropertyEnum::GetList(['SORT' => 'ASC'], ['PROPERTY_ID' => $propertyId]);
        while ($row = $list->Fetch()) {
            $enums[(string) $row['XML_ID']] = $row;
        }
        if (isset($enums['Y']) && !isset($enums[Resources\LandingPage::KIND_PAGE])) {
            $updated = \CIBlockPropertyEnum::Update((int) $enums['Y']['ID'], [
                'VALUE' => $this->phrase('BELVEB_RESOURCES_PROP_LANDING_PAGE'),
                'XML_ID' => Resources\LandingPage::KIND_PAGE,
                'DEF' => 'N',
                'SORT' => 300,
            ]);
            if (!$updated) {
                throw new RuntimeException('LANDING page value was not updated.');
            }
            $enums[Resources\LandingPage::KIND_PAGE] = ['ID' => $enums['Y']['ID']];
            unset($enums['Y']);
        }

        foreach ($fields['VALUES'] as $value) {
            $xmlId = (string) $value['XML_ID'];
            if (isset($enums[$xmlId])) {
                $updated = \CIBlockPropertyEnum::Update((int) $enums[$xmlId]['ID'], [
                    'VALUE' => $value['VALUE'],
                    'XML_ID' => $xmlId,
                    'DEF' => $value['DEF'],
                    'SORT' => $value['SORT'],
                ]);
                if (!$updated) {
                    throw new RuntimeException('LANDING value was not updated. ' . $xmlId);
                }
                continue;
            }
            $added = \CIBlockPropertyEnum::Add([
                'PROPERTY_ID' => $propertyId,
                'VALUE' => $value['VALUE'],
                'XML_ID' => $xmlId,
                'DEF' => $value['DEF'],
                'SORT' => $value['SORT'],
            ]);
            if (!$added) {
                throw new RuntimeException('LANDING value was not created. ' . $xmlId);
            }
            $enums[$xmlId] = ['ID' => $added];
        }

        $this->fillEmptyPageKind(
            $iblockId,
            $propertyId,
            (int) $enums[Resources\LandingPage::KIND_TEXT]['ID'],
            (int) $enums[Resources\LandingPage::KIND_PAGE]['ID']
        );
    }

    private function fillEmptyPageKind(int $iblockId, int $propertyId, int $textId, int $pageId): void
    {
        $root = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $rows = \CIBlockElement::GetList(
            ['ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'CODE', 'PROPERTY_LANDING']
        );
        while ($row = $rows->Fetch()) {
            if ((string) ($row['PROPERTY_LANDING_ENUM_ID'] ?? '') !== '') {
                continue;
            }
            $code = trim((string) ($row['CODE'] ?? ''));
            if (!Resources\LandingPage::code($code)) {
                continue;
            }
            $directory = $root . '/resources/' . $code;
            $enumId = is_dir($directory) ? $pageId : $textId;
            \CIBlockElement::SetPropertyValuesEx((int) $row['ID'], $iblockId, [
                $propertyId => $enumId,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function pageKindProperty(): array
    {
        return [
            'NAME' => $this->phrase('BELVEB_RESOURCES_PROP_LANDING'),
            'CODE' => 'LANDING',
            'HINT' => $this->phrase('BELVEB_RESOURCES_PROP_LANDING_HINT'),
            'PROPERTY_TYPE' => 'L',
            'LIST_TYPE' => 'L',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => 500,
            'VALUES' => [
                [
                    'VALUE' => $this->phrase('BELVEB_RESOURCES_PROP_LANDING_EXTERNAL'),
                    'XML_ID' => Resources\LandingPage::KIND_EXTERNAL,
                    'DEF' => 'Y',
                    'SORT' => 100,
                ],
                [
                    'VALUE' => $this->phrase('BELVEB_RESOURCES_PROP_LANDING_TEXT'),
                    'XML_ID' => Resources\LandingPage::KIND_TEXT,
                    'DEF' => 'N',
                    'SORT' => 200,
                ],
                [
                    'VALUE' => $this->phrase('BELVEB_RESOURCES_PROP_LANDING_PAGE'),
                    'XML_ID' => Resources\LandingPage::KIND_PAGE,
                    'DEF' => 'N',
                    'SORT' => 300,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function markerProperty(): array
    {
        return [
            'NAME' => $this->phrase('BELVEB_RESOURCES_PROP_MARKER'),
            'CODE' => 'MARKER',
            'HINT' => $this->phrase('BELVEB_RESOURCES_PROP_MARKER_HINT'),
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => 300,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function colorField(string $name, string $label, string $help, string $default, int $sort): array
    {
        $labels = ['ru' => $label];

        return [
            'FIELD_NAME' => $name,
            'USER_TYPE_ID' => 'string',
            'XML_ID' => $name,
            'SORT' => $sort,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'N',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'DEFAULT_VALUE' => $default,
                'SIZE' => 7,
                'ROWS' => 1,
                'MIN_LENGTH' => 0,
                'MAX_LENGTH' => 7,
                'REGEXP' => '',
            ],
            'HELP_MESSAGE' => ['ru' => $help],
            'EDIT_FORM_LABEL' => $labels,
            'LIST_COLUMN_LABEL' => $labels,
            'LIST_FILTER_LABEL' => $labels,
        ];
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
            throw new RuntimeException('No active site for the resources iblock');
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
