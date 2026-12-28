<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var array $arParams */

use Belveb\News\Period;
use Belveb\News\Reactions;
use Belveb\News\Views;
use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\Context;
use Bitrix\Main\UserTable;

$iblockId = (int) ($arParams['IBLOCK_ID'] ?? 0);
$sections = [];
if ($iblockId > 0) {
    $rows = SectionTable::getList([
        'filter' => ['=IBLOCK_ID' => $iblockId, '=ACTIVE' => 'Y'],
        'select' => ['ID', 'NAME', 'CODE'],
        'order' => ['SORT' => 'ASC', 'NAME' => 'ASC'],
    ]);
    while ($row = $rows->fetch()) {
        $code = (string) ($row['CODE'] ?? '');
        if ($code === '' || preg_match('/^[a-z0-9-]+$/', $code) !== 1) {
            continue;
        }
        $sections[(int) $row['ID']] = [
            'NAME' => (string) $row['NAME'],
            'CODE' => $code,
        ];
    }
}

$authorIds = [];
foreach ($arResult['ITEMS'] as $item) {
    $authorId = (int) ($item['PROPERTIES']['AUTHOR']['VALUE'] ?? 0);
    if ($authorId > 0) {
        $authorIds[$authorId] = $authorId;
    }
}

$popularIds = Views::popularIds(20);
$popular = [];
if ($popularIds !== [] && $iblockId > 0) {
    $found = [];
    $rows = CIBlockElement::GetList(
        [],
        [
            'IBLOCK_ID' => $iblockId,
            'ID' => $popularIds,
            'ACTIVE' => 'Y',
            'ACTIVE_DATE' => 'Y',
            'CHECK_PERMISSIONS' => 'Y',
        ],
        false,
        false,
        ['ID', 'NAME', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'SHOW_COUNTER', 'IBLOCK_SECTION_ID', 'DATE_ACTIVE_FROM', 'PROPERTY_AUTHOR']
    );
    while ($row = $rows->GetNext()) {
        $found[(int) $row['ID']] = $row;
        $authorId = (int) ($row['PROPERTY_AUTHOR_VALUE'] ?? 0);
        if ($authorId > 0) {
            $authorIds[$authorId] = $authorId;
        }
    }
    foreach ($popularIds as $id) {
        if (isset($found[$id])) {
            $popular[] = $found[$id];
        }
    }
}

$authors = [];
if ($authorIds !== []) {
    $userRows = [];
    $list = UserTable::getList([
        'filter' => ['=ID' => array_values($authorIds), '=ACTIVE' => 'Y'],
        'select' => Avatar::select(),
    ]);
    while ($row = $list->fetch()) {
        if (is_array($row)) {
            $userRows[] = $row;
        }
    }
    if ($userRows !== []) {
        $visibility = ColleagueVisibility::viewer();
        $viewsById = [];
        foreach (Avatar::viewMany($userRows, 40, $visibility) as $view) {
            $viewsById[(int) ($view['id'] ?? 0)] = $view;
        }
        foreach ($userRows as $row) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $name = trim((string) $row['NAME'] . ' ' . (string) $row['LAST_NAME']);
            if ($name === '') {
                $name = (string) $row['LOGIN'];
            }
            $view = $viewsById[$id] ?? null;
            $photo = is_array($view) ? (string) ($view['photo'] ?? '') : '';
            $authors[$id] = ['NAME' => $name, 'PHOTO' => $photo];
        }
    }
}

$picture = static function (mixed $value): string {
    $id = is_array($value) ? (int) ($value['ID'] ?? 0) : (int) $value;
    if ($id <= 0 && is_array($value)) {
        $src = (string) ($value['SRC'] ?? '');
        if ($src !== '' && !str_contains($src, '..') && str_starts_with($src, '/upload/')) {
            return $src;
        }

        return '';
    }
    if ($id <= 0) {
        return '';
    }
    $file = CFile::GetFileArray($id);
    $src = is_array($file) ? (string) ($file['SRC'] ?? '') : '';
    if ($src === '' || str_contains($src, '..') || !str_starts_with($src, '/upload/')) {
        return '';
    }

    return $src;
};

$card = static function (array $item, bool $list) use ($sections, $authors, $picture): array {
    $sectionId = (int) ($item['IBLOCK_SECTION_ID'] ?? 0);
    $authorId = $list
        ? (int) ($item['PROPERTIES']['AUTHOR']['VALUE'] ?? 0)
        : (int) ($item['PROPERTY_AUTHOR_VALUE'] ?? 0);
    $date = (string) ($item['DISPLAY_ACTIVE_FROM'] ?? '');
    if ($date === '' && !empty($item['DATE_ACTIVE_FROM'])) {
        $stamp = MakeTimeStamp((string) $item['DATE_ACTIVE_FROM']);
        $date = $stamp > 0 ? ConvertTimeStamp($stamp, 'SHORT') : '';
    }

    return [
        'ID' => (int) ($item['ID'] ?? 0),
        'EDIT_LINK' => (string) ($item['EDIT_LINK'] ?? ''),
        'DELETE_LINK' => (string) ($item['DELETE_LINK'] ?? ''),
        'NAME' => (string) ($item['~NAME'] ?? ''),
        'URL' => (string) ($item['DETAIL_PAGE_URL'] ?? ''),
        'DATE' => $date,
        'VIEWS' => max(0, (int) ($item['SHOW_COUNTER'] ?? 0)),
        'PICTURE' => $picture($item['PREVIEW_PICTURE'] ?? 0),
        'SECTION' => (string) ($sections[$sectionId]['NAME'] ?? ''),
        'AUTHOR' => $authors[$authorId]['NAME'] ?? '',
        'PHOTO' => $authors[$authorId]['PHOTO'] ?? '',
        'LIKES' => 0,
        'COMMENTS' => 0,
        'LIKED' => false,
    ];
};

$items = [];
foreach ($arResult['ITEMS'] as $item) {
    if (!is_array($item)) {
        continue;
    }
    $items[] = $card($item, true);
}

$popularCards = [];
foreach ($popular as $item) {
    $popularCards[] = $card($item, false);
}
$popularCards = array_slice($popularCards, 0, 5);

global $USER;
$userId = is_object($USER) && $USER->IsAuthorized() ? (int) $USER->GetID() : 0;
$ids = [];
foreach (array_merge($items, $popularCards) as $item) {
    $ids[] = (int) ($item['ID'] ?? 0);
}
$counts = Reactions::counts($ids, $userId);
$fill = static function (array $cards) use ($counts): array {
    foreach ($cards as $index => $item) {
        $id = (int) ($item['ID'] ?? 0);
        $state = $counts[$id] ?? ['likes' => 0, 'comments' => 0, 'liked' => false];
        $cards[$index]['LIKES'] = (int) $state['likes'];
        $cards[$index]['COMMENTS'] = (int) $state['comments'];
        $cards[$index]['LIKED'] = (bool) $state['liked'];
    }

    return $cards;
};
$arResult['ITEMS'] = $fill($items);
$arResult['POPULAR'] = $fill($popularCards);
$arResult['SECTIONS'] = array_values($sections);
$arResult['FILTER_DATE'] = Period::code((string) Context::getCurrent()->getRequest()->get('date'));
$arResult['FILTER_SECTION'] = (string) ($arParams['PARENT_SECTION_CODE'] ?? '');
$arResult['NEWS_FOLDER'] = (string) ($arParams['IBLOCK_URL'] ?? '/news/');
