<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the leisure iblock in the portal resources type. A second run adds only missing fields.
 */
final class LeisureIblockInstaller
{
    public const TYPE_ID = 'belveb_resources';

    public const IBLOCK_CODE = 'leisure';

    private const API_CODE = 'Leisure';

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

        $this->ensureFields($id);
        $this->deleteProperty($id, 'EVENT_DATE');
        $this->ensureProperty($id, $this->dateTimeProperty('DATE_START', 'BELVEB_LEISURE_PROP_DATE_START', 'BELVEB_LEISURE_PROP_DATE_START_HINT', 100));
        $this->ensureProperty($id, $this->dateTimeProperty('DATE_END', 'BELVEB_LEISURE_PROP_DATE_END', 'BELVEB_LEISURE_PROP_DATE_END_HINT', 150));
        $this->ensureProperty($id, $this->stringProperty('PLACE', 'BELVEB_LEISURE_PROP_PLACE', 'BELVEB_LEISURE_PROP_PLACE_HINT', 200));
        $this->ensureProperty($id, $this->stringProperty('PRICE', 'BELVEB_LEISURE_PROP_PRICE', 'BELVEB_LEISURE_PROP_PRICE_HINT', 300));
        $this->ensureProperty($id, $this->stringProperty('AGE', 'BELVEB_LEISURE_PROP_AGE', 'BELVEB_LEISURE_PROP_AGE_HINT', 400));
        $this->ensureProperty($id, $this->stringProperty('URL', 'BELVEB_LEISURE_PROP_URL', 'BELVEB_LEISURE_PROP_URL_HINT', 500));

        return [
            'id' => $id,
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_LEISURE_CREATED' : 'BELVEB_LEISURE_EXISTS'),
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
                    'NAME' => $this->phrase('BELVEB_LEISURE_IBLOCK_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_LEISURE_IBLOCK_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_LEISURE_IBLOCK_TYPE_ELEMENT'),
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
            'NAME' => $this->phrase('BELVEB_LEISURE_IBLOCK_NAME'),
            'CODE' => self::IBLOCK_CODE,
            'API_CODE' => self::API_CODE,
            'XML_ID' => self::IBLOCK_CODE,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 400,
            'GROUP_ID' => ['2' => 'R', '1' => 'X'],
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED,
            'LIST_PAGE_URL' => '#SITE_DIR#leisure/',
            'SECTION_PAGE_URL' => '#SITE_DIR#leisure/#SECTION_CODE#/',
            'DETAIL_PAGE_URL' => '#SITE_DIR#leisure/#SECTION_CODE#/#ELEMENT_CODE#/',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $iblock->LAST_ERROR);
        }

        return (int) $id;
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
            return;
        }

        $fields['IBLOCK_ID'] = $iblockId;
        $property = new \CIBlockProperty();
        if (!$property->Add($fields)) {
            throw new RuntimeException($fields['CODE'] . ' was not created. ' . $property->LAST_ERROR);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function deleteProperty(int $iblockId, string $code): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $code,
        ])->Fetch();
        if (!is_array($found)) {
            return;
        }
        \CIBlockProperty::Delete((int) $found['ID']);
    }

    /**
     * @return array<string, mixed>
     */
    private function dateTimeProperty(string $code, string $namePhrase, string $hintPhrase, int $sort): array
    {
        return [
            'NAME' => $this->phrase($namePhrase),
            'CODE' => $code,
            'HINT' => $this->phrase($hintPhrase),
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'DateTime',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => $sort,
        ];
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
            'FILTRABLE' => 'Y',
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
            throw new RuntimeException($this->phrase('BELVEB_LEISURE_NO_SITE'));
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
}
