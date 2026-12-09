<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Departments\Access;
use Belveb\DiscountIblockInstaller;
use Bitrix\Main\Application;
use Bitrix\Main\Loader;

class BelvebDiscountHome extends CBitrixComponent
{
    private const CARD_LIMIT = 4;

    private const SECTION_LIMIT = 3;

    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['CACHE_TIME'] = max(0, (int) ($arParams['CACHE_TIME'] ?? 3600));
        $arParams['CACHE_TYPE'] = ($arParams['CACHE_TYPE'] ?? 'A') === 'N' ? 'N' : 'A';
        $arParams['CACHE_GROUPS'] = ($arParams['CACHE_GROUPS'] ?? 'Y') === 'N' ? 'N' : 'Y';

        return $arParams;
    }

    public function executeComponent(): void
    {
        $back = (string) $this->request->getRequestUri();
        if ($back === '' || str_contains($back, '://') || str_starts_with($back, '//')) {
            $back = '/';
        }

        if (!Access::canView()) {
            $this->arResult = [
                'GUEST' => true,
                'AUTH_URL' => '/auth/?backurl=' . rawurlencode($back),
                'SECTIONS' => [],
                'GROUPS' => [],
            ];
            $this->includeComponentTemplate();

            return;
        }

        if (!$this->startResultCache()) {
            return;
        }

        $this->arResult = [
            'SECTIONS' => [],
            'GROUPS' => ['' => []],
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

        $sections = $this->sections($iblockId);
        $groups = ['' => $this->cards($iblockId, 0)];
        foreach ($sections as $section) {
            $groups[$section['CODE']] = $this->cards($iblockId, $section['ID']);
        }

        $this->arResult = [
            'GUEST' => false,
            'AUTH_URL' => '',
            'SECTIONS' => $sections,
            'GROUPS' => $groups,
        ];
        if (defined('BX_COMP_MANAGED_CACHE')) {
            Application::getInstance()->getTaggedCache()->registerTag('iblock_id_' . $iblockId);
        }
        $this->includeComponentTemplate();
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => DiscountIblockInstaller::TYPE_ID,
            'CODE' => DiscountIblockInstaller::IBLOCK_CODE,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($found) ? (int) $found['ID'] : 0;
    }

    /**
     * @return list<array{ID: int, CODE: string, NAME: string, SORT: int}>
     */
    private function sections(int $iblockId): array
    {
        $picked = $this->pickedSections();
        if ($picked === []) {
            return [];
        }

        $sections = [];
        $rows = \CIBlockSection::GetList(
            [],
            ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'Y'],
            false,
            ['ID', 'NAME', 'CODE']
        );
        while ($row = $rows->Fetch()) {
            $code = (string) ($row['CODE'] ?? '');
            if (!isset($picked[$code])) {
                continue;
            }
            $sections[] = [
                'ID' => (int) $row['ID'],
                'CODE' => $code,
                'NAME' => (string) $row['NAME'],
                'SORT' => $picked[$code],
            ];
        }
        usort($sections, static function (array $left, array $right): int {
            return $left['SORT'] <=> $right['SORT'] ?: strcmp($left['NAME'], $right['NAME']);
        });

        return array_slice($sections, 0, self::SECTION_LIMIT);
    }

    /**
     * @return array<string, int>
     */
    private function pickedSections(): array
    {
        $picked = [];
        for ($index = 1; $index <= self::SECTION_LIMIT; $index++) {
            $code = strtolower(trim((string) ($this->arParams['SECTION_' . $index] ?? '')));
            if (preg_match('/^[a-z0-9-]+$/', $code) !== 1 || isset($picked[$code])) {
                continue;
            }
            $sort = trim((string) ($this->arParams['SECTION_' . $index . '_SORT'] ?? ''));
            $picked[$code] = $sort === '' ? 500 : (int) $sort;
        }

        return $picked;
    }

    /**
     * @return list<array{URL: string, LOGO: string, ORGANIZATION: string, DISCOUNT: string, UNTIL: string}>
     */
    private function cards(int $iblockId, int $sectionId): array
    {
        $filter = [
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'ACTIVE_DATE' => 'Y',
            'CHECK_PERMISSIONS' => 'Y',
        ];
        if ($sectionId > 0) {
            $filter['SECTION_ID'] = $sectionId;
            $filter['INCLUDE_SUBSECTIONS'] = 'N';
        }

        $rows = \CIBlockElement::GetList(
            ['ACTIVE_FROM' => 'DESC', 'ID' => 'DESC'],
            $filter,
            false,
            ['nTopCount' => self::CARD_LIMIT],
            ['ID', 'PREVIEW_PICTURE', 'DETAIL_PAGE_URL', 'PROPERTY_ORGANIZATION', 'PROPERTY_DISCOUNT', 'PROPERTY_VALID_TO']
        );
        $cards = [];
        while ($row = $rows->GetNext()) {
            $card = $this->card($row);
            if ($card === null) {
                continue;
            }
            $cards[] = $card;
        }

        return $cards;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{URL: string, LOGO: string, ORGANIZATION: string, DISCOUNT: string, UNTIL: string}|null
     */
    private function card(array $row): ?array
    {
        $organization = trim((string) ($row['~PROPERTY_ORGANIZATION_VALUE'] ?? ''));
        $discount = trim((string) ($row['~PROPERTY_DISCOUNT_VALUE'] ?? ''));
        $until = trim((string) ($row['~PROPERTY_VALID_TO_VALUE'] ?? ''));
        if ($organization === '' && $discount === '') {
            return null;
        }
        $url = (string) ($row['~DETAIL_PAGE_URL'] ?? '');
        if (!str_starts_with($url, '/discount/') || str_contains($url, '..')) {
            $url = '';
        }
        $logo = '';
        $fileId = (int) ($row['PREVIEW_PICTURE'] ?? 0);
        if ($fileId > 0) {
            $path = (string) \CFile::GetPath($fileId);
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (str_starts_with($path, '/upload/') && !str_contains($path, '..') && in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
                $logo = $path;
            }
        }

        return [
            'URL' => $url,
            'LOGO' => $logo,
            'ORGANIZATION' => $organization,
            'DISCOUNT' => $discount,
            'UNTIL' => $until,
        ];
    }
}
