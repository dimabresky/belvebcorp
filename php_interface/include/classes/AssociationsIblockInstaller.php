<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the associations iblock in the portal resources type. A second run adds only missing fields.
 */
final class AssociationsIblockInstaller
{
    public const TYPE_ID = 'belveb_resources';

    public const IBLOCK_CODE = 'associations';

    private const API_CODE = 'Associations';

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

        $this->ensurePageUrls($id);
        $this->ensureCombinedList($id);
        $this->ensureFields($id);
        $this->ensureProperty($id, $this->stringProperty('SHORT_NAME', 'BELVEB_ASSOCIATIONS_PROP_SHORT_NAME', 'BELVEB_ASSOCIATIONS_PROP_SHORT_NAME_HINT', 100));
        $this->ensureProperty($id, $this->stringProperty('BADGE_BG', 'BELVEB_ASSOCIATIONS_PROP_BADGE_BG', 'BELVEB_ASSOCIATIONS_PROP_BADGE_BG_HINT', 200));
        $this->ensureProperty($id, $this->fileProperty('ICON', 'BELVEB_ASSOCIATIONS_PROP_ICON', 'BELVEB_ASSOCIATIONS_PROP_ICON_HINT', 'svg,png,jpg,jpeg,webp', 300));
        $this->ensureProperty($id, $this->fileProperty('CHAIR_PHOTO', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_PHOTO', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_PHOTO_HINT', 'jpg,jpeg,png,webp', 400));
        $this->ensureProperty($id, $this->stringProperty('CHAIR_NAME', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_NAME', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_NAME_HINT', 500));
        $this->ensureProperty($id, $this->stringProperty('CHAIR_POSITION', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_POSITION', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_POSITION_HINT', 600));
        $this->ensureProperty($id, $this->stringProperty('CHAIR_PHONE', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_PHONE', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_PHONE_HINT', 700));
        $this->ensureProperty($id, $this->stringProperty('CHAIR_EMAIL', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_EMAIL', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_EMAIL_HINT', 720));
        $this->ensureProperty($id, $this->textProperty('CHAIR_ABOUT', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_ABOUT', 'BELVEB_ASSOCIATIONS_PROP_CHAIR_ABOUT_HINT', 740));
        $this->ensureProperty($id, $this->fileProperty('JOIN_FILE', 'BELVEB_ASSOCIATIONS_PROP_JOIN_FILE', 'BELVEB_ASSOCIATIONS_PROP_JOIN_FILE_HINT', 'pdf,doc,docx', 760));
        $this->ensureProperty($id, $this->textProperty('JOIN_TEXT', 'BELVEB_ASSOCIATIONS_PROP_JOIN_TEXT', 'BELVEB_ASSOCIATIONS_PROP_JOIN_TEXT_HINT', 800));
        $this->ensureProperty($id, $this->stringProperty('APPLY_EMAIL', 'BELVEB_ASSOCIATIONS_PROP_APPLY_EMAIL', 'BELVEB_ASSOCIATIONS_PROP_APPLY_EMAIL_HINT', 900));
        $this->ensureProperty($id, $this->fileProperty('APPLY_URL', 'BELVEB_ASSOCIATIONS_PROP_APPLY_URL', 'BELVEB_ASSOCIATIONS_PROP_APPLY_URL_HINT', 'pdf,doc,docx', 950));
        $this->ensureProperty($id, $this->fileProperty('DEPUTY_PHOTO', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_PHOTO', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_PHOTO_HINT', 'jpg,jpeg,png,webp', 1000));
        $this->ensureProperty($id, $this->stringProperty('DEPUTY_NAME', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_NAME', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_NAME_HINT', 1100));
        $this->ensureProperty($id, $this->stringProperty('DEPUTY_POSITION', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_POSITION', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_POSITION_HINT', 1200));
        $this->ensureProperty($id, $this->stringProperty('DEPUTY_PHONE', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_PHONE', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_PHONE_HINT', 1300));
        $this->ensureProperty($id, $this->stringProperty('DEPUTY_EMAIL', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_EMAIL', 'BELVEB_ASSOCIATIONS_PROP_DEPUTY_EMAIL_HINT', 1400));
        $this->ensureProperty($id, $this->groupProperty());

        return [
            'id' => $id,
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_ASSOCIATIONS_CREATED' : 'BELVEB_ASSOCIATIONS_EXISTS'),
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
                    'NAME' => $this->phrase('BELVEB_ASSOCIATIONS_IBLOCK_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_ASSOCIATIONS_IBLOCK_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_ASSOCIATIONS_IBLOCK_TYPE_ELEMENT'),
                ],
            ],
        ]);
        if ($added !== self::TYPE_ID && $added !== true) {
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
            'NAME' => $this->phrase('BELVEB_ASSOCIATIONS_IBLOCK_NAME'),
            'CODE' => self::IBLOCK_CODE,
            'API_CODE' => self::API_CODE,
            'XML_ID' => self::IBLOCK_CODE,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 300,
            'GROUP_ID' => ['2' => 'R', '1' => 'X'],
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED,
            'LIST_PAGE_URL' => '#SITE_DIR#about/obedineniya/',
            'DETAIL_PAGE_URL' => '#SITE_DIR#about/obedineniya/#ELEMENT_CODE#/',
            'SECTION_PAGE_URL' => '',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $this->lastError($iblock->LAST_ERROR));
        }

