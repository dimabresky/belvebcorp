<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

if ($arResult['TITLE'] === '' && $arResult['FIRST'] === '') {
    return;
}

$moreLabel = $arResult['MORE_LABEL'] !== '' ? $arResult['MORE_LABEL'] : '';
$lessLabel = $arResult['LESS_LABEL'] !== '' ? $arResult['LESS_LABEL'] : 'Меньше';
$chevronClosed = 'belveb-resource-lead__chevron shrink-0';
$chevronOpen = 'belveb-resource-lead__chevron belveb-resource-lead__chevron--open shrink-0';
?>
<section class="rounded-[16px] bg-white p-6 shadow-[0_1px_1px_rgba(0,0,0,0.05)]" data-resource-lead>
    <?php if ($arResult['TITLE'] !== '') { ?>
        <h2 class="text-[20px] font-bold leading-[28px] text-[#0d0c54]"><?= htmlspecialcharsbx($arResult['TITLE']) ?></h2>
    <?php } ?>
    <?php if ($arResult['FIRST'] !== '') { ?>
        <p class="mt-3 text-[15px] leading-[22.75px] text-[#333740]"><?= htmlspecialcharsbx($arResult['FIRST']) ?></p>
    <?php } ?>
    <?php if ($arResult['MORE'] !== []) { ?>
        <div class="hidden" data-resource-lead-more>
            <?php foreach ($arResult['MORE'] as $paragraph) { ?>
                <p class="mt-3 text-[15px] leading-[22.75px] text-[#333740]"><?= htmlspecialcharsbx($paragraph) ?></p>
            <?php } ?>
        </div>
        <?php if ($moreLabel !== '') { ?>
            <button
                type="button"
                class="belveb-resource-lead__toggle mt-3 inline-flex cursor-pointer items-center gap-1 text-[13px] font-medium leading-5 text-primary"
                data-resource-lead-toggle
                data-label-more="<?= htmlspecialcharsbx($moreLabel) ?>"
                data-label-less="<?= htmlspecialcharsbx($lessLabel) ?>"
                aria-expanded="false"
            >
                <span data-resource-lead-label><?= htmlspecialcharsbx($moreLabel) ?></span>
                <img
                    class="<?= $chevronClosed ?>"
                    src="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-chevron-down.svg') ?>"
                    width="16"
                    height="16"
                    alt=""
                    data-resource-lead-chevron
                    data-class-open="<?= htmlspecialcharsbx($chevronOpen) ?>"
                    data-class-closed="<?= htmlspecialcharsbx($chevronClosed) ?>"
                >
            </button>
        <?php } ?>
    <?php } ?>
</section>
