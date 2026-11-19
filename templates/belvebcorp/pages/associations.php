<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Iblock\ElementTable;
use Bitrix\Main\Loader;

/** @global CMain $APPLICATION */

$code = '';
$elementName = '';
$missing = false;
$requested = $_REQUEST['ELEMENT_CODE'] ?? '';
if (is_string($requested) && $requested !== '') {
    if (preg_match('/^[a-z0-9-]{1,100}$/', $requested) === 1) {
        $code = $requested;
    } else {
        $missing = true;
    }
}

// Access: Authenticated users. The id is a per-server constant, not a request value.
$iblockId = defined('BELVEB_ASSOCIATIONS_IBLOCK_ID') ? (int) BELVEB_ASSOCIATIONS_IBLOCK_ID : 0;

if ($code !== '' && $iblockId > 0 && Loader::includeModule('iblock')) {
    $element = ElementTable::getList([
        'filter' => [
            '=IBLOCK_ID' => $iblockId,
            '=CODE' => $code,
            '=ACTIVE' => 'Y',
        ],
        'select' => ['ID', 'NAME'],
        'limit' => 1,
    ])->fetch();
    if (!is_array($element)) {
        $missing = true;
    } else {
        $elementName = trim((string) ($element['NAME'] ?? ''));
        $GLOBALS['belvebAssociationsFilter'] = ['=CODE' => $code];
    }
}

$APPLICATION->AddChainItem((string) GetMessage('BELVEB_ASSOCIATIONS_PARENT'), '/resources/');
if ($code !== '' && $elementName !== '') {
    $APPLICATION->AddChainItem((string) GetMessage('BELVEB_ASSOCIATIONS_BANNER_TITLE'), '/resources/obedineniya/');
    $APPLICATION->AddChainItem($elementName);
} else {
    $APPLICATION->AddChainItem((string) GetMessage('BELVEB_ASSOCIATIONS_BANNER_TITLE'));
}

if ($missing) {
    if (!defined('ERROR_404')) {
        define('ERROR_404', 'Y');
    }
    \CHTTP::SetStatus('404 Not Found');
}
?>
<div class="flex w-full flex-col gap-6">
    <div>
        <h1 class="break-words text-[28px] font-bold leading-8 text-foreground xl:text-[35px] xl:leading-[22.5px]">
            <?php $APPLICATION->ShowTitle(false); ?></h1>
        <?php
        echo $APPLICATION->GetNavChain(
            false,
            0,
            SITE_TEMPLATE_PATH . '/components/bitrix/breadcrumb/.default/template.php',
            true,
            false
        );
        ?>
    </div>
    <?php
    if ($code !== '') {
        $APPLICATION->SetTitle(GetMessage('BELVEB_ASSOCIATIONS_BANNER_TITLE'));
    } else {
    $APPLICATION->IncludeComponent(
        'belveb:resource.banner',
        '',
        [
            'THEME' => 'solid',
            'BADGE' => '',
            'TITLE' => GetMessage('BELVEB_ASSOCIATIONS_BANNER_TITLE'),
            'TEXT' => GetMessage('BELVEB_ASSOCIATIONS_BANNER_TEXT'),
            'IMAGE' => SITE_TEMPLATE_PATH . '/images/associations/icon-banner.svg',
            'BUTTON_TEXT' => '',
            'BUTTON_LINK' => '',
        ],
        false
    );
    }

    if ($missing) {
        echo '<p class="text-[15px] text-muted">' . GetMessage('BELVEB_ASSOCIATIONS_NOT_FOUND') . '</p>';
    } elseif ($iblockId === 0) {
        echo '<p class="text-[15px] text-muted">' . GetMessage('BELVEB_ASSOCIATIONS_UNAVAILABLE') . '</p>';
    } else {
        $APPLICATION->IncludeComponent(
            'bitrix:news.list',
            'associations',
            [
                'IBLOCK_TYPE' => 'belveb_resources',
                'IBLOCK_ID' => $iblockId,
                'NEWS_COUNT' => '50',
                'SORT_BY1' => 'SORT',
                'SORT_ORDER1' => 'ASC',
                'SORT_BY2' => 'ID',
                'SORT_ORDER2' => 'ASC',
                'FILTER_NAME' => $code === '' ? '' : 'belvebAssociationsFilter',
                'FIELD_CODE' => ['PREVIEW_TEXT', 'DETAIL_TEXT', 'CODE'],
                'PROPERTY_CODE' => [
                    'SHORT_NAME',
                    'BADGE_BG',
                    'ICON',
                    'CHAIR_PHOTO',
                    'CHAIR_NAME',
                    'CHAIR_POSITION',
                    'CHAIR_PHONE',
                    'CHAIR_EMAIL',
                    'CHAIR_ABOUT',
                    'JOIN_FILE',
                    'DEPUTY_PHOTO',
                    'DEPUTY_NAME',
                    'DEPUTY_POSITION',
                    'DEPUTY_PHONE',
                    'DEPUTY_EMAIL',
                    'JOIN_TEXT',
                    'APPLY_EMAIL',
                    'APPLY_URL',
                ],
                'DETAIL' => $code !== '' ? 'Y' : 'N',
                'CHECK_DATES' => 'N',
                'DETAIL_URL' => '/resources/obedineniya/#ELEMENT_CODE#/',
                'CACHE_TYPE' => 'A',
                'CACHE_TIME' => '3600',
                'CACHE_FILTER' => 'Y',
                'CACHE_GROUPS' => 'Y',
                'PREVIEW_TRUNCATE_LEN' => '',
                'ACTIVE_DATE_FORMAT' => 'd.m.Y',
                'SET_TITLE' => 'N',
                'SET_BROWSER_TITLE' => 'N',
                'SET_META_KEYWORDS' => 'N',
                'SET_META_DESCRIPTION' => 'N',
                'SET_LAST_MODIFIED' => 'N',
                'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
                'ADD_SECTIONS_CHAIN' => 'N',
                'HIDE_LINK_WHEN_NO_DETAIL' => 'Y',
                'PARENT_SECTION' => '',
                'PARENT_SECTION_CODE' => '',
                'INCLUDE_SUBSECTIONS' => 'N',
                'DISPLAY_TOP_PAGER' => 'N',
                'DISPLAY_BOTTOM_PAGER' => 'N',
                'PAGER_SHOW_ALWAYS' => 'N',
                'PAGER_TEMPLATE' => '',
                'SET_STATUS_404' => 'N',
                'SHOW_404' => 'N',
                'MESSAGE_404' => '',
            ],
            false
        );
    }
    ?>
</div>