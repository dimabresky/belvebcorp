<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$item = is_array($arResult ?? null) ? $arResult : [];
$photo = '';
$detailId = (int) ($item['DETAIL_PICTURE']['ID'] ?? $item['DETAIL_PICTURE'] ?? 0);
if ($detailId > 0) {
    $path = (string) \CFile::GetPath($detailId);
    if (str_starts_with($path, '/upload/') && !str_contains($path, '..')) {
        $photo = $path;
    }
}
$logo = '';
$previewId = (int) ($item['PREVIEW_PICTURE']['ID'] ?? $item['PREVIEW_PICTURE'] ?? 0);
if ($previewId > 0) {
    $path = (string) \CFile::GetPath($previewId);
    if (str_starts_with($path, '/upload/') && !str_contains($path, '..')) {
        $logo = $path;
    }
}
$text = static function (array $item, string $code): string {
    $value = $item['PROPERTIES'][$code]['~VALUE'] ?? $item['PROPERTIES'][$code]['VALUE'] ?? '';
    return is_string($value) ? trim($value) : '';
};
$sectionName = '';
$section = $item['SECTION'] ?? null;
if (is_array($section)) {
    $sectionName = trim((string) ($section['PATH'][0]['NAME'] ?? $section['NAME'] ?? ''));
}
if ($sectionName === '' && !empty($item['IBLOCK_SECTION_ID']) && \Bitrix\Main\Loader::includeModule('iblock')) {
    $row = \CIBlockSection::GetList([], ['ID' => (int) $item['IBLOCK_SECTION_ID'], 'CHECK_PERMISSIONS' => 'Y'], false, ['NAME'])->Fetch();
    if (is_array($row)) {
        $sectionName = (string) $row['NAME'];
    }
}
$blocks = [];
$detail = trim((string) ($item['~DETAIL_TEXT'] ?? $item['DETAIL_TEXT'] ?? ''));
if ($detail !== '') {
    foreach (preg_split("/\r\n|\n|\r/", $detail) as $line) {
        $line = rtrim((string) $line);
        if ($line === '') {
            $blocks[] = ['type' => 'gap'];
            continue;
        }
        if (!str_starts_with(ltrim($line), '-') && mb_strlen($line) <= 40) {
            $blocks[] = ['type' => 'heading', 'text' => $line];
            continue;
        }
        $blocks[] = ['type' => 'text', 'text' => $line];
    }
}
$arResult['DISCOUNT'] = [
    'PHOTO' => $photo,
    'LOGO' => $logo,
    'SECTION' => $sectionName,
    'DISCOUNT' => $text($item, 'DISCOUNT'),
    'UNTIL' => $text($item, 'VALID_TO'),
    'ADDRESS' => $text($item, 'ADDRESS'),
    'PROMO' => $text($item, 'PROMO'),
    'BLOCKS' => $blocks,
];
