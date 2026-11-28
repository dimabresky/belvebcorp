<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$homeTitle = GetMessage('BELVEB_BREADCRUMB_HOME');
$home = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/icon-home.svg');
$html = '<nav class="belveb-breadcrumb mt-[15px] flex flex-wrap items-center gap-[10px] text-[15px] font-normal leading-[22.5px] text-muted" aria-label="'
    . GetMessage('BELVEB_BREADCRUMB_LABEL')
    . '">'
    . '<a class="belveb-breadcrumb__link inline-flex items-center gap-[10px] text-muted" href="/">'
    . '<img src="' . $home . '" width="16.5" height="16.7" alt="">'
    . '<span>' . $homeTitle . '</span>'
    . '</a>';

foreach ($arResult as $item) {
    if (($item['LINK'] ?? '') === '/' || ($item['TITLE'] ?? '') === $homeTitle) {
        continue;
    }

    $html .= '<span aria-hidden="true">/</span>';
    $title = htmlspecialcharsbx((string) ($item['TITLE'] ?? ''));
    $link = (string) ($item['LINK'] ?? '');
    if ($link !== '') {
        $html .= '<a class="belveb-breadcrumb__link text-muted" href="' . htmlspecialcharsbx($link) . '">' . $title . '</a>';
    } else {
        $html .= '<span>' . $title . '</span>';
    }
}

$html .= '</nav>';

return $html;
