<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var array $arParams */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$activeCount = 0;
$closedCount = 0;
foreach ($items as $item) {
    if (($item['CHARITY_STATUS'] ?? '') === 'active') {
        $activeCount++;
    } else {
        $closedCount++;
    }
}

$calendar = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-calendar.svg');
$clock = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-clock.svg');
$closedIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-closed.svg');
$thanksIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-thanks.svg');
$appealIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-file-appeal.svg');
$leafletIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-file-leaflet.svg');
$externalIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-external.svg');
$filterOn = 'inline-flex h-[35px] cursor-pointer items-center gap-2.5 rounded-full bg-white px-3 text-[15px] font-medium text-[#0d0c54]';
$filterOff = 'inline-flex h-[35px] cursor-pointer items-center gap-2.5 rounded-full px-3 text-[15px] text-[#9799b1]';
?>
<div data-charity-board>
    <div class="mb-6 inline-flex items-center rounded-full bg-[#e7e7f0] py-[5px] pr-1.5 pl-[7px]" role="tablist">
        <button
            type="button"
            class="<?= $filterOn ?>"
            data-charity-filter="active"
            data-class-on="<?= htmlspecialcharsbx($filterOn) ?>"
            data-class-off="<?= htmlspecialcharsbx($filterOff) ?>"
            aria-pressed="true"
        ><span><?= htmlspecialcharsbx((string) GetMessage('BELVEB_CHARITY_ACTIVE')) ?></span> <span class="text-[#9799b1]">(<?= $activeCount ?>)</span></button>
        <button
            type="button"
            class="<?= $filterOff ?>"
            data-charity-filter="closed"
            data-class-on="<?= htmlspecialcharsbx($filterOn) ?>"
            data-class-off="<?= htmlspecialcharsbx($filterOff) ?>"
            aria-pressed="false"
        ><span><?= htmlspecialcharsbx((string) GetMessage('BELVEB_CHARITY_CLOSED')) ?></span> <span class="text-[#9799b1]">(<?= $closedCount ?>)</span></button>
    </div>
    <section class="flex w-full max-w-full flex-col items-start rounded-[16px] border border-[#e7e7f0] bg-white p-4 shadow-[0_1px_2px_0_rgba(0,0,0,0.05)] xl:max-w-[995px] xl:p-6">
    <h2 class="text-[25px] font-bold leading-[28px] text-[#333740]"><?= GetMessage('BELVEB_CHARITY_LIST') ?></h2>
    <?php
    $thanksOn = 'mt-5 flex w-full items-center gap-2 rounded-[12px] bg-[#ecfdf5] px-4 py-3 text-[15px] leading-5 text-[#047857]';
    $thanksOff = 'mt-5 hidden w-full items-center gap-2 rounded-[12px] bg-[#ecfdf5] px-4 py-3 text-[15px] leading-5 text-[#047857]';
    ?>
    <p class="<?= $thanksOff ?>" data-charity-thanks data-class-on="<?= htmlspecialcharsbx($thanksOn) ?>" data-class-off="<?= htmlspecialcharsbx($thanksOff) ?>">
        <img src="<?= $thanksIcon ?>" width="16" height="16" alt="">
        <span><?= GetMessage('BELVEB_CHARITY_THANKS') ?></span>
    </p>
    <p class="<?= $activeCount === 0 ? 'mt-5 ' : 'mt-5 hidden ' ?>text-[15px] text-muted" data-charity-empty><?= GetMessage('BELVEB_CHARITY_EMPTY') ?></p>
    <div class="mt-5 grid w-full grid-cols-1 gap-4 md:grid-cols-2">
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
                    'box' => 'bg-[#fff1f2]',
                    'label_class' => 'text-[13px] text-[#e11d48]',
                    'meta_class' => 'text-[13px] text-[#fb7185]',
                ],
                [
                    'href' => (string) ($item['CHARITY_LEAFLET']['SRC'] ?? ''),
                    'label' => (string) GetMessage('BELVEB_CHARITY_LEAFLET'),
                    'meta' => (string) ($item['CHARITY_LEAFLET']['SIZE'] ?? ''),
                    'meta_is_size' => true,
                    'icon' => $leafletIcon,
                    'box' => 'bg-[#fffbeb]',
                    'label_class' => 'text-[13px] text-[#b45309]',
                    'meta_class' => 'text-[13px] text-[#f59e0b]',
                ],
                [
                    'href' => (string) ($item['CHARITY_INFO'] ?? ''),
                    'label' => (string) GetMessage('BELVEB_CHARITY_INFO'),
                    'meta' => (string) GetMessage('BELVEB_CHARITY_EXTERNAL'),
                    'meta_is_size' => false,
                    'icon' => $externalIcon,
                    'box' => 'bg-[#eef2ff]',
                    'label_class' => 'text-[13px] text-[#6177f3]',
                    'meta_class' => 'text-[13px] text-[#818cf8]',
                ],
            ];
            ?>
            <article
                class="flex flex-col rounded-[16px] border border-[#e9ecff] bg-[#f8fafc] p-5<?= $open ? '' : ' hidden' ?>"
                id="<?= $this->GetEditAreaId($item['ID']) ?>"
                data-charity-card
                data-charity-status="<?= htmlspecialcharsbx($status) ?>"
            >
                <p class="<?= $open
                    ? 'mb-3 inline-flex w-fit items-center gap-1 rounded-full bg-[#ecfdf5] px-2 py-1 text-[13px] leading-4 text-[#047857]'
                    : 'mb-3 inline-flex w-fit items-center gap-1 rounded-full bg-[#e9ecff] px-2 py-1 text-[13px] leading-4 text-[#64748b]' ?>">
                    <?php if ($open) { ?>
                        <span class="size-2 rounded-full bg-[#10b981]"></span>
                    <?php } else { ?>
                        <img src="<?= $closedIcon ?>" width="12" height="12" alt="">
                    <?php } ?>
                    <?= htmlspecialcharsbx((string) GetMessage($open ? 'BELVEB_CHARITY_STATUS_ACTIVE' : 'BELVEB_CHARITY_STATUS_CLOSED')) ?>
                </p>
                <h3 class="text-[15px] font-medium leading-[18px] text-[#333740]"><?= htmlspecialcharsbx((string) ($item['~NAME'] ?? $item['NAME'] ?? '')) ?></h3>
                <?php
                $purpose = (string) ($item['~PREVIEW_TEXT'] ?? '');
                if (trim($purpose) !== '') { ?>
                    <p class="mt-2 text-[13px] leading-[15px] text-[#9799b1]"><?= htmlspecialcharsbx($purpose) ?></p>
                <?php } ?>
                <?php if ($period !== '' || ($open && (string) ($item['CHARITY_COUNTDOWN'] ?? '') !== '')) { ?>
                    <p class="mt-3 flex items-center gap-1 text-[13px] leading-4 text-[#9799b1]">
                        <?php if ($period !== '') { ?>
                            <img src="<?= $calendar ?>" width="14" height="14" alt="">
                            <span><?= htmlspecialcharsbx($period) ?></span>
                        <?php } ?>
                        <?php if ($open && (string) ($item['CHARITY_COUNTDOWN'] ?? '') !== '') { ?>
                            <img class="ml-2" src="<?= $clock ?>" width="12" height="12" alt="">
                            <span class="text-[#d97706]"><?= htmlspecialcharsbx((string) $item['CHARITY_COUNTDOWN']) ?></span>
                        <?php } ?>
                    </p>
                <?php } ?>
                <?php
                $visibleTiles = array_values(array_filter($tiles, static function (array $tile): bool {
                    return $tile['href'] !== '';
                }));
                if ($visibleTiles !== []) {
                    ?>
                    <div class="mt-4 flex flex-col gap-2 border-t border-[#e7e7f0] pt-4 sm:flex-row">
                        <?php foreach ($visibleTiles as $tile) {
                            $meta = $tile['meta_is_size'] && $tile['meta'] !== ''
                                ? (string) GetMessage('BELVEB_CHARITY_PDF', ['#SIZE#' => $tile['meta']])
                                : ($tile['meta_is_size'] ? '' : $tile['meta']);
                            ?>
                            <a
                                class="<?= htmlspecialcharsbx($tile['box']) ?> flex w-full flex-row items-center justify-center gap-2 rounded-[12px] px-3 py-2 text-left sm:min-w-0 sm:flex-1 sm:flex-col sm:items-center sm:justify-start sm:gap-1 sm:px-1 sm:text-center"
                                href="<?= htmlspecialcharsbx($tile['href']) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <img class="shrink-0" src="<?= $tile['icon'] ?>" width="18" height="18" alt="">
                                <span class="flex min-w-0 flex-row flex-wrap items-baseline gap-x-2 sm:flex-col sm:items-center sm:gap-1">
                                    <span class="<?= htmlspecialcharsbx($tile['label_class']) ?> leading-4"><?= htmlspecialcharsbx($tile['label']) ?></span>
                                    <?php if ($meta !== '') { ?>
                                        <span class="<?= htmlspecialcharsbx($tile['meta_class']) ?> leading-4"><?= htmlspecialcharsbx($meta) ?></span>
                                    <?php } ?>
                                </span>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>
            </article>
        <?php } ?>
    </div>
    </section>
</div>
