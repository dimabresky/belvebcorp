<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

use Belveb\News\Reactions;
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
$arResult['NEWS_HTML'] = (static function (string $html): string {
    if ($html === '' || (!str_contains($html, '<img') && !str_contains($html, '<table'))) {
        return $html;
    }
    $dom = new DOMDocument();
    $errors = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="belveb-news-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($errors);
    $root = $dom->getElementById('belveb-news-root');
    if (!$root instanceof DOMElement) {
        return $html;
    }
    $images = [];
    foreach ($root->getElementsByTagName('img') as $img) {
        $images[] = $img;
    }
    $sideAlign = static function (DOMElement $img): string {
        $own = strtolower(trim($img->getAttribute('align')));
        if ($own === 'left' || $own === 'right') {
            return $own;
        }
        $style = strtolower($img->getAttribute('style'));
        if (preg_match('/float\s*:\s*(left|right)/', $style, $match) === 1) {
            return $match[1];
        }
        for ($node = $img->parentNode; $node instanceof DOMElement && $node->getAttribute('id') !== 'belveb-news-root'; $node = $node->parentNode) {
            $align = strtolower(trim($node->getAttribute('align')));
            if ($align === 'left' || $align === 'right') {
                return $align;
            }
            $parentStyle = strtolower($node->getAttribute('style'));
            if (preg_match('/text-align\s*:\s*(left|right)/', $parentStyle, $match) === 1) {
                return $match[1];
            }
        }

        return '';
    };
    foreach ($images as $img) {
        if (!$img instanceof DOMElement || $img->parentNode === null || $img->parentNode->nodeName === 'figure') {
            continue;
        }
        $align = $sideAlign($img);
        if ($align !== '') {
            $img->setAttribute('data-align', $align);
        }
        $title = trim($img->getAttribute('title'));
        if ($title === '') {
            continue;
        }
        $figure = $dom->createElement('figure');
        if ($align !== '') {
            $figure->setAttribute('data-align', $align);
        }
        $caption = $dom->createElement('figcaption');
        $caption->appendChild($dom->createTextNode($title));
        $img->parentNode->replaceChild($figure, $img);
        $figure->appendChild($img);
        $figure->appendChild($caption);
    }
    $tables = [];
    foreach ($root->getElementsByTagName('table') as $table) {
        $tables[] = $table;
    }
    foreach ($tables as $table) {
        if (!$table instanceof DOMElement || $table->parentNode === null) {
            continue;
        }
        $parent = $table->parentNode;
        if ($parent instanceof DOMElement && $parent->getAttribute('class') === 'belveb-news-table') {
            continue;
        }
        $wrap = $dom->createElement('div');
        $wrap->setAttribute('class', 'belveb-news-table');
        $parent->insertBefore($wrap, $table);
        $wrap->appendChild($table);
    }
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $dom->saveHTML($child);
    }

    return $out;
})($arResult['NEWS_HTML']);
global $USER;
$userId = is_object($USER) && $USER->IsAuthorized() ? (int) $USER->GetID() : 0;
$counts = Reactions::counts([$elementId], $userId);
$state = $counts[$elementId] ?? ['likes' => 0, 'comments' => 0, 'liked' => false];
$arResult['NEWS_LIKES'] = (int) $state['likes'];
$arResult['NEWS_COMMENTS'] = (int) $state['comments'];
$arResult['NEWS_LIKED'] = (bool) $state['liked'];
$arResult['NEWS_THREAD'] = $elementId > 0 ? Reactions::thread($elementId) : [];
$arResult['NEWS_CAN_REACT'] = $userId > 0;

$gallery = [];
$galleryCols = 3;
$galleryPlace = 'below';
$iblockId = (int) ($arResult['IBLOCK_ID'] ?? 0);
if ($elementId > 0 && $iblockId > 0) {
    $properties = \CIBlockElement::GetProperty($iblockId, $elementId, ['sort' => 'asc'], []);
    while ($row = $properties->Fetch()) {
        $code = (string) ($row['CODE'] ?? '');
        if ($code === 'GALLERY') {
            $file = \CFile::GetFileArray((int) ($row['VALUE'] ?? 0));
            if (!is_array($file) || ($file['SRC'] ?? '') === '') {
                continue;
            }
            $gallery[] = [
                'src' => (string) $file['SRC'],
                'width' => max(1, (int) ($file['WIDTH'] ?? 0)),
                'height' => max(1, (int) ($file['HEIGHT'] ?? 0)),
                'alt' => (string) ($file['DESCRIPTION'] ?? ''),
            ];
            continue;
        }
        if ($code === 'GALLERY_PER_ROW') {
            $count = (int) ($row['VALUE_XML_ID'] ?? 0);
            if ($count >= 1 && $count <= 8) {
                $galleryCols = $count;
            }
        }
        if ($code === 'GALLERY_PLACE' && in_array((string) ($row['VALUE_XML_ID'] ?? ''), ['above', 'below'], true)) {
            $galleryPlace = (string) $row['VALUE_XML_ID'];
        }
    }
}
$arResult['NEWS_GALLERY'] = $gallery;
$arResult['NEWS_GALLERY_COLS'] = $galleryCols;
$arResult['NEWS_GALLERY_PLACE'] = $galleryPlace;
