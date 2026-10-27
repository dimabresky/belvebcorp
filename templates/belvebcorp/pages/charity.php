<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

/** @global CMain $APPLICATION */

Loc::loadMessages(__FILE__);

$lead = "В данном разделе размещаются поступившие в Банк обращения граждан и организаций, нуждающихся в благотворительной помощи.\n\n"
    . 'Каждый сотрудник может ознакомиться с обращением и по желанию оказать помощь самостоятельно, воспользовавшись реквизитами, указанными в материалах обращения.';
?>
<div class="flex w-full flex-col gap-6">
    <div>
        <h1 class="break-words text-[28px] font-bold leading-8 text-foreground xl:text-[35px] xl:leading-[22.5px]"><?= htmlspecialcharsbx((string) Loc::getMessage('BELVEB_CHARITY_PAGE_TITLE')) ?></h1>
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
    $APPLICATION->IncludeComponent(
        'belveb:resource.banner',
        '',
        [
            'THEME' => 'gradient',
            'BADGE' => 'Добрые дела вместе',
            'TITLE' => 'Благотворительность',
            'TEXT' => 'Обращения людей и организаций, которым нужна помощь. Выберите, кому хотите помочь, — и помогите напрямую.',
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
            'TITLE' => 'О разделе',
            'TEXT' => $lead,
            'MORE_LABEL' => 'Читать полностью',
            'LESS_LABEL' => 'Меньше',
        ],
        false
    );

    if (!Loader::includeModule('iblock')) {
        echo '<p class="text-[15px] text-muted">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_CHARITY_UNAVAILABLE')) . '</p>';
        echo '</div>';
        return;
    }

    $iblock = IblockTable::getList([
        'filter' => ['=CODE' => 'charity'],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    if (!is_array($iblock)) {
        echo '<p class="text-[15px] text-muted">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_CHARITY_UNAVAILABLE')) . '</p>';
        echo '</div>';
        return;
    }

    // Closed collections keep a past activity date, so the list must not drop them.
    $APPLICATION->IncludeComponent(
        'bitrix:news.list',
        'charity',
        [
            'IBLOCK_TYPE' => 'belveb_resources',
            'IBLOCK_ID' => (int) $iblock['ID'],
            'NEWS_COUNT' => '50',
            'SORT_BY1' => 'SORT',
            'SORT_ORDER1' => 'ASC',
            'SORT_BY2' => 'ID',
            'SORT_ORDER2' => 'ASC',
            'FILTER_NAME' => '',
            'FIELD_CODE' => ['PREVIEW_TEXT', 'ACTIVE_FROM', 'ACTIVE_TO'],
            'PROPERTY_CODE' => ['STATUS', 'APPEAL', 'LEAFLET', 'INFO_LINK'],
            'CHECK_DATES' => 'N',
            'DETAIL_URL' => '',
            'CACHE_TYPE' => 'A',
            'CACHE_TIME' => '3600',
            'CACHE_FILTER' => 'N',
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
    ?>
</div>
