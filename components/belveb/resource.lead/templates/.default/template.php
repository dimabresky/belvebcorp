<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

if ($arResult['TITLE'] === '' && $arResult['FIRST'] === '') {
    return;
}

$moreLabel = $arResult['MORE_LABEL'] !== '' ? $arResult['MORE_LABEL'] : '';
?>
<section class="rounded-[16px] bg-white p-6 shadow-[0_1px_1px_rgba(0,0,0,0.05)]" data-resource-lead>
    <?php if ($arResult['TITLE'] !== '') { ?>
        <h2 class="text-[20px] font-bold leading-[28px] text-[#0d0c54]"><?= htmlspecialcharsbx($arResult['TITLE']) ?></h2>
    <?php } ?>
    <?php if ($arResult['FIRST'] !== '') { ?>
        <p class="mt-3 text-[20px] leading-[22.75px] text-[#333740]"><?= htmlspecialcharsbx($arResult['FIRST']) ?></p>
    <?php } ?>
    <?php if ($arResult['MORE'] !== []) { ?>
        <div data-resource-lead-more>
            <?php foreach ($arResult['MORE'] as $paragraph) { ?>
                <p class="mt-3 text-[20px] leading-[22.75px] text-[#333740]"><?= htmlspecialcharsbx($paragraph) ?></p>
            <?php } ?>
        </div>
        <?php if ($moreLabel !== '') { ?>
            <button
                type="button"
                class="mt-3 inline-flex items-center gap-1 text-[13px] font-medium leading-5 text-primary"
                data-resource-lead-toggle
                aria-expanded="true"
            >
                <?= htmlspecialcharsbx($moreLabel) ?>
                <img src="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-chevron-down.svg') ?>" width="16" height="16" alt="">
            </button>
        <?php } ?>
    <?php } ?>
</section>
