<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */
/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

$sections = $arResult['RESOURCE_SECTIONS'] ?? [];
$total = (int) ($arResult['RESOURCE_TOTAL'] ?? 0);
$searchIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/icon-search.svg');
$starIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-star.svg');
$starActive = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-star-active.svg');
$pageIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-page.svg');
$lockIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-lock.svg');
$externalIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-external.svg');
$noticeIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-external-notice.svg');
$externalWhite = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-external-white.svg');
$closeIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-close.svg');
$openIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/resources/icon-open.svg');
$visible = 0;
$picker = ($arParams['PICKER'] ?? '') === 'Y';
$idPrefix = $picker ? 'resource-picker-' : 'resource-';

foreach ($sections as $section) {
    $visible += count($section['ITEMS']);
}
?>
<div
    class="belveb-resources"
    data-resource-board
    data-favorite-url="/local/ajax/resources_favorite.php"
    data-favorite-add="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_RESOURCES_FAVORITE')) ?>"
    data-favorite-remove="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_RESOURCES_FAVORITE_REMOVE')) ?>"
    data-favorite-off="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_RESOURCES_FAVORITE_OFF')) ?>"
    data-favorite-error="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_RESOURCES_FAVORITE_ERROR')) ?>"
    data-favorite-error-limit="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_RESOURCES_FAVORITE_ERROR_LIMIT')) ?>"
    data-favorite-error-unavailable="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_RESOURCES_FAVORITE_ERROR_UNAVAILABLE')) ?>"
    data-star-off="<?= $starIcon ?>"
    data-star-on="<?= $starActive ?>"
