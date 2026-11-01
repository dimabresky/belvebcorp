<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$gradient = $arResult['THEME'] === 'gradient';
$solid = $arResult['THEME'] === 'solid';
if ($solid) {
    ?>
    <section
        class="relative flex flex-col items-start overflow-hidden rounded-[16px] bg-[#6177F3] p-6 text-white sm:h-[168px]">
        <span class="pointer-events-none absolute left-[622px] top-[64px] size-[182px] rounded-full bg-white/10"></span>
        <span
            class="pointer-events-none absolute left-[679px] top-[-118px] h-[273px] w-[272px] rounded-full bg-white/10"></span>
        <?php if ($arResult['IMAGE'] !== '') { ?>
            <img src="<?= htmlspecialcharsbx($arResult['IMAGE']) ?>" width="28" height="28" alt="">
        <?php } ?>
        <?php if ($arResult['TITLE'] !== '') { ?>
            <h2 class="relative mt-3 break-words text-[25px] font-bold leading-7 text-white">
                <?= htmlspecialcharsbx($arResult['TITLE']) ?></h2>
        <?php } ?>
        <?php if ($arResult['TEXT'] !== '') { ?>
            <p class="relative mt-2 max-w-[448px] text-[15px] leading-[18px] text-white">
                <?= htmlspecialcharsbx($arResult['TEXT']) ?></p>
        <?php } ?>
    </section>
    <?php
    return;
}
$shell = $gradient
    ? 'relative flex items-center overflow-hidden rounded-[24px] bg-[linear-gradient(160deg,#4F46E5_0%,#6366F1_50%,#8B5CF6_100%)] p-4 text-white sm:h-[372px] sm:p-10'
    : 'relative overflow-hidden rounded-[24px] bg-white p-4 text-foreground shadow-[0_1px_1px_rgba(0,0,0,0.05)] sm:p-10';
$titleClass = $gradient
    ? 'break-words text-[24px] font-bold leading-8 text-white sm:text-[30px] sm:leading-[40px]'
    : 'break-words text-[24px] font-bold leading-8 text-[#0d0c54] sm:text-[30px] sm:leading-[40px]';
$textClass = $gradient
    ? 'mt-2 max-w-[512px] text-[18px] leading-[22px] text-white'
    : 'mt-2 max-w-[512px] text-[18px] leading-[22px] text-[#333740]';
$buttonClass = $gradient
    ? 'mt-4 inline-flex rounded-full bg-white px-4 py-2 text-[15px] font-medium text-[#4F46E5]'
    : 'mt-4 inline-flex rounded-full bg-primary px-4 py-2 text-[15px] font-medium text-white';
?>
<section class="<?= $shell ?>">
    <?php if ($gradient) { ?>
        <span
            class="pointer-events-none absolute left-[684px] top-[-233px] size-[445px] rounded-full bg-white opacity-10"></span>
        <span
            class="pointer-events-none absolute left-[635px] top-[200px] size-[186px] rounded-full bg-white opacity-10"></span>
    <?php } ?>
    <?php if ($arResult['IMAGE'] !== '') { ?>
        <img class="<?= $gradient ? 'pointer-events-none absolute left-[666px] top-[74px]' : 'mb-4' ?>"
            src="<?= htmlspecialcharsbx($arResult['IMAGE']) ?>" width="215" height="214" alt="">
    <?php } ?>
    <div class="relative max-w-[512px]">
        <?php if ($arResult['BADGE'] !== '') { ?>
            <p
                class="<?= $gradient
                    ? 'mb-2 inline-flex items-center gap-2 rounded-full bg-white/20 px-3 py-1 text-[13px] leading-4 text-white'
                    : 'mb-2 inline-flex items-center gap-2 rounded-full bg-[#eef2ff] px-3 py-1 text-[13px] leading-4 text-primary' ?>">
                <?php if ($gradient) { ?>
                    <img src="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/charity/icon-heart-small.svg') ?>" width="14"
                        height="14" alt="">
                <?php } ?>
                <?= htmlspecialcharsbx($arResult['BADGE']) ?>
            </p>
        <?php } ?>
        <?php if ($arResult['TITLE'] !== '') { ?>
            <h2 class="<?= $titleClass ?>"><?= htmlspecialcharsbx($arResult['TITLE']) ?></h2>
        <?php } ?>
        <?php if ($arResult['TEXT'] !== '') { ?>
            <p class="<?= $textClass ?>"><?= htmlspecialcharsbx($arResult['TEXT']) ?></p>
        <?php } ?>
        <?php if ($arResult['BUTTON_TEXT'] !== '' && $arResult['BUTTON_LINK'] !== '') { ?>
            <a class="<?= $buttonClass ?>" href="<?= htmlspecialcharsbx($arResult['BUTTON_LINK']) ?>">
                <?= htmlspecialcharsbx($arResult['BUTTON_TEXT']) ?>
            </a>
        <?php } ?>
    </div>
</section>