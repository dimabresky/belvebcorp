<?php

namespace Belveb;

use Belveb\News\Views;
use Bitrix\Iblock\PropertyTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Creates the news iblock type, the news iblock and the daily view table.
 * A second run adds only what is missing.
 */
final class NewsIblockInstaller
{
    public const TYPE_ID = 'belveb_news';

    public const IBLOCK_CODE = 'news';

    public const AUTHOR_CODE = 'AUTHOR';

    private const API_CODE = 'BelvebNews';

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
        $this->ensureFields($id);
        $this->ensureProperty($id);
        Views::ensureTable();

        return [
            'id' => $id,
            'created' => $created,
            'message' => (string) Loc::getMessage($created ? 'BELVEB_NEWS_CREATED' : 'BELVEB_NEWS_EXISTS'),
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
            'SORT' => 300,
            'LANG' => [
                'ru' => [
                    'NAME' => (string) Loc::getMessage('BELVEB_NEWS_TYPE_NAME'),
                    'SECTION_NAME' => (string) Loc::getMessage('BELVEB_NEWS_TYPE_SECTION'),
                    'ELEMENT_NAME' => (string) Loc::getMessage('BELVEB_NEWS_TYPE_ELEMENT'),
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
            'NAME' => (string) Loc::getMessage('BELVEB_NEWS_IBLOCK_NAME'),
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
            'INDEX_ELEMENT' => 'Y',
            'INDEX_SECTION' => 'Y',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED,
            'LIST_PAGE_URL' => '#SITE_DIR#news/',
            'SECTION_PAGE_URL' => '#SITE_DIR#news/#SECTION_CODE#/',
            'DETAIL_PAGE_URL' => '#SITE_DIR#news/#SECTION_CODE#/#ELEMENT_CODE#/',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $iblock->LAST_ERROR);
        }

        $this->ensureFields((int) $id);

        return (int) $id;
    }

    private function ensureFields(int $iblockId): void
    {
        $current = \CIBlock::GetFields($iblockId);
        if (!is_array($current)) {
            $current = [];
        }

        \CIBlock::SetFields($iblockId, array_replace_recursive($current, [
            'IBLOCK_SECTION' => [
                'IS_REQUIRED' => 'Y',
            ],
            'CODE' => [
                'IS_REQUIRED' => 'Y',
                'DEFAULT_VALUE' => [
                    'UNIQUE' => 'Y',
                    'TRANSLITERATION' => 'Y',
                    'TRANS_LEN' => 100,
                    'TRANS_CASE' => 'L',
                    'TRANS_SPACE' => '-',
                    'TRANS_OTHER' => '-',
                    'TRANS_EAT' => 'Y',
                    'USE_GOOGLE' => 'N',
                ],
            ],
            'SECTION_CODE' => [
                'IS_REQUIRED' => 'Y',
                'DEFAULT_VALUE' => [
                    'UNIQUE' => 'Y',
                    'TRANSLITERATION' => 'Y',
                    'TRANS_LEN' => 100,
                    'TRANS_CASE' => 'L',
                    'TRANS_SPACE' => '-',
                    'TRANS_OTHER' => '-',
                    'TRANS_EAT' => 'Y',
                ],
            ],
            'DETAIL_TEXT_TYPE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'html',
            ],
        ]));
    }

    private function ensureCombinedList(int $iblockId): void
    {
        $iblock = new \CIBlock();
        $iblock->Update($iblockId, [
            'LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED,
        ]);
    }

    private function ensureProperty(int $iblockId): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => self::AUTHOR_CODE,
        ])->Fetch();
        if (is_array($found)) {
            return;
        }

        $property = new \CIBlockProperty();
        $id = $property->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => (string) Loc::getMessage('BELVEB_NEWS_PROP_AUTHOR'),
            'CODE' => self::AUTHOR_CODE,
            'PROPERTY_TYPE' => PropertyTable::TYPE_STRING,
            'USER_TYPE' => PropertyTable::USER_TYPE_USER,
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => 100,
        ]);
        if (!$id) {
            throw new RuntimeException('AUTHOR was not created. ' . $property->LAST_ERROR);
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
            throw new RuntimeException((string) Loc::getMessage('BELVEB_NEWS_NO_SITE'));
        }

        return $sites;
    }
}
