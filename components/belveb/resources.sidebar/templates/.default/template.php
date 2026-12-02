<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\ResourcesSearch;

/** @global CMain $APPLICATION */
/** @var array $arResult */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$iblockId = (int) ($arResult['IBLOCK_ID'] ?? 0);
$closeIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-close.svg');
?>
<section class="page-sidebar-view sidebar-block card belveb-fav-resources" data-fav-resources>
    <h2 class="belveb-fav-resources__title">
        <button type="button" class="sidebar-block-toggle" aria-expanded="false" aria-controls="sidebar-resources">
            <span><?= GetMessage('BELVEB_FAV_RESOURCES_TITLE') ?></span>
            <img class="sidebar-block-chevron" src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
        </button>
    </h2>
    <div id="sidebar-resources" class="sidebar-block-panel belveb-fav-resources__panel">
        <p class="belveb-fav-resources__empty" data-fav-empty<?= $items === [] ? '' : ' hidden' ?>><?= GetMessage('BELVEB_FAV_RESOURCES_EMPTY') ?></p>
        <ul class="belveb-fav-resources__list" data-fav-list>
            <?php foreach ($items as $item) { ?>
                <li data-element-id="<?= (int) $item['ID'] ?>">
                    <a class="belveb-fav-resources__item" href="<?= htmlspecialcharsbx($item['HREF']) ?>"<?= $item['BLANK'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <?php if ($item['ICON'] !== '') { ?>
                            <span class="belveb-fav-resources__icon-box" style="background-color: <?= htmlspecialcharsbx($item['BG']) ?>">
                                <img class="belveb-fav-resources__icon" src="<?= htmlspecialcharsbx($item['ICON']) ?>" width="30" height="30" alt="">
                            </span>
                        <?php } else { ?>
                            <span class="belveb-fav-resources__badge" style="background-color: <?= htmlspecialcharsbx($item['BG']) ?>; color: <?= htmlspecialcharsbx($item['TEXT']) ?>"><?= htmlspecialcharsbx($item['SHORT']) ?></span>
                        <?php } ?>
                        <span class="belveb-fav-resources__name" title="<?= htmlspecialcharsbx($item['NAME']) ?>"><?= htmlspecialcharsbx($item['NAME']) ?></span>
                    </a>
                </li>
            <?php } ?>
        </ul>
        <div class="belveb-fav-resources__actions">
            <button class="belveb-fav-resources__add" type="button" data-fav-open aria-haspopup="dialog" aria-controls="fav-resources-dialog"><?= GetMessage('BELVEB_FAV_RESOURCES_ADD') ?></button>
            <a class="belveb-fav-resources__all" href="/resources/"><?= GetMessage('BELVEB_FAV_RESOURCES_ALL') ?></a>
        </div>
    </div>
    <div class="belveb-fav-resources__modal" data-fav-modal hidden>
        <button class="belveb-fav-resources__backdrop" type="button" data-fav-close aria-label="<?= GetMessage('BELVEB_FAV_RESOURCES_CLOSE') ?>"></button>
        <div class="belveb-fav-resources__dialog" id="fav-resources-dialog" role="dialog" aria-modal="true" aria-labelledby="fav-resources-title">
            <div class="belveb-fav-resources__dialog-head">
                <h2 class="belveb-fav-resources__dialog-title" id="fav-resources-title"><?= GetMessage('BELVEB_FAV_RESOURCES_MODAL') ?></h2>
                <button class="belveb-fav-resources__dialog-close" type="button" data-fav-close data-fav-close-icon aria-label="<?= GetMessage('BELVEB_FAV_RESOURCES_CLOSE') ?>">
                    <img src="<?= $closeIcon ?>" width="20" height="20" alt="">
                </button>
            </div>
            <div class="belveb-fav-resources__dialog-body">
                <?php if ($iblockId > 0) {
                    $APPLICATION->IncludeComponent(
                        'bitrix:news.list',
                        'resources',
                        [
                            'IBLOCK_TYPE' => 'belveb_resources',
                            'IBLOCK_ID' => $iblockId,
                            'NEWS_COUNT' => (string) ResourcesSearch::PAGE_LIMIT,
                            'SORT_BY1' => 'SORT',
                            'SORT_ORDER1' => 'ASC',
                            'SORT_BY2' => 'ID',
                            'SORT_ORDER2' => 'ASC',
                            'FILTER_NAME' => '',
                            'FIELD_CODE' => ['PREVIEW_TEXT', 'PREVIEW_PICTURE', 'CODE'],
                            'PROPERTY_CODE' => ['LINK', 'AUTH_REQUIRED', 'MARKER', 'ICON', 'LANDING'],
                            'CHECK_DATES' => 'N',
                            'DETAIL_URL' => '/resources/#ELEMENT_CODE#/',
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
                            'HIDE_LINK_WHEN_NO_DETAIL' => 'N',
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
                            'PICKER' => 'Y',
                        ],
                        false
                    );
                } else { ?>
                    <p class="belveb-fav-resources__empty"><?= GetMessage('BELVEB_FAV_RESOURCES_UNAVAILABLE') ?></p>
                <?php } ?>
            </div>
        </div>
    </div>
</section>
