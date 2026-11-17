<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var array $arParams */

$iblockId = (int) ($arParams['IBLOCK_ID'] ?? 0);
$sections = [];
if ($iblockId > 0 && \Bitrix\Main\Loader::includeModule('iblock')) {
    $rows = \CIBlockSection::GetList(
        ['SORT' => 'ASC', 'NAME' => 'ASC'],
        ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'Y'],
        false,
        ['ID', 'NAME', 'CODE']
    );
    while ($row = $rows->Fetch()) {
        $code = (string) ($row['CODE'] ?? '');
        if (preg_match('/^[a-z0-9-]{1,100}$/', $code) !== 1) {
            continue;
        }
        $sections[] = [
            'NAME' => (string) $row['NAME'],
            'CODE' => $code,
        ];
    }
}
$arResult['DISCOUNT_SECTIONS'] = $sections;
$arResult['DISCOUNT_SECTION'] = (string) ($arParams['PARENT_SECTION_CODE'] ?? '');
$arResult['DISCOUNT_SORT'] = ($arParams['BELVEB_SORT'] ?? '') === 'old' ? 'old' : 'new';

foreach ($arResult['ITEMS'] as $index => $item) {
    if (!is_array($item)) {
        continue;
    }
    $picturePath = static function (mixed $picture): string {
        $path = '';
        if (is_array($picture)) {
            $src = (string) ($picture['SRC'] ?? '');
            if (str_starts_with($src, '/upload/') && !str_contains($src, '..')) {
                $path = $src;
            }
            $picture = $picture['ID'] ?? 0;
        }
        if ($path === '') {
            $fileId = (int) $picture;
            if ($fileId > 0) {
                $path = (string) \CFile::GetPath($fileId);
            }
        }
        if (!str_starts_with($path, '/upload/') || str_contains($path, '..')) {
            return '';
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
            return '';
        }

        return $path;
    };
    $photo = $picturePath($item['DETAIL_PICTURE'] ?? null);
    $logo = $picturePath($item['PREVIEW_PICTURE'] ?? null);
    $property = static function (array $item, string $code): string {
        $value = $item['PROPERTIES'][$code]['~VALUE'] ?? $item['PROPERTIES'][$code]['VALUE'] ?? '';
        return is_string($value) ? trim($value) : '';
    };
    $arResult['ITEMS'][$index]['DISCOUNT_CARD'] = [
        'PHOTO' => $photo,
        'LOGO' => $logo,
        'UNTIL' => $property($item, 'VALID_TO'),
        'SECTION' => (string) ($item['IBLOCK_SECTION_ID'] ?? ''),
    ];
}

foreach ($arResult['ITEMS'] as $index => $item) {
    $sectionId = (int) ($item['IBLOCK_SECTION_ID'] ?? 0);
    $name = '';
    if ($sectionId > 0 && \Bitrix\Main\Loader::includeModule('iblock')) {
        $row = \CIBlockSection::GetList([], ['ID' => $sectionId, 'CHECK_PERMISSIONS' => 'Y'], false, ['NAME', 'CODE'])->Fetch();
        if (is_array($row)) {
            $name = (string) $row['NAME'];
        }
    }
    $arResult['ITEMS'][$index]['DISCOUNT_CARD']['SECTION_NAME'] = $name;
}
