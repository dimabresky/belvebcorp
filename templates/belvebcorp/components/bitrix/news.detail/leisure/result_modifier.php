<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$item = is_array($arResult ?? null) ? $arResult : [];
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
$html = '';
$blocks = [];
$detail = trim((string) ($item['~DETAIL_TEXT'] ?? ''));
$type = strtolower(trim((string) ($item['DETAIL_TEXT_TYPE'] ?? 'text')));
$hasTag = static function (string $value): bool {
    return preg_match('/<\/?[a-z][\w:-]*(?:\s[^>]*)?>/i', $value) === 1;
};
$tagged = $detail !== '' && $hasTag($detail);
if ($type === 'html' && !$tagged && str_contains($detail, '&lt;')) {
    $decoded = html_entity_decode($detail, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($hasTag($decoded)) {
        $detail = $decoded;
        $tagged = true;
    }
}
if ($type === 'html' && $tagged) {
    $html = \Belveb\RichText::clean($detail);
} elseif ($detail !== '') {
    if ($type === 'html') {
        $detail = html_entity_decode($detail, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    foreach (preg_split("/\r\n|\n|\r/", $detail) as $line) {
        $line = trim((string) $line);
        if ($line === '') {
            continue;
        }
        $blocks[] = $line;
    }
}
$rawUrl = $text($item, 'URL');
$url = '';
$external = false;
if (preg_match('#^https?://#i', $rawUrl) === 1 && filter_var($rawUrl, FILTER_VALIDATE_URL)) {
    $url = $rawUrl;
    $external = true;
} elseif (
    str_starts_with($rawUrl, '/')
    && !str_contains($rawUrl, '..')
    && !str_contains($rawUrl, '\\')
    && !str_contains($rawUrl, '//')
) {
    $url = $rawUrl;
}
$age = $text($item, 'AGE');
if ($age === '') {
    $age = '0+';
}
$photo = $picturePath($item['DETAIL_PICTURE'] ?? null);
if ($photo === '') {
    $photo = $picturePath($item['PREVIEW_PICTURE'] ?? null);
}
$arResult['LEISURE'] = [
    'PHOTO' => $photo,
    'SECTION' => $sectionName,
    'WHEN' => \Belveb\LeisureDates::label($text($item, 'DATE_START'), $text($item, 'DATE_END')),
    'PLACE' => $text($item, 'PLACE'),
    'PRICE' => $text($item, 'PRICE'),
    'AGE' => $age,
    'URL' => $url,
    'EXTERNAL' => $external,
    'HTML' => $html,
    'BLOCKS' => $blocks,
];
