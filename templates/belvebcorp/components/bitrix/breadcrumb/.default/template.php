<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$home = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/icon-home.svg');
$html = '<nav class="mt-[15px] flex flex-wrap items-center gap-[10px] text-[20px] leading-[22.5px] text-muted-soft" aria-label="Хлебные крошки">'
    . '<a class="inline-flex items-center gap-[10px] text-muted-soft" href="/">'
    . '<img src="' . $home . '" width="16.5" height="16.7" alt="">'
    . '<span>Главная</span>'
    . '</a>';

foreach ($arResult as $item) {
    if (($item['LINK'] ?? '') === '/' || ($item['TITLE'] ?? '') === 'Главная') {
        continue;
    }

    $html .= '<span class="text-[15px] leading-[22.5px]" aria-hidden="true">/</span>';
    $title = htmlspecialcharsbx((string) ($item['TITLE'] ?? ''));
    $link = (string) ($item['LINK'] ?? '');
    if ($link !== '') {
        $html .= '<a class="text-muted-soft" href="' . htmlspecialcharsbx($link) . '">' . $title . '</a>';
    } else {
        $html .= '<span>' . $title . '</span>';
    }
}

$html .= '</nav>';

return $html;
