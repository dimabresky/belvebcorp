<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\LeisureDates;
use Belveb\LeisureIblockInstaller;
use Bitrix\Main\Application;
use Bitrix\Main\Loader;

class BelvebLeisureHome extends CBitrixComponent
{
    private const CARD_LIMIT = 4;

    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['CACHE_TIME'] = max(0, (int) ($arParams['CACHE_TIME'] ?? 3600));
        $arParams['CACHE_TYPE'] = ($arParams['CACHE_TYPE'] ?? 'A') === 'N' ? 'N' : 'A';
        $arParams['CACHE_GROUPS'] = ($arParams['CACHE_GROUPS'] ?? 'Y') === 'N' ? 'N' : 'Y';
        $listUrl = (string) ($arParams['LIST_URL'] ?? '/leisure/');
        if (!str_starts_with($listUrl, '/leisure') || str_contains($listUrl, '..')) {
            $listUrl = '/leisure/';
        }
        $arParams['LIST_URL'] = $listUrl;

        return $arParams;
    }

    public function executeComponent(): void
    {
        if (!$this->startResultCache()) {
            return;
        }

        $this->arResult = [
            'LIST_URL' => (string) $this->arParams['LIST_URL'],
            'CARDS' => [],
        ];
        if (!Loader::includeModule('iblock')) {
            $this->abortResultCache();
            $this->includeComponentTemplate();

            return;
        }

        $iblockId = $this->iblockId();
        if ($iblockId <= 0) {
            $this->abortResultCache();
            $this->includeComponentTemplate();

            return;
        }

        $this->arResult['CARDS'] = $this->cards($iblockId);
        if (defined('BX_COMP_MANAGED_CACHE')) {
            Application::getInstance()->getTaggedCache()->registerTag('iblock_id_' . $iblockId);
        }
        $this->includeComponentTemplate();
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => LeisureIblockInstaller::TYPE_ID,
            'CODE' => LeisureIblockInstaller::IBLOCK_CODE,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($found) ? (int) $found['ID'] : 0;
    }

    /**
     * @return array<int, string>
     */
    private function sectionNames(int $iblockId): array
    {
        $names = [];
        $rows = \CIBlockSection::GetList(
            [],
            ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'Y'],
            false,
            ['ID', 'NAME']
        );
        while ($row = $rows->Fetch()) {
            $names[(int) $row['ID']] = (string) $row['NAME'];
        }

        return $names;
    }

    /**
     * @return list<array{URL: string, PHOTO: string, SECTION: string, NAME: string, WHEN: string, PLACE: string}>
     */
    private function cards(int $iblockId): array
    {
        $sections = $this->sectionNames($iblockId);
        $rows = \CIBlockElement::GetList(
            ['ACTIVE_FROM' => 'DESC', 'SORT' => 'ASC'],
            [
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'ACTIVE_DATE' => 'Y',
                'CHECK_PERMISSIONS' => 'Y',
            ],
            false,
            ['nTopCount' => self::CARD_LIMIT],
            [
                'ID',
                'NAME',
                'IBLOCK_SECTION_ID',
                'PREVIEW_PICTURE',
                'DETAIL_PAGE_URL',
                'PROPERTY_DATE_START',
                'PROPERTY_DATE_END',
                'PROPERTY_PLACE',
            ]
        );
        $cards = [];
        while ($row = $rows->GetNext()) {
            if (!is_array($row)) {
                continue;
            }
            $cards[] = $this->card($row, $sections);
        }

        return $cards;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, string> $sections
     * @return array{URL: string, PHOTO: string, SECTION: string, NAME: string, WHEN: string, PLACE: string}
     */
    private function card(array $row, array $sections): array
    {
        $url = (string) ($row['~DETAIL_PAGE_URL'] ?? '');
        if (!str_starts_with($url, '/leisure/') || str_contains($url, '..')) {
            $url = '';
        }
        $photo = '';
        $fileId = (int) ($row['PREVIEW_PICTURE'] ?? 0);
        if ($fileId > 0) {
            $path = (string) \CFile::GetPath($fileId);
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (str_starts_with($path, '/upload/') && !str_contains($path, '..') && in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
                $photo = $path;
            }
        }
        $sectionId = (int) ($row['IBLOCK_SECTION_ID'] ?? 0);

        return [
            'URL' => $url,
            'PHOTO' => $photo,
            'SECTION' => $sections[$sectionId] ?? '',
            'NAME' => trim((string) ($row['~NAME'] ?? '')),
            'WHEN' => LeisureDates::label(
                trim((string) ($row['~PROPERTY_DATE_START_VALUE'] ?? '')),
                trim((string) ($row['~PROPERTY_DATE_END_VALUE'] ?? ''))
            ),
            'PLACE' => trim((string) ($row['~PROPERTY_PLACE_VALUE'] ?? '')),
        ];
    }
}
