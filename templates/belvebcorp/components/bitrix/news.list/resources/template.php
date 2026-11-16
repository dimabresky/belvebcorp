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
    class="flex w-full max-w-full flex-col xl:max-w-[920px]"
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
    <div class="mb-[35px]">
        <h1 class="text-[35px] font-bold leading-[22.5px] text-foreground"><?= GetMessage('BELVEB_RESOURCES_PAGE_TITLE') ?></h1>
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
    <form class="relative mb-4 w-full max-w-[559px]" action="/local/ajax/resources_search.php" method="post" role="search" data-resource-search>
        <input
            class="h-[55px] w-full rounded-[10px] border border-border bg-white pr-12 pl-4 text-[15px] text-foreground outline-none placeholder:text-placeholder"
            type="search"
            name="q"
            maxlength="100"
            value=""
            placeholder="<?= GetMessage('BELVEB_RESOURCES_SEARCH_PLACEHOLDER') ?>"
            aria-label="<?= GetMessage('BELVEB_RESOURCES_SEARCH_LABEL') ?>"
            autocomplete="off"
        >
        <button class="absolute top-1/2 right-4 -translate-y-1/2" type="submit" aria-label="<?= GetMessage('BELVEB_RESOURCES_SEARCH_LABEL') ?>">
            <img src="<?= $searchIcon ?>" width="20" height="20" alt="">
        </button>
    </form>
    <p class="mb-4 hidden text-[15px] text-muted" data-resource-search-error><?= GetMessage('BELVEB_RESOURCES_SEARCH_ERROR') ?></p>
    <?php } ?>
    <p class="mb-4 hidden text-[15px] text-muted" data-resource-favorite-error></p>
    <?php if (!$picker) { ?>
    <div class="mb-[45px] flex max-w-[800px] flex-wrap gap-x-3 gap-y-[15px]" data-resource-tabs>
        <button class="inline-flex h-10 cursor-pointer items-center gap-[5px] rounded-[15px] bg-primary px-[13px] text-[15px] leading-[15px] font-medium text-white" type="button" data-section="0" aria-pressed="true">
            <span><?= GetMessage('BELVEB_RESOURCES_ALL') ?></span>
            <span class="text-white/60" data-count><?= $total ?></span>
        </button>
        <?php foreach ($sections as $section) { ?>
            <button class="inline-flex h-10 cursor-pointer items-center gap-[5px] rounded-[15px] bg-tint px-[13px] text-[15px] leading-[15px] font-medium text-[var(--color-heading)]" type="button" data-section="<?= (int) $section['ID'] ?>" aria-pressed="false">
                <span><?= htmlspecialcharsbx($section['NAME']) ?></span>
                <span class="text-[rgba(13,12,84,0.6)]" data-count><?= (int) $section['COUNT'] ?></span>
            </button>
        <?php } ?>
    </div>
    <?php } ?>
    <p class="<?= $visible === 0 ? '' : 'hidden' ?> text-[15px] text-muted" data-resource-empty><?= GetMessage('BELVEB_RESOURCES_EMPTY') ?></p>
    <?php foreach ($sections as $section) {
        if ($section['ITEMS'] === []) {
            continue;
        }
        ?>
        <section class="mb-6 flex flex-col gap-3" data-section-id="<?= (int) $section['ID'] ?>" aria-labelledby="<?= $idPrefix ?>section-<?= (int) $section['ID'] ?>">
            <div class="flex items-center gap-2">
                <?php if ($section['PICTURE'] !== '') { ?>
                    <img class="size-[25px] object-contain" src="<?= htmlspecialcharsbx($section['PICTURE']) ?>" width="25" height="25" alt="">
                <?php } ?>
                <h2 id="<?= $idPrefix ?>section-<?= (int) $section['ID'] ?>" class="text-[20px] font-medium leading-6 tracking-[-0.4px] text-heading"><?= htmlspecialcharsbx($section['NAME']) ?></h2>
                <span class="text-[16px] leading-6 text-muted" data-section-count><?= (int) $section['COUNT'] ?></span>
            </div>
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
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
                    $portal = $code !== '' && preg_match('/^[a-z0-9-]+$/', $code) === 1;
                    if ($portal) {
                        $href = '/resources/' . $code . '/';
                        $kind = GetMessage('BELVEB_RESOURCES_PORTAL');
                        $kindClass = 'bg-[#f3f5ff] text-primary';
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
                            $kindClass = 'bg-[#FFFBEB] text-[#B45309]';
                            $kindIcon = $lockIcon;
                        } else {
                            $kind = GetMessage('BELVEB_RESOURCES_EXTERNAL');
                            $kindClass = 'bg-[#F7F8FC] text-[#9799B1]';
                            $kindIcon = $externalIcon;
                        }
                        $blank = $href !== '#';
                    }
                    $marker = trim((string) ($item['PROPERTIES']['MARKER']['VALUE'] ?? ''));
                    $short = trim((string) ($item['PREVIEW_TEXT'] ?? ''));
                    $externalAttr = $portal ? '' : ' data-resource-external';
                    $cardAttr = ' data-name="' . htmlspecialcharsbx((string) $item['NAME']) . '"'
                        . ' data-short="' . htmlspecialcharsbx($short) . '"'
                        . ' data-bg="' . htmlspecialcharsbx($section['BG']) . '"'
                        . ' data-text="' . htmlspecialcharsbx($section['TEXT']) . '"'
                        . ' data-href="' . htmlspecialcharsbx($href) . '"';
                    ?>
                    <article class="flex <?= $picker ? '' : 'min-h-[165px] ' ?>flex-col rounded-[12px] border border-border bg-white p-4" id="<?= $this->GetEditAreaId($item['ID']) ?>" data-element-id="<?= (int) $item['ID'] ?>"<?= $cardAttr ?>>
                        <div class="mb-3 flex h-[40px] items-start justify-between">
                            <span
                                class="flex size-10 shrink-0 items-center justify-center rounded-[8px] text-[12px] leading-4 font-bold"
                                style="background-color: <?= htmlspecialcharsbx($section['BG']) ?>; color: <?= htmlspecialcharsbx($section['TEXT']) ?>"
                            ><?= htmlspecialcharsbx($short) ?></span>
                            <button class="size-[18px] shrink-0 cursor-pointer" type="button" data-resource-favorite data-element-id="<?= (int) $item['ID'] ?>" aria-pressed="false" aria-label="<?= GetMessage('BELVEB_RESOURCES_FAVORITE') ?>">
                                <img src="<?= $starIcon ?>" width="18" height="18" alt="">
                            </button>
                        </div>
                        <?php if ($picker) { ?>
                            <p class="text-[15px] leading-[1.4] font-medium text-foreground">
                                <?= htmlspecialcharsbx((string) $item['NAME']) ?>
                                <?php if ($marker !== '') { ?>
                                    <span class="ml-1 inline-flex h-5 items-center rounded bg-[#10B981] px-1.5 text-[11px] leading-4 font-bold text-white"><?= htmlspecialcharsbx($marker) ?></span>
                                <?php } ?>
                            </p>
                        <?php } else { ?>
                        <a class="mb-1 text-[15px] leading-[18px] font-medium text-foreground" href="<?= htmlspecialcharsbx($href) ?>"<?= $externalAttr ?><?= $blank ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                            <?= htmlspecialcharsbx((string) $item['NAME']) ?>
                            <?php if ($marker !== '') { ?>
                                <span class="ml-1 inline-flex h-5 items-center rounded bg-[#10B981] px-1.5 text-[11px] leading-4 font-bold text-white"><?= htmlspecialcharsbx($marker) ?></span>
                            <?php } ?>
                        </a>
                        <div class="mt-auto flex items-center justify-between pt-2">
                            <a class="inline-flex h-[25px] shrink-0 items-center gap-1 rounded-[6px] px-2 py-[2px] text-[12px] leading-4 <?= $kindClass ?>" href="<?= htmlspecialcharsbx($href) ?>"<?= $externalAttr ?><?= $blank ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                                <img src="<?= $kindIcon ?>" width="12" height="12" alt="">
                                <span><?= $kind ?></span>
                            </a>
                            <a href="<?= htmlspecialcharsbx($href) ?>"<?= $externalAttr ?><?= $blank ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="<?= GetMessage('BELVEB_RESOURCES_OPEN') ?>">
                                <img src="<?= $openIcon ?>" width="16" height="16" alt="">
                            </a>
                        </div>
                        <?php } ?>
                    </article>
                <?php } ?>
            </div>
        </section>
    <?php } ?>
    <?php if (!$picker) { ?>
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4" data-resource-popup>
        <div class="relative w-full max-w-[512px] rounded-[16px] bg-white p-6 shadow-[0_20px_12.5px_rgba(0,0,0,0.1),0_8px_5px_rgba(0,0,0,0.1)]" role="dialog" aria-modal="true" aria-labelledby="<?= $idPrefix ?>popup-title">
            <button class="absolute top-4 right-4 cursor-pointer" type="button" data-resource-popup-close aria-label="<?= GetMessage('BELVEB_RESOURCES_POPUP_CLOSE') ?>">
                <img src="<?= $closeIcon ?>" width="20" height="20" alt="">
            </button>
            <div class="flex size-12 items-center justify-center rounded-[12px] text-[14px] leading-5 font-bold" data-resource-popup-badge></div>
            <h3 id="<?= $idPrefix ?>popup-title" class="mt-4 pr-6 text-[20px] font-medium leading-[23px] text-heading" data-resource-popup-title></h3>
            <div class="mt-4 flex items-start gap-3 rounded-[12px] bg-[#f3f5ff] p-3">
                <img src="<?= $noticeIcon ?>" width="18" height="18" alt="">
                <p class="text-[15px] leading-[18px] text-foreground"><?= GetMessage('BELVEB_RESOURCES_POPUP_NOTICE') ?></p>
            </div>
            <div class="mt-5 flex h-[42px] gap-2">
                <button class="inline-flex h-[42px] shrink-0 cursor-pointer items-center gap-1.5 rounded-[8px] border border-border px-4 text-[15px] leading-5 text-foreground" type="button" data-resource-favorite data-element-id="" aria-pressed="false" aria-label="<?= GetMessage('BELVEB_RESOURCES_FAVORITE') ?>">
                    <img src="<?= $starIcon ?>" width="16" height="16" alt="">
                    <span><?= GetMessage('BELVEB_RESOURCES_FAVORITE') ?></span>
                </button>
                <a class="pointer-events-none inline-flex h-[42px] flex-1 items-center justify-center gap-2 rounded-[8px] bg-primary text-[15px] leading-5 text-white opacity-60" data-resource-go target="_blank" rel="noopener noreferrer">
                    <span><?= GetMessage('BELVEB_RESOURCES_POPUP_GO') ?></span>
                    <img src="<?= $externalWhite ?>" width="15" height="15" alt="">
                </a>
            </div>
            <p class="mt-3 hidden text-[15px] leading-[18px] text-muted" data-resource-popup-error></p>
        </div>
    </div>
    <?php } ?>
</div>
