<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

use Belveb\News\Views;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\UserTable;

$elementId = (int) ($arResult['ID'] ?? 0);
if ($elementId > 0) {
    Views::record($elementId);
}

$sectionName = '';
$sectionId = (int) ($arResult['IBLOCK_SECTION_ID'] ?? 0);
if ($sectionId > 0) {
    $section = SectionTable::getRow([
        'filter' => ['=ID' => $sectionId, '=ACTIVE' => 'Y'],
        'select' => ['NAME'],
    ]);
    if (is_array($section)) {
        $sectionName = (string) $section['NAME'];
    }
}

$authorName = '';
$authorPhoto = '';
$authorId = (int) ($arResult['PROPERTIES']['AUTHOR']['VALUE'] ?? 0);
if ($authorId > 0) {
    $user = UserTable::getRow([
        'filter' => ['=ID' => $authorId, '=ACTIVE' => 'Y'],
        'select' => ['NAME', 'LAST_NAME', 'LOGIN', 'PERSONAL_PHOTO'],
    ]);
    if (is_array($user)) {
        $authorName = trim((string) $user['NAME'] . ' ' . (string) $user['LAST_NAME']);
        if ($authorName === '') {
            $authorName = (string) $user['LOGIN'];
        }
        $fileId = (int) ($user['PERSONAL_PHOTO'] ?? 0);
        if ($fileId > 0) {
            $file = CFile::GetFileArray($fileId);
            $src = is_array($file) ? (string) ($file['SRC'] ?? '') : '';
            if ($src !== '' && !str_contains($src, '..') && str_starts_with($src, '/upload/')) {
                $authorPhoto = $src;
            }
        }
    }
}

$picture = '';
$file = $arResult['DETAIL_PICTURE'] ?? ($arResult['PREVIEW_PICTURE'] ?? null);
$fileId = is_array($file) ? (int) ($file['ID'] ?? 0) : (int) $file;
if ($fileId <= 0 && is_array($file)) {
    $src = (string) ($file['SRC'] ?? '');
    if ($src !== '' && !str_contains($src, '..') && str_starts_with($src, '/upload/')) {
        $picture = $src;
    }
} elseif ($fileId > 0) {
    $fileRow = CFile::GetFileArray($fileId);
    $src = is_array($fileRow) ? (string) ($fileRow['SRC'] ?? '') : '';
    if ($src !== '' && !str_contains($src, '..') && str_starts_with($src, '/upload/')) {
        $picture = $src;
    }
}

$views = max(0, (int) ($arResult['SHOW_COUNTER'] ?? 0));
$seen = $_SESSION['IBLOCK_COUNTER'] ?? null;
$counted = is_array($seen) && in_array($elementId, $seen, false);
if ($elementId > 0 && !$counted) {
    \CIBlockElement::CounterInc($elementId);
    $views++;
}

$arResult['NEWS_NAME'] = (string) ($arResult['~NAME'] ?? '');
$arResult['NEWS_SECTION'] = $sectionName;
$arResult['NEWS_AUTHOR'] = $authorName;
$arResult['NEWS_PHOTO'] = $authorPhoto;
$arResult['NEWS_PICTURE'] = $picture;
$arResult['NEWS_VIEWS'] = $views;
$arResult['NEWS_HTML'] = \Belveb\RichText::clean((string) ($arResult['DETAIL_TEXT'] ?? ''));
