<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the charity iblock in the portal resources type. A second run adds only missing fields.
 */
final class CharityIblockInstaller
{
    public const TYPE_ID = 'belveb_resources';

    public const IBLOCK_CODE = 'charity';

    private const API_CODE = 'Charity';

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
        $this->movePeriodToActivity($id);
        $this->deleteProperty($id, 'DATE_START');
        $this->deleteProperty($id, 'DATE_END');
        $this->deleteProperty($id, 'DEADLINE');
        $this->deleteProperty($id, 'APPEAL_SIZE');
        $this->deleteProperty($id, 'LEAFLET_SIZE');
        $this->ensureProperty($id, $this->statusProperty());
        $this->ensureProperty($id, $this->fileProperty(
            'APPEAL',
            'BELVEB_CHARITY_PROP_APPEAL',
            'BELVEB_CHARITY_PROP_APPEAL_HINT',
            500
        ));
        $this->ensureProperty($id, $this->fileProperty(
            'LEAFLET',
            'BELVEB_CHARITY_PROP_LEAFLET',
            'BELVEB_CHARITY_PROP_LEAFLET_HINT',
            600
        ));
        $this->ensureProperty($id, $this->stringProperty(
            'INFO_LINK',
            'BELVEB_CHARITY_PROP_INFO_LINK',
            'BELVEB_CHARITY_PROP_INFO_LINK_HINT',
            700
        ));

        return [
            'id' => $id,
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_CHARITY_CREATED' : 'BELVEB_CHARITY_EXISTS'),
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
                    'NAME' => $this->phrase('BELVEB_CHARITY_IBLOCK_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_CHARITY_IBLOCK_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_CHARITY_IBLOCK_TYPE_ELEMENT'),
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
            'NAME' => $this->phrase('BELVEB_CHARITY_IBLOCK_NAME'),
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
            'LIST_PAGE_URL' => '#SITE_DIR#resources/blagotvoritelnost/',
            'DETAIL_PAGE_URL' => '',
            'SECTION_PAGE_URL' => '',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $this->lastError($iblock->LAST_ERROR));
        }

        \CIBlock::SetFields((int) $id, [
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
            'PREVIEW_TEXT_TYPE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'text',
            ],
            'PREVIEW_TEXT_TYPE_ALLOW_CHANGE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'N',
            ],
            'PREVIEW_TEXT' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => '',
            ],
        ]);

        return (int) $id;
    }

    private function movePeriodToActivity(int $iblockId): void
    {
        $rows = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            false,
            ['ID', 'ACTIVE_FROM', 'ACTIVE_TO']
        );
        while ($row = $rows->Fetch()) {
            $fields = [];
            $start = $this->propertyValue($iblockId, (int) $row['ID'], 'DATE_START');
            $end = $this->propertyValue($iblockId, (int) $row['ID'], 'DATE_END');
            if ($start !== '' && (string) $row['ACTIVE_FROM'] === '') {
                $fields['ACTIVE_FROM'] = $start;
            }
            if ($end !== '' && (string) $row['ACTIVE_TO'] === '') {
                $fields['ACTIVE_TO'] = $end;
            }
            if ($fields === []) {
                continue;
            }

            $element = new \CIBlockElement();
            if (!$element->Update((int) $row['ID'], $fields)) {
                throw new RuntimeException('Activity dates were not saved. ' . $element->LAST_ERROR);
            }
        }
    }

    private function propertyValue(int $iblockId, int $elementId, string $code): string
    {
        $property = \CIBlockElement::GetProperty($iblockId, $elementId, [], ['CODE' => $code])->Fetch();
        if (!is_array($property) || !is_string($property['VALUE'])) {
            return '';
        }

        return $property['VALUE'];
    }

    private function deleteProperty(int $iblockId, string $code): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $code,
        ])->Fetch();
        if (!is_array($found)) {
            return;
        }

        if (!\CIBlockProperty::Delete((int) $found['ID'])) {
            throw new RuntimeException($code . ' was not deleted');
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
     * @return array<string, mixed>
     */
    private function statusProperty(): array
    {
        return [
            'NAME' => $this->phrase('BELVEB_CHARITY_PROP_STATUS'),
            'CODE' => 'STATUS',
            'PROPERTY_TYPE' => 'L',
            'LIST_TYPE' => 'L',
            'IS_REQUIRED' => 'Y',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => 100,
            'VALUES' => [
                [
                    'VALUE' => $this->phrase('BELVEB_CHARITY_PROP_STATUS_ACTIVE'),
                    'XML_ID' => 'active',
                    'DEF' => 'Y',
                    'SORT' => 100,
                ],
                [
                    'VALUE' => $this->phrase('BELVEB_CHARITY_PROP_STATUS_CLOSED'),
                    'XML_ID' => 'closed',
                    'DEF' => 'N',
                    'SORT' => 200,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fileProperty(string $code, string $namePhrase, string $hintPhrase, int $sort): array
    {
        return [
            'NAME' => $this->phrase($namePhrase),
            'CODE' => $code,
            'HINT' => $this->phrase($hintPhrase),
            'PROPERTY_TYPE' => 'F',
            'FILE_TYPE' => 'pdf',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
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
            throw new RuntimeException($this->phrase('BELVEB_CHARITY_NO_SITE'));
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