>
    <?php if (!$picker) { ?>
    <div class="belveb-resources__head">
        <h1 class="belveb-resources__heading"><?= GetMessage('BELVEB_RESOURCES_PAGE_TITLE') ?></h1>
        <?php
        // Direct call keeps the title block in the component cache. bitrix:breadcrumb
        // ends the output buffer and the margin after the crumbs is cached apart from the title.
        echo $APPLICATION->GetNavChain(
            false,
            0,
            SITE_TEMPLATE_PATH . '/components/bitrix/breadcrumb/.default/template.php',
            true,
            false
        );
        ?>
    </div>
    <form class="belveb-resources__search" action="/local/ajax/resources_search.php" method="post" role="search" data-resource-search>
        <input
            class="belveb-resources__search-input"
            type="search"
            name="q"
            maxlength="100"
            value=""
            placeholder="<?= GetMessage('BELVEB_RESOURCES_SEARCH_PLACEHOLDER') ?>"
            aria-label="<?= GetMessage('BELVEB_RESOURCES_SEARCH_LABEL') ?>"
            autocomplete="off"
        >
        <button class="belveb-resources__search-button" type="submit" aria-label="<?= GetMessage('BELVEB_RESOURCES_SEARCH_LABEL') ?>">
            <img src="<?= $searchIcon ?>" width="20" height="20" alt="">
        </button>
    </form>
    <p class="belveb-resources__note is-hidden" data-resource-search-error><?= GetMessage('BELVEB_RESOURCES_SEARCH_ERROR') ?></p>
    <?php } ?>
    <p class="belveb-resources__note is-hidden" data-resource-favorite-error></p>
    <?php if (!$picker) { ?>
    <div class="belveb-resources__tabs" data-resource-tabs>
        <button class="belveb-resources__tab is-active" type="button" data-section="0" aria-pressed="true">
            <span><?= GetMessage('BELVEB_RESOURCES_ALL') ?></span>
            <span class="belveb-resources__tab-count" data-count><?= $total ?></span>
        </button>
        <?php foreach ($sections as $section) { ?>
            <button class="belveb-resources__tab" type="button" data-section="<?= (int) $section['ID'] ?>" aria-pressed="false">
                <span><?= htmlspecialcharsbx($section['NAME']) ?></span>
                <span class="belveb-resources__tab-count" data-count><?= (int) $section['COUNT'] ?></span>
            </button>
        <?php } ?>
    </div>
    <?php } ?>
    <p class="belveb-resources__note<?= $visible === 0 ? '' : ' is-hidden' ?>" data-resource-empty><?= GetMessage('BELVEB_RESOURCES_EMPTY') ?></p>
    <?php foreach ($sections as $section) {
        if ($section['ITEMS'] === []) {
            continue;
        }
        ?>
        <section class="belveb-resources__section" data-section-id="<?= (int) $section['ID'] ?>" aria-labelledby="<?= $idPrefix ?>section-<?= (int) $section['ID'] ?>">
            <div class="belveb-resources__section-head">
                <?php if ($section['PICTURE'] !== '') { ?>
                    <img class="belveb-resources__section-icon" src="<?= htmlspecialcharsbx($section['PICTURE']) ?>" width="25" height="25" alt="">
                <?php } ?>
                <h2 id="<?= $idPrefix ?>section-<?= (int) $section['ID'] ?>" class="belveb-resources__section-title"><?= htmlspecialcharsbx($section['NAME']) ?></h2>
                <span class="belveb-resources__section-count" data-section-count><?= (int) $section['COUNT'] ?></span>
            </div>
            <div class="belveb-resources__grid">
                <?php foreach ($section['ITEMS'] as $item) {
                    $this->AddEditAction(
                        $item['ID'],
                        $item['EDIT_LINK'],
                        CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_EDIT')
                    );
                    $this->AddDeleteAction(
                        $item['ID'],
                        $item['DELETE_LINK'],
                        CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_DELETE'),
                        ['CONFIRM' => GetMessage('BELVEB_RESOURCES_DELETE_CONFIRM')]
                    );
                    $code = (string) ($item['CODE'] ?? '');
                    $link = (string) ($item['PROPERTIES']['LINK']['VALUE'] ?? '');
                    $landingProperty = is_array($item['PROPERTIES']['LANDING'] ?? null) ? $item['PROPERTIES']['LANDING'] : [];
                    $pageKind = \Belveb\Resources\LandingPage::kindOf(
                        (string) ($landingProperty['VALUE_XML_ID'] ?? ''),
                        (string) ($landingProperty['VALUE_ENUM_ID'] ?? '')
                    );
                    $portal = \Belveb\Resources\LandingPage::isPortal($pageKind)
                        && \Belveb\Resources\LandingPage::code($code);
                    if ($portal) {
                        $href = '/resources/' . $code . '/';
                        $kind = GetMessage('BELVEB_RESOURCES_PORTAL');
                        $kindClass = 'belveb-resources__kind--portal';
                        $kindIcon = $pageIcon;
                        $blank = false;
                    } else {
                        if ($link !== '#' && preg_match('#^https?://#i', $link) !== 1) {
                            $link = '#';
                        }
                        $href = $link === '' ? '#' : $link;
                        $authProperty = $item['PROPERTIES']['AUTH_REQUIRED'] ?? [];
                        $auth = (string) ($authProperty['VALUE_XML_ID'] ?? '');
                        if ($auth === '' && (string) ($authProperty['VALUE'] ?? '') !== '') {
                            $auth = 'Y';
                        }
                        if ($auth === 'Y') {
                            $kind = GetMessage('BELVEB_RESOURCES_AUTH');
                            $kindClass = 'belveb-resources__kind--auth';
                            $kindIcon = $lockIcon;
                        } else {
                            $kind = GetMessage('BELVEB_RESOURCES_EXTERNAL');
                            $kindClass = 'belveb-resources__kind--external';
                            $kindIcon = $externalIcon;
                        }
                        $blank = $href !== '#';
                    }
                    $marker = trim((string) ($item['PROPERTIES']['MARKER']['VALUE'] ?? ''));
                    $short = trim(strip_tags((string) ($item['PREVIEW_TEXT'] ?? '')));
                    $icon = (string) ($item['RESOURCE_ICON'] ?? '');
                    $externalAttr = $portal ? '' : ' data-resource-external';
                    $cardAttr = ' data-name="' . htmlspecialcharsbx((string) $item['NAME']) . '"'
                        . ' data-short="' . htmlspecialcharsbx($short) . '"'
                        . ' data-bg="' . htmlspecialcharsbx($section['BG']) . '"'
                        . ' data-text="' . htmlspecialcharsbx($section['TEXT']) . '"'
                        . ' data-icon="' . htmlspecialcharsbx($icon) . '"'
                        . ' data-href="' . htmlspecialcharsbx($href) . '"';
                    ?>
                    <article class="belveb-resources__card<?= $picker ? ' belveb-resources__card--picker' : '' ?>" id="<?= $this->GetEditAreaId($item['ID']) ?>" data-element-id="<?= (int) $item['ID'] ?>"<?= $cardAttr ?>>
                        <?php if ($picker) { ?>
                        <div class="belveb-resources__link">
                        <?php } else { ?>
                        <a class="belveb-resources__link" href="<?= htmlspecialcharsbx($href) ?>"<?= $externalAttr ?><?= $blank ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <?php } ?>
                            <span class="belveb-resources__card-top">
                                <?php if ($icon !== '') { ?>
                                    <span class="belveb-resources__icon-box" style="background-color: <?= htmlspecialcharsbx($section['BG']) ?>">
                                        <img class="belveb-resources__icon" src="<?= htmlspecialcharsbx($icon) ?>" width="30" height="30" alt="">
                                    </span>
                                <?php } else { ?>
                                    <span class="belveb-resources__badge" style="background-color: <?= htmlspecialcharsbx($section['BG']) ?>; color: <?= htmlspecialcharsbx($section['TEXT']) ?>"><?= htmlspecialcharsbx($short) ?></span>
                                <?php } ?>
                            </span>
                            <span class="belveb-resources__name">
                                <?= htmlspecialcharsbx((string) $item['NAME']) ?>
                                <?php if ($marker !== '') { ?>
                                    <span class="belveb-resources__marker"><?= htmlspecialcharsbx($marker) ?></span>
                                <?php } ?>
                            </span>
                            <?php if (!$picker) { ?>
                            <span class="belveb-resources__card-foot">
                                <span class="belveb-resources__kind <?= $kindClass ?>">
                                    <img src="<?= $kindIcon ?>" width="12" height="12" alt="">
                                    <span><?= $kind ?></span>
                                </span>
                                <span class="belveb-resources__open" aria-hidden="true">
                                    <img src="<?= $openIcon ?>" width="16" height="16" alt="">
                                </span>
                            </span>
                            <?php } ?>
                        <?php if ($picker) { ?>
                        </div>
                        <?php } else { ?>
                        </a>
                        <?php } ?>
                        <button class="belveb-resources__star" type="button" data-resource-favorite data-element-id="<?= (int) $item['ID'] ?>" aria-pressed="false" aria-label="<?= GetMessage('BELVEB_RESOURCES_FAVORITE') ?>">
                            <img src="<?= $starIcon ?>" width="18" height="18" alt="">
                        </button>
                    </article>
                <?php } ?>
            </div>
        </section>
    <?php } ?>
    <?php if (!$picker) { ?>
    <div class="belveb-resources__popup" data-resource-popup>
        <div class="belveb-resources__dialog" role="dialog" aria-modal="true" aria-labelledby="<?= $idPrefix ?>popup-title">
            <button class="belveb-resources__popup-close" type="button" data-resource-popup-close aria-label="<?= GetMessage('BELVEB_RESOURCES_POPUP_CLOSE') ?>">
                <img src="<?= $closeIcon ?>" width="20" height="20" alt="">
            </button>
            <div class="belveb-resources__popup-badge" data-resource-popup-badge></div>
            <h3 id="<?= $idPrefix ?>popup-title" class="belveb-resources__popup-title" data-resource-popup-title></h3>
            <div class="belveb-resources__notice">
                <img src="<?= $noticeIcon ?>" width="18" height="18" alt="">
                <p><?= GetMessage('BELVEB_RESOURCES_POPUP_NOTICE') ?></p>
            </div>
            <div class="belveb-resources__popup-actions">
                <button class="belveb-resources__popup-favorite" type="button" data-resource-favorite data-element-id="" aria-pressed="false" aria-label="<?= GetMessage('BELVEB_RESOURCES_FAVORITE') ?>">
                    <img src="<?= $starIcon ?>" width="16" height="16" alt="">
                    <span><?= GetMessage('BELVEB_RESOURCES_FAVORITE') ?></span>
                </button>
                <a class="belveb-resources__popup-go is-disabled" data-resource-go target="_blank" rel="noopener noreferrer">
                    <span><?= GetMessage('BELVEB_RESOURCES_POPUP_GO') ?></span>
                    <img src="<?= $externalWhite ?>" width="15" height="15" alt="">
                </a>
            </div>
            <p class="belveb-resources__note is-hidden" data-resource-popup-error></p>
        </div>
    </div>
    <?php } ?>
</div>