        return (int) $id;
    }

    private function ensurePageUrls(int $iblockId): void
    {
        $iblock = new \CIBlock();
        $updated = $iblock->Update($iblockId, [
            'LIST_PAGE_URL' => '#SITE_DIR#about/obedineniya/',
            'DETAIL_PAGE_URL' => '#SITE_DIR#about/obedineniya/#ELEMENT_CODE#/',
        ]);
        if (!$updated) {
            throw new RuntimeException('Iblock urls were not updated. ' . $this->lastError($iblock->LAST_ERROR));
        }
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

    private function ensureFields(int $iblockId): void
    {
        \CIBlock::SetFields($iblockId, [
            'CODE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => [
                    'UNIQUE' => 'Y',
                    'TRANSLITERATION' => 'N',
                    'TRANS_LEN' => 100,
                    'TRANS_CASE' => 'L',
                    'TRANS_SPACE' => '-',
                    'TRANS_OTHER' => '-',
                    'TRANS_EAT' => 'Y',
                    'USE_GOOGLE' => 'N',
                ],
            ],
            'PREVIEW_TEXT' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => '',
            ],
            'DETAIL_TEXT' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => '',
            ],
        ]);
        IblockHtmlText::ensure($iblockId);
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
            $this->alignFileProperty($iblockId, $found, $fields);
            $this->alignGroupHint($found, $fields);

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
     * @param array<string, mixed> $found
     * @param array<string, mixed> $fields
     */
    private function alignFileProperty(int $iblockId, array $found, array $fields): void
    {
        if (($fields['PROPERTY_TYPE'] ?? '') !== 'F' || ($fields['CODE'] ?? '') !== 'APPLY_URL') {
            return;
        }
        $type = (string) ($found['PROPERTY_TYPE'] ?? '');
        $fileType = (string) ($found['FILE_TYPE'] ?? '');
        if ($type === 'F' && $fileType === (string) $fields['FILE_TYPE']) {
            return;
        }
        if ($type !== 'F') {
            $this->clearProperty($iblockId, 'APPLY_URL');
        }
        $property = new \CIBlockProperty();
        $updated = $property->Update((int) $found['ID'], [
            'IBLOCK_ID' => $iblockId,
            'NAME' => $fields['NAME'],
            'HINT' => $fields['HINT'],
            'PROPERTY_TYPE' => 'F',
            'FILE_TYPE' => $fields['FILE_TYPE'],
        ]);
        if (!$updated) {
            throw new RuntimeException('APPLY_URL was not updated. ' . $property->LAST_ERROR);
        }
    }

    /**
     * @param array<string, mixed> $found
     * @param array<string, mixed> $fields
     */
    private function alignGroupHint(array $found, array $fields): void
    {
        if (($fields['CODE'] ?? '') !== 'GROUPS') {
            return;
        }
        $hint = (string) ($fields['HINT'] ?? '');
        if ($hint === '' || (string) ($found['HINT'] ?? '') === $hint) {
            return;
        }
        $property = new \CIBlockProperty();
        if (!$property->Update((int) $found['ID'], ['HINT' => $hint])) {
            throw new RuntimeException('GROUPS hint was not updated. ' . $property->LAST_ERROR);
        }
    }

    private function clearProperty(int $iblockId, string $code): void
    {
        $rows = \CIBlockElement::GetList(
            ['ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID']
        );
        while ($row = $rows->Fetch()) {
            \CIBlockElement::SetPropertyValuesEx((int) $row['ID'], $iblockId, [$code => '']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function stringProperty(string $code, string $namePhrase, string $hintPhrase, int $sort): array
    {
        return [
            'NAME' => $this->phrase($namePhrase),
            'CODE' => $code,
            'HINT' => $this->phrase($hintPhrase),
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => $sort,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function textProperty(string $code, string $namePhrase, string $hintPhrase, int $sort): array
    {
        return [
            'NAME' => $this->phrase($namePhrase),
            'CODE' => $code,
            'HINT' => $this->phrase($hintPhrase),
            'PROPERTY_TYPE' => 'S',
            'ROW_COUNT' => 4,
            'COL_COUNT' => 60,
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => $sort,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function groupProperty(): array
    {
        return [
            'NAME' => $this->phrase('BELVEB_ASSOCIATIONS_PROP_GROUPS'),
            'CODE' => 'GROUPS',
            'HINT' => $this->phrase('BELVEB_ASSOCIATIONS_PROP_GROUPS_HINT'),
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'belveb_association_group',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'Y',
            'MULTIPLE_CNT' => 1,
            'WITH_DESCRIPTION' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => 1500,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fileProperty(string $code, string $namePhrase, string $hintPhrase, string $types, int $sort): array
    {
        return [
            'NAME' => $this->phrase($namePhrase),
            'CODE' => $code,
            'HINT' => $this->phrase($hintPhrase),
            'PROPERTY_TYPE' => 'F',
            'FILE_TYPE' => $types,
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => $sort,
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
            throw new RuntimeException($this->phrase('BELVEB_ASSOCIATIONS_NO_SITE'));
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
