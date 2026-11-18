<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Iblock\Model\Section;

/** @var array $arResult */
/** @var array $arParams */

$iblockId = (int) $arParams['IBLOCK_ID'];
$sectionClass = Section::compileEntityByIblock($iblockId);
$sectionRows = $sectionClass::getList([
    'filter' => [
        '=IBLOCK_ID' => $iblockId,
        '=ACTIVE' => 'Y',
    ],
    'select' => ['ID', 'NAME', 'SORT', 'PICTURE', 'UF_BADGE_BG', 'UF_BADGE_TEXT'],
    'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
])->fetchAll();

$itemsBySection = [];
foreach ($arResult['ITEMS'] as $index => $item) {
    $buttons = CIBlock::GetPanelButtons(
        $iblockId,
        (int) $item['ID'],
        (int) $item['IBLOCK_SECTION_ID'],
        ['SECTION_BUTTONS' => false, 'SESSID' => false]
    );
    $item['EDIT_LINK'] = (string) ($buttons['edit']['edit_element']['ACTION_URL'] ?? '');
    $item['DELETE_LINK'] = (string) ($buttons['edit']['delete_element']['ACTION_URL'] ?? '');
    $icon = \Belveb\ResourceIcon::path($item['PROPERTIES']['ICON']['VALUE'] ?? null);
    if ($icon === '') {
        $icon = \Belveb\ResourceIcon::path($item['PREVIEW_PICTURE'] ?? null);
    }
    $item['RESOURCE_ICON'] = $icon;
    $arResult['ITEMS'][$index] = $item;
    $itemsBySection[(int) $item['IBLOCK_SECTION_ID']][] = $item;
}

$sections = [];
$total = 0;
foreach ($sectionRows as $sectionRow) {
    $sectionId = (int) $sectionRow['ID'];
    $count = count($itemsBySection[$sectionId] ?? []);
    $total += $count;
    $picture = '';
    if ((int) $sectionRow['PICTURE'] > 0) {
        $picture = (string) CFile::GetPath((int) $sectionRow['PICTURE']);
    }
    $sections[] = [
        'ID' => $sectionId,
        'NAME' => (string) $sectionRow['NAME'],
        'COUNT' => $count,
        'PICTURE' => $picture,
        'BG' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $sectionRow['UF_BADGE_BG']) === 1
            ? (string) $sectionRow['UF_BADGE_BG']
            : '#D1FAE5',
        'TEXT' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $sectionRow['UF_BADGE_TEXT']) === 1
            ? (string) $sectionRow['UF_BADGE_TEXT']
            : '#055740',
        'ITEMS' => $itemsBySection[$sectionId] ?? [],
    ];
}

$arResult['RESOURCE_SECTIONS'] = $sections;
$arResult['RESOURCE_TOTAL'] = $total;
