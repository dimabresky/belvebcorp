<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var array $arParams */
/** @global CMain $APPLICATION */

global $APPLICATION;

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$charityStatus = $GLOBALS['belvebCharityStatus'] ?? 'active';
if ($charityStatus !== 'active' && $charityStatus !== 'closed') {
    $charityStatus = 'active';
}
$charityCounts = is_array($arResult['CHARITY_COUNTS'] ?? null) ? $arResult['CHARITY_COUNTS'] : [];
$activeCount = (int) ($charityCounts['active'] ?? 0);
$closedCount = (int) ($charityCounts['closed'] ?? 0);

$calendar = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-calendar.svg');
$clock = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-clock.svg');
$closedIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-closed.svg');
$thanksIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-thanks.svg');
$appealIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-file-appeal.svg');
$leafletIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-file-leaflet.svg');
$externalIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-external.svg');
?>
<div class="belveb-charity-board" data-charity-board data-charity-status="<?= htmlspecialcharsbx($charityStatus) ?>">
    <div class="belveb-charity__filters" role="tablist">
        <span class="belveb-charity__filters-thumb" aria-hidden="true"></span>
        <button
            class="belveb-charity__filter<?= $charityStatus === 'active' ? ' is-active' : '' ?>"
            type="button"
            role="tab"
            data-charity-status="active"
            aria-pressed="<?= $charityStatus === 'active' ? 'true' : 'false' ?>"
        ><span><?= htmlspecialcharsbx((string) GetMessage('BELVEB_CHARITY_ACTIVE')) ?></span> <span class="belveb-charity__count">(<?= $activeCount ?>)</span></button>
        <button
            class="belveb-charity__filter<?= $charityStatus === 'closed' ? ' is-active' : '' ?>"
            type="button"
            role="tab"
            data-charity-status="closed"
            aria-pressed="<?= $charityStatus === 'closed' ? 'true' : 'false' ?>"
        ><span><?= htmlspecialcharsbx((string) GetMessage('BELVEB_CHARITY_CLOSED')) ?></span> <span class="belveb-charity__count">(<?= $closedCount ?>)</span></button>
    </div>
    <section class="belveb-charity">
    <h2 class="belveb-charity__title"><?= GetMessage('BELVEB_CHARITY_LIST') ?></h2>
    <?php if ($charityStatus === 'closed' && $items !== []) { ?>
        <p class="belveb-charity__thanks">
            <img src="<?= $thanksIcon ?>" width="16" height="16" alt="">
            <span><?= GetMessage('BELVEB_CHARITY_THANKS') ?></span>
        </p>
    <?php } ?>
    <?php if ($items === []) { ?>
        <p class="belveb-charity__empty"><?= GetMessage('BELVEB_CHARITY_EMPTY') ?></p>
    <?php } ?>
    <div class="belveb-charity__grid">
        <?php foreach ($items as $item) {
            $this->AddEditAction(
                $item['ID'],
                $item['EDIT_LINK'],
                CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_EDIT')
            );
            $this->AddDeleteAction(
                $item['ID'],
                $item['DELETE_LINK'],
                CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_DELETE'),
                ['CONFIRM' => GetMessage('BELVEB_CHARITY_DELETE_CONFIRM')]
            );
            $status = (string) ($item['CHARITY_STATUS'] ?? 'closed');
            $open = $status === 'active';
            $from = (string) ($item['CHARITY_FROM'] ?? '');
            $to = (string) ($item['CHARITY_TO'] ?? '');
            $period = $from !== '' && $to !== '' ? $from . ' — ' . $to : $from . $to;
            $tiles = [
                [
                    'href' => (string) ($item['CHARITY_APPEAL']['SRC'] ?? ''),
                    'label' => (string) GetMessage('BELVEB_CHARITY_APPEAL'),
                    'meta' => (string) ($item['CHARITY_APPEAL']['SIZE'] ?? ''),
                    'meta_is_size' => true,
                    'icon' => $appealIcon,
                    'modifier' => 'appeal',
                ],
                [
                    'href' => (string) ($item['CHARITY_LEAFLET']['SRC'] ?? ''),
                    'label' => (string) GetMessage('BELVEB_CHARITY_LEAFLET'),
                    'meta' => (string) ($item['CHARITY_LEAFLET']['SIZE'] ?? ''),
                    'meta_is_size' => true,
                    'icon' => $leafletIcon,
                    'modifier' => 'leaflet',
                ],
                [
                    'href' => (string) ($item['CHARITY_INFO'] ?? ''),
                    'label' => (string) GetMessage('BELVEB_CHARITY_INFO'),
                    'meta' => (string) GetMessage('BELVEB_CHARITY_EXTERNAL'),
                    'meta_is_size' => false,
                    'icon' => $externalIcon,
                    'modifier' => 'info',
                ],
            ];
            ?>
            <article class="belveb-charity__card" id="<?= $this->GetEditAreaId($item['ID']) ?>">
                <p class="belveb-charity__status belveb-charity__status--<?= $open ? 'open' : 'closed' ?>">
                    <?php if ($open) { ?>
                        <span class="belveb-charity__dot"></span>
                    <?php } else { ?>
                        <img src="<?= $closedIcon ?>" width="12" height="12" alt="">
                    <?php } ?>
                    <?= htmlspecialcharsbx((string) GetMessage($open ? 'BELVEB_CHARITY_STATUS_ACTIVE' : 'BELVEB_CHARITY_STATUS_CLOSED')) ?>
                </p>
                <h3 class="belveb-charity__name"><?= htmlspecialcharsbx((string) ($item['~NAME'] ?? $item['NAME'] ?? '')) ?></h3>
                <?php
                $purpose = (string) ($item['~PREVIEW_TEXT'] ?? '');
                if (trim($purpose) !== '') { ?>
                    <p class="belveb-charity__purpose"><?= htmlspecialcharsbx($purpose) ?></p>
                <?php } ?>
                <p class="belveb-charity__period">
                    <?php if ($period !== '') { ?>
                        <img src="<?= $calendar ?>" width="14" height="14" alt="">
                        <span><?= htmlspecialcharsbx($period) ?></span>
                    <?php } ?>
                    <?php if ($open && (string) ($item['CHARITY_COUNTDOWN'] ?? '') !== '') { ?>
                        <img class="belveb-charity__clock" src="<?= $clock ?>" width="12" height="12" alt="">
                        <span class="belveb-charity__countdown"><?= htmlspecialcharsbx((string) $item['CHARITY_COUNTDOWN']) ?></span>
                    <?php } ?>
                </p>
                <?php
                $visibleTiles = array_values(array_filter($tiles, static function (array $tile): bool {
                    return $tile['href'] !== '';
                }));
                if ($visibleTiles !== []) {
                    ?>
                    <div class="belveb-charity__files">
                        <?php foreach ($visibleTiles as $tile) {
                            $meta = $tile['meta_is_size'] && $tile['meta'] !== ''
                                ? (string) GetMessage('BELVEB_CHARITY_PDF', ['#SIZE#' => $tile['meta']])
                                : ($tile['meta_is_size'] ? '' : $tile['meta']);
                            ?>
                            <a
                                class="belveb-charity__file belveb-charity__file--<?= htmlspecialcharsbx($tile['modifier']) ?>"
                                href="<?= htmlspecialcharsbx($tile['href']) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <img src="<?= $tile['icon'] ?>" width="18" height="18" alt="">
                                <span class="belveb-charity__file-text">
                                    <span class="belveb-charity__file-label"><?= htmlspecialcharsbx($tile['label']) ?></span>
                                    <?php if ($meta !== '') { ?>
                                        <span class="belveb-charity__file-meta"><?= htmlspecialcharsbx($meta) ?></span>
                                    <?php } ?>
                                </span>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>
            </article>
        <?php } ?>
    </div>
    <?php if ((string) ($arResult['NAV_STRING'] ?? '') !== '') { ?>
        <div class="belveb-charity__pager"><?= $arResult['NAV_STRING'] ?></div>
    <?php } ?>
    </section>
</div>
