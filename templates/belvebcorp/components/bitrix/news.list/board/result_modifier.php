<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

foreach ($arResult['ITEMS'] as &$item) {
    $picture = $item['PREVIEW_PICTURE'] ?? null;
    $item['BOARD_PHOTO'] = is_array($picture) ? (string) ($picture['SRC'] ?? '') : '';
    $post = $item['DISPLAY_PROPERTIES']['POST']['DISPLAY_VALUE'] ?? $item['PROPERTIES']['POST']['VALUE'] ?? '';
    $item['BOARD_POST'] = trim(strip_tags(is_array($post) ? '' : (string) $post));
    $detail = (string) ($item['DETAIL_TEXT'] ?? '');
    $item['BOARD_BIO'] = (string) ($item['DETAIL_TEXT_TYPE'] ?? '') === 'html'
        ? \Belveb\RichText::clean($detail)
        : nl2br(htmlspecialcharsbx($detail));
}
unset($item);
