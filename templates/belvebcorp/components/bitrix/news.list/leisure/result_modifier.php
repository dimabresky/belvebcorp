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
$from = \Belveb\LeisureDates::day((string) ($arParams['BELVEB_DATE_FROM'] ?? ''));
$to = \Belveb\LeisureDates::day((string) ($arParams['BELVEB_DATE_TO'] ?? ''));
if ($from !== '' && $to !== '' && $from > $to) {
    [$from, $to] = [$to, $from];
}
$arResult['LEISURE_SECTIONS'] = $sections;
$arResult['LEISURE_SECTION'] = (string) ($arParams['PARENT_SECTION_CODE'] ?? '');
$arResult['LEISURE_FROM'] = $from;
$arResult['LEISURE_TO'] = $to;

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

foreach ($arResult['ITEMS'] as $index => $item) {
    if (!is_array($item)) {
        continue;
    }
    $text = static function (array $item, string $code): string {
        $value = $item['PROPERTIES'][$code]['~VALUE'] ?? $item['PROPERTIES'][$code]['VALUE'] ?? '';

        return is_string($value) ? trim($value) : '';
    };
    $start = $text($item, 'DATE_START');
    $end = $text($item, 'DATE_END');
    if (!\Belveb\LeisureDates::covers($start, $end, $from, $to)) {
        unset($arResult['ITEMS'][$index]);
        continue;
    }
    $when = \Belveb\LeisureDates::label($start, $end);
    $sectionId = (int) ($item['IBLOCK_SECTION_ID'] ?? 0);
    $sectionName = '';
    if ($sectionId > 0 && \Bitrix\Main\Loader::includeModule('iblock')) {
        $row = \CIBlockSection::GetList([], ['ID' => $sectionId, 'CHECK_PERMISSIONS' => 'Y'], false, ['NAME'])->Fetch();
        if (is_array($row)) {
            $sectionName = (string) $row['NAME'];
        }
    }
    $arResult['ITEMS'][$index]['LEISURE_CARD'] = [
        'PHOTO' => $picturePath($item['PREVIEW_PICTURE'] ?? null),
        'WHEN' => $when,
        'PLACE' => $text($item, 'PLACE'),
        'SECTION_NAME' => $sectionName,
    ];
}
$arResult['ITEMS'] = array_values($arResult['ITEMS']);
