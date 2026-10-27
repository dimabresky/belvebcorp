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
$appealIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-file-appeal.svg');
$leafletIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-file-leaflet.svg');
$externalIcon = htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-external.svg');
$filterOn = 'rounded-full bg-primary px-4 py-2 text-[15px] font-medium text-white';
$filterOff = 'rounded-full px-4 py-2 text-[15px] font-medium text-muted';
?>
<div data-charity-board>
    <div class="mb-6 inline-flex rounded-full bg-white p-1 shadow-[0_1px_1px_rgba(0,0,0,0.05)]" role="tablist">
        <button
            type="button"
            class="<?= $filterOn ?>"
            data-charity-filter="active"
            data-class-on="<?= htmlspecialcharsbx($filterOn) ?>"
            data-class-off="<?= htmlspecialcharsbx($filterOff) ?>"
            aria-pressed="true"
        ><?= htmlspecialcharsbx((string) GetMessage('BELVEB_CHARITY_ACTIVE')) ?> (<?= $activeCount ?>)</button>
        <button
            type="button"
            class="<?= $filterOff ?>"
            data-charity-filter="closed"
            data-class-on="<?= htmlspecialcharsbx($filterOn) ?>"
            data-class-off="<?= htmlspecialcharsbx($filterOff) ?>"
            aria-pressed="false"
        ><?= htmlspecialcharsbx((string) GetMessage('BELVEB_CHARITY_CLOSED')) ?> (<?= $closedCount ?>)</button>
    </div>
    <h2 class="mb-4 text-[20px] font-bold leading-[28px] text-[#0d0c54]"><?= GetMessage('BELVEB_CHARITY_LIST') ?></h2>
    <p class="<?= $activeCount === 0 ? '' : 'hidden ' ?>text-[15px] text-muted" data-charity-empty><?= GetMessage('BELVEB_CHARITY_EMPTY') ?></p>
    <div class="grid grid-cols-2 gap-5">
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
                    'label_class' => 'text-[#e11d48]',
                    'meta_class' => 'text-[#fb7185]',
                ],
                [
                    'href' => (string) ($item['CHARITY_LEAFLET']['SRC'] ?? ''),
                    'label' => (string) GetMessage('BELVEB_CHARITY_LEAFLET'),
                    'meta' => (string) ($item['CHARITY_LEAFLET']['SIZE'] ?? ''),
                    'meta_is_size' => true,
                    'icon' => $leafletIcon,
                    'box' => 'bg-[#fffbeb]',
                    'label_class' => 'text-[#b45309]',
                    'meta_class' => 'text-[#f59e0b]',
                ],
                [
                    'href' => (string) ($item['CHARITY_INFO'] ?? ''),
                    'label' => (string) GetMessage('BELVEB_CHARITY_INFO'),
                    'meta' => (string) GetMessage('BELVEB_CHARITY_EXTERNAL'),
                    'meta_is_size' => false,
                    'icon' => $externalIcon,
                    'box' => 'bg-[#eef2ff]',
                    'label_class' => 'text-primary',
                    'meta_class' => 'text-[#818cf8]',
                ],
            ];
            ?>
            <article
                class="flex flex-col rounded-[16px] border border-[#e2e8f0] bg-white p-5<?= $open ? '' : ' hidden' ?>"
                id="<?= $this->GetEditAreaId($item['ID']) ?>"
                data-charity-card
                data-charity-status="<?= htmlspecialcharsbx($status) ?>"
            >
                <p class="<?= $open
                    ? 'mb-3 inline-flex w-fit items-center gap-1 rounded-full bg-[#ecfdf5] px-2 py-1 text-[12px] leading-4 text-[#047857]'
                    : 'mb-3 inline-flex w-fit items-center gap-1 rounded-full bg-[#f1f5f9] px-2 py-1 text-[12px] leading-4 text-[#64748b]' ?>">
                    <span class="<?= $open ? 'size-2 rounded-full bg-[#10b981]' : 'size-2 rounded-full bg-[#94a3b8]' ?>"></span>
                    <?= htmlspecialcharsbx((string) GetMessage($open ? 'BELVEB_CHARITY_STATUS_ACTIVE' : 'BELVEB_CHARITY_STATUS_CLOSED')) ?>
                </p>
                <h3 class="text-[15px] font-medium leading-[22px] text-[#333740]"><?= htmlspecialcharsbx((string) $item['NAME']) ?></h3>
                <?php if (trim((string) ($item['PREVIEW_TEXT'] ?? '')) !== '') { ?>
                    <p class="mt-2 text-[15px] leading-[15px] text-[#9799b1]"><?= htmlspecialcharsbx((string) $item['PREVIEW_TEXT']) ?></p>
                <?php } ?>
                <?php if ($period !== '' || (string) ($item['CHARITY_COUNTDOWN'] ?? '') !== '') { ?>
                    <p class="mt-3 flex items-center gap-1 text-[12px] leading-4 text-[#9799b1]">
                        <?php if ($period !== '') { ?>
                            <img src="<?= $calendar ?>" width="14" height="14" alt="">
                            <span><?= htmlspecialcharsbx($period) ?></span>
                        <?php } ?>
                        <?php if ((string) ($item['CHARITY_COUNTDOWN'] ?? '') !== '') { ?>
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
                    <div class="mt-4 grid grid-cols-3 gap-2 border-t border-[#f1f5f9] pt-4">
                        <?php foreach ($visibleTiles as $tile) {
                            $meta = $tile['meta_is_size'] && $tile['meta'] !== ''
                                ? (string) GetMessage('BELVEB_CHARITY_PDF', ['#SIZE#' => $tile['meta']])
                                : ($tile['meta_is_size'] ? '' : $tile['meta']);
                            ?>
                            <a
                                class="<?= htmlspecialcharsbx($tile['box']) ?> flex flex-col items-center gap-1 rounded-[12px] px-1 py-2 text-center"
                                href="<?= htmlspecialcharsbx($tile['href']) ?>"
                                <?= $tile['meta_is_size'] ? '' : ' target="_blank" rel="noopener noreferrer"' ?>
                            >
                                <img src="<?= $tile['icon'] ?>" width="18" height="18" alt="">
                                <span class="<?= htmlspecialcharsbx($tile['label_class']) ?> text-[12px] leading-4"><?= htmlspecialcharsbx($tile['label']) ?></span>
                                <?php if ($meta !== '') { ?>
                                    <span class="<?= htmlspecialcharsbx($tile['meta_class']) ?> text-[12px] leading-4"><?= htmlspecialcharsbx($meta) ?></span>
                                <?php } ?>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>
            </article>
        <?php } ?>
    </div>
</div>
