<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\ResourceIcon;
use Belveb\ResourcesFavorites;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\Model\Section;
use Bitrix\Main\Loader;

class BelvebResourcesSidebar extends CBitrixComponent
{
    public function executeComponent(): void
    {
        $this->arResult = [
            'IBLOCK_ID' => 0,
            'ITEMS' => [],
        ];
        if (!Loader::includeModule('iblock')) {
            $this->includeComponentTemplate();

            return;
        }

        $iblockId = $this->iblockId();
        if ($iblockId <= 0) {
            $this->includeComponentTemplate();

            return;
        }

        $this->arResult = [
            'IBLOCK_ID' => $iblockId,
            'ITEMS' => $this->items($iblockId, ResourcesFavorites::ids()),
        ];
        $this->includeComponentTemplate();
    }

    private function iblockId(): int
    {
        $row = IblockTable::getList([
            'filter' => [
                '=CODE' => 'belveb_resources',
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    /**
     * Newest star first: the field appends an id, the sidebar shows that id at the top.
     *
     * @param list<int> $ids
     * @return list<array{ID: int, NAME: string, SHORT: string, ICON: string, HREF: string, BLANK: bool, BG: string, TEXT: string}>
     */
    private function items(int $iblockId, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $byId = [];
        $rows = \CIBlockElement::GetList(
            ['ID' => 'ASC'],
            [
                'IBLOCK_ID' => $iblockId,
                'ID' => $ids,
                'ACTIVE' => 'Y',
                'CHECK_PERMISSIONS' => 'Y',
            ],
            false,
            false,
            ['ID', 'NAME', 'CODE', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'IBLOCK_SECTION_ID', 'PROPERTY_LINK', 'PROPERTY_ICON']
        );
        while ($row = $rows->Fetch()) {
            $byId[(int) $row['ID']] = $row;
        }

        $colors = $this->colors($iblockId);
        $items = [];
        foreach (array_reverse($ids) as $id) {
            if (!isset($byId[$id])) {
                continue;
            }
            $items[] = $this->item($byId[$id], $colors);
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array{BG: string, TEXT: string}> $colors
     * @return array{ID: int, NAME: string, SHORT: string, ICON: string, HREF: string, BLANK: bool, BG: string, TEXT: string}
     */
    private function item(array $row, array $colors): array
    {
        $sectionId = (int) ($row['IBLOCK_SECTION_ID'] ?? 0);
        $color = $colors[$sectionId] ?? ['BG' => '#D1FAE5', 'TEXT' => '#055740'];
        $code = (string) ($row['CODE'] ?? '');
        $href = '#';
        $blank = false;
        if ($code !== '' && preg_match('/^[a-z0-9-]+$/', $code) === 1) {
            $href = '/resources/' . $code . '/';
        } else {
            $link = (string) ($row['PROPERTY_LINK_VALUE'] ?? '');
            if (preg_match('#^https?://#i', $link) === 1) {
                $href = $link;
                $blank = true;
            }
        }

        $short = trim(strip_tags((string) ($row['PREVIEW_TEXT'] ?? '')));
        if (mb_strlen($short) > 8) {
            $short = mb_substr($short, 0, 8);
        }

        $icon = ResourceIcon::path($row['PROPERTY_ICON_VALUE'] ?? null);
        if ($icon === '') {
            $icon = ResourceIcon::path($row['PREVIEW_PICTURE'] ?? null);
        }

        return [
            'ID' => (int) $row['ID'],
            'NAME' => (string) ($row['NAME'] ?? ''),
            'SHORT' => $short,
            'ICON' => $icon,
            'HREF' => $href,
            'BLANK' => $blank,
            'BG' => $color['BG'],
            'TEXT' => $color['TEXT'],
        ];
    }

    /**
     * @return array<int, array{BG: string, TEXT: string}>
     */
    private function colors(int $iblockId): array
    {
        try {
            $sectionClass = Section::compileEntityByIblock($iblockId);
            $rows = $sectionClass::getList([
                'filter' => [
                    '=IBLOCK_ID' => $iblockId,
                    '=ACTIVE' => 'Y',
                ],
                'select' => ['ID', 'UF_BADGE_BG', 'UF_BADGE_TEXT'],
            ])->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        $colors = [];
        foreach ($rows as $row) {
            $colors[(int) $row['ID']] = [
                'BG' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $row['UF_BADGE_BG']) === 1
                    ? (string) $row['UF_BADGE_BG']
                    : '#D1FAE5',
                'TEXT' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $row['UF_BADGE_TEXT']) === 1
                    ? (string) $row['UF_BADGE_TEXT']
                    : '#055740',
            ];
        }

        return $colors;
    }
}
