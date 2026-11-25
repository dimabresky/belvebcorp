<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the award categories iblock once. A second run adds only missing fields.
 */
final class AwardCategoriesIblockInstaller
{
    private const TYPE_ID = 'belveb_awards';

    private const IBLOCK_CODE = 'belveb_award_categories';

    private const API_CODE = 'AwardCategories';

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
        foreach ($this->properties() as $property) {
            $this->ensureProperty($id, $property);
        }

        return [
            'id' => $id,
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_AWARDS_CREATED' : 'BELVEB_AWARDS_EXISTS'),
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
            'SECTIONS' => 'N',
            'IN_RSS' => 'N',
            'SORT' => 500,
            'LANG' => [
                'ru' => [
                    'NAME' => $this->phrase('BELVEB_AWARDS_IBLOCK_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_AWARDS_IBLOCK_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_AWARDS_IBLOCK_TYPE_ELEMENT'),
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
            'NAME' => $this->phrase('BELVEB_AWARDS_IBLOCK_NAME'),
            'CODE' => self::IBLOCK_CODE,
            'API_CODE' => self::API_CODE,
            'XML_ID' => self::IBLOCK_CODE,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 500,
            'GROUP_ID' => ['2' => 'R', '1' => 'X'],
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED,
            'LIST_PAGE_URL' => '',
            'DETAIL_PAGE_URL' => '',
            'SECTION_PAGE_URL' => '',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $this->lastError($iblock->LAST_ERROR));
        }

        \CIBlock::SetFields((int) $id, [
            'CODE' => [
                'IS_REQUIRED' => 'Y',
                'DEFAULT_VALUE' => [
                    'UNIQUE' => 'Y',
                    'TRANSLITERATION' => 'N',
                    'TRANS_LEN' => 100,
                    'TRANS_CASE' => 'L',
                    'TRANS_SPACE' => '_',
                    'TRANS_OTHER' => '_',
                    'TRANS_EAT' => 'Y',
                    'USE_GOOGLE' => 'N',
                ],
            ],
            'PREVIEW_TEXT_TYPE' => [
                'DEFAULT_VALUE' => 'text',
            ],
            'DETAIL_TEXT_TYPE' => [
                'DEFAULT_VALUE' => 'text',
            ],
        ]);

        return (int) $id;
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
     * @return list<array<string, mixed>>
     */
    private function properties(): array
    {
        return [
            [
                'NAME' => $this->phrase('BELVEB_AWARDS_PROP_LABEL_TITLE'),
                'CODE' => 'LABEL_TITLE',
                'HINT' => $this->phrase('BELVEB_AWARDS_PROP_LABEL_TITLE_HINT'),
                'PROPERTY_TYPE' => 'S',
                'IS_REQUIRED' => 'Y',
                'MULTIPLE' => 'N',
                'SORT' => 100,
            ],
            [
                'NAME' => $this->phrase('BELVEB_AWARDS_PROP_LABEL_IMG'),
                'CODE' => 'LABEL_IMG',
                'HINT' => $this->phrase('BELVEB_AWARDS_PROP_LABEL_IMG_HINT'),
                'PROPERTY_TYPE' => 'F',
                'FILE_TYPE' => 'svg,png,jpg,jpeg,webp',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'SORT' => 200,
            ],
            [
                'NAME' => $this->phrase('BELVEB_AWARDS_PROP_BANNER_IMG'),
                'CODE' => 'BANNER_IMG',
                'HINT' => $this->phrase('BELVEB_AWARDS_PROP_BANNER_IMG_HINT'),
                'PROPERTY_TYPE' => 'F',
                'FILE_TYPE' => 'png,jpg,jpeg,webp,svg',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'SORT' => 300,
            ],
            [
                'NAME' => $this->phrase('BELVEB_AWARDS_PROP_CARD_IMG'),
                'CODE' => 'CARD_IMG',
                'HINT' => $this->phrase('BELVEB_AWARDS_PROP_CARD_IMG_HINT'),
                'PROPERTY_TYPE' => 'F',
                'FILE_TYPE' => 'png,jpg,jpeg,webp,svg',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'SORT' => 350,
            ],
            [
                'NAME' => $this->phrase('BELVEB_AWARDS_PROP_BANNER_TITLE'),
                'CODE' => 'BANNER_TITLE',
                'HINT' => $this->phrase('BELVEB_AWARDS_PROP_BANNER_TITLE_HINT'),
                'PROPERTY_TYPE' => 'S',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'SORT' => 400,
            ],
            [
                'NAME' => $this->phrase('BELVEB_AWARDS_PROP_BANNER_TIZER'),
                'CODE' => 'BANNER_TIZER',
                'HINT' => $this->phrase('BELVEB_AWARDS_PROP_BANNER_TIZER_HINT'),
                'PROPERTY_TYPE' => 'S',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'SORT' => 500,
            ],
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
            throw new RuntimeException('No active site for the award categories iblock');
        }

        return $sites;
    }

    /**
     * @param array<string, string> $replace
     */
    private function phrase(string $code, array $replace = []): string
    {
        $message = Loc::getMessage($code, $replace);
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
