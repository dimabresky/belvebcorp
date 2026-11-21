<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

/** @global CMain $APPLICATION */

\Bitrix\Main\Localization\Loc::loadMessages(__FILE__);

$sectionName = '';
$sectionFile = $_SERVER['DOCUMENT_ROOT'] . '/resources/blagotvoritelnost/.section.php';
if (is_file($sectionFile)) {
    $sSectionName = '';
    include $sectionFile;
    $sectionName = trim((string) $sSectionName);
}

$APPLICATION->AddChainItem((string) GetMessage('BELVEB_CHARITY_PARENT'), '/resources/');
if ($sectionName !== '') {
    $APPLICATION->AddChainItem($sectionName);
} else {
    $APPLICATION->AddChainItem((string) GetMessage('BELVEB_CHARITY_BANNER_TITLE'));
}
?>
<div class="flex w-full flex-col gap-6">
    <div>
        <h1 class="break-words text-[28px] font-bold leading-8 text-foreground xl:text-[35px] xl:leading-[22.5px]"><?php $APPLICATION->ShowTitle(false); ?></h1>
        <?php
        echo $APPLICATION->GetNavChain(
            '/',
            0,
            SITE_TEMPLATE_PATH . '/components/bitrix/breadcrumb/.default/template.php',
            true,
            false
        );
        ?>
    </div>
    <?php
    $APPLICATION->IncludeComponent(
        'belveb:resource.banner',
        '',
        [
            'THEME' => 'gradient',
            'BADGE' => GetMessage('BELVEB_CHARITY_BADGE'),
            'TITLE' => GetMessage('BELVEB_CHARITY_BANNER_TITLE'),
            'TEXT' => GetMessage('BELVEB_CHARITY_BANNER_TEXT'),
            'IMAGE' => SITE_TEMPLATE_PATH . '/images/charity/icon-heart.svg',
            'BUTTON_TEXT' => '',
            'BUTTON_LINK' => '',
        ],
        false
    );
    $APPLICATION->IncludeComponent(
        'belveb:resource.lead',
        '',
        [
            'TITLE' => GetMessage('BELVEB_CHARITY_LEAD_TITLE'),
            'TEXT' => GetMessage('BELVEB_CHARITY_LEAD'),
            'MORE_LABEL' => GetMessage('BELVEB_CHARITY_MORE'),
            'LESS_LABEL' => GetMessage('BELVEB_CHARITY_LESS'),
        ],
        false
    );

    $iblockId = 0;
    if (Loader::includeModule('iblock')) {
        $iblock = IblockTable::getList([
            'filter' => ['=CODE' => 'charity'],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (is_array($iblock)) {
            $iblockId = (int) $iblock['ID'];
        }
    }

    if ($iblockId === 0) {
        echo '<p class="text-[15px] text-muted">' . GetMessage('BELVEB_CHARITY_UNAVAILABLE') . '</p>';
    } else {
        // Access: Authenticated users. Only active or closed is accepted; anything else stays on active.
        $charityStatus = 'active';
        $requestedStatus = $_GET['status'] ?? null;
        if ($requestedStatus === 'closed') {
            $charityStatus = 'closed';
        }
        $charityEnum = CIBlockPropertyEnum::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'STATUS',
            'XML_ID' => $charityStatus,
        ])->Fetch();
        $charityEnumId = is_array($charityEnum) ? (int) $charityEnum['ID'] : 0;
        $GLOBALS['belvebCharityStatus'] = $charityStatus;
        $GLOBALS['belvebCharityFilter'] = $charityEnumId > 0
            ? ['PROPERTY_STATUS' => $charityEnumId]
            : ['ID' => 0];
        $APPLICATION->AddHeadScript(SITE_TEMPLATE_PATH . '/components/bitrix/news.list/charity/script.js');

        // Closed collections keep a past activity date, so the list must not drop them.
        $APPLICATION->IncludeComponent(
            'bitrix:news.list',
            'charity',
            [
                'IBLOCK_TYPE' => 'belveb_resources',
                'IBLOCK_ID' => $iblockId,
                'NEWS_COUNT' => '20',
                'SORT_BY1' => 'SORT',
                'SORT_ORDER1' => 'ASC',
                'SORT_BY2' => 'ID',
                'SORT_ORDER2' => 'ASC',
                'FILTER_NAME' => 'belvebCharityFilter',
                'CHARITY_STATUS' => $charityStatus,
                'FIELD_CODE' => ['PREVIEW_TEXT', 'ACTIVE_FROM', 'ACTIVE_TO'],
                'PROPERTY_CODE' => ['STATUS', 'APPEAL', 'LEAFLET', 'INFO_LINK'],
                'CHECK_DATES' => 'N',
                'DETAIL_URL' => '',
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
                'DISPLAY_BOTTOM_PAGER' => 'Y',
                'PAGER_SHOW_ALWAYS' => 'N',
                'PAGER_TEMPLATE' => 'belveb',
                'SET_STATUS_404' => 'N',
                'SHOW_404' => 'N',
                'MESSAGE_404' => '',
            ],
            false
        );
    }
    ?>
</div>
