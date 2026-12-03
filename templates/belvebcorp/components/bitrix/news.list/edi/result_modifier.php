<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var array $arParams */

$colors = [
    'pdf' => '#EB4254',
    'doc' => '#3873FF',
    'docx' => '#3873FF',
    'ppt' => '#FF7438',
    'pptx' => '#FF7438',
];

foreach ($arResult['ITEMS'] as &$item) {
    $item['EDI_FILES'] = [];
    if (!is_array($item) || (int) ($item['ID'] ?? 0) <= 0) {
        continue;
    }
    $rows = CIBlockElement::GetProperty(
        (int) $arParams['IBLOCK_ID'],
        (int) $item['ID'],
        ['sort' => 'asc', 'id' => 'asc'],
        ['CODE' => 'DOCUMENTS']
    );
    while ($row = $rows->Fetch()) {
        $fileId = (int) ($row['VALUE'] ?? 0);
        if ($fileId <= 0) {
            continue;
        }
        $file = CFile::GetFileArray($fileId);
        if (!is_array($file)) {
            continue;
        }
        $src = trim((string) ($file['SRC'] ?? ''));
        $decoded = rawurldecode($src);
        $local = str_starts_with($src, '/upload/') && !str_starts_with($src, '//');
        $remote = preg_match('#^https://[^\s]+$#i', $src) === 1;
        if (
            (!$local && !$remote)
            || str_contains($src, '..')
            || str_contains($decoded, '..')
            || str_contains($src, '\\')
            || preg_match('/[[:cntrl:]]/', $src) === 1
        ) {
            continue;
        }
        $original = (string) ($file['ORIGINAL_NAME'] ?? $file['FILE_NAME'] ?? '');
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $description = trim((string) ($row['DESCRIPTION'] ?? ''));
        $name = $description !== '' ? $description : pathinfo($original, PATHINFO_FILENAME);
        $item['EDI_FILES'][] = [
            'ID' => $fileId,
            'SRC' => $src,
            'NAME' => mb_substr($name, 0, 200),
            'LABEL' => strtoupper(mb_substr($extension, 0, 4)),
            'COLOR' => $colors[$extension] ?? '#9799B1',
        ];
    }
}
unset($item);
