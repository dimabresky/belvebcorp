<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$title = \Belveb\Landing\Values::text($arResult['DATA']['title'] ?? '', 160);
$icon = \Belveb\Landing\Values::file($arResult['DATA']['icon'] ?? '');
$value = \Belveb\Landing\Values::text($arResult['DATA']['value'] ?? '', 200);
$aside = \Belveb\Landing\Values::text($arResult['DATA']['aside'] ?? '', 2000);
$asideIcon = \Belveb\Landing\Values::file($arResult['DATA']['aside_icon'] ?? '');
if ($title === '' && $value === '' && $aside === '') {
    return;
}
?>
<section class="flex flex-col gap-6 rounded-[20px] bg-[#e9ecff] px-4 py-6 sm:flex-row sm:items-center sm:gap-8 sm:px-12 sm:py-8" data-belveb-slim>
    <div class="min-w-0 sm:w-[58%] sm:max-w-[526px]">
        <?php if ($title !== '') { ?>
            <p class="flex items-center gap-2.5 text-[20px] font-medium leading-[23px] text-[#0d0c54]">
                <?php if ($icon !== '') { ?>
                    <img class="size-[30px] shrink-0" src="<?= htmlspecialcharsbx($icon) ?>" width="30" height="30" alt="">
                <?php } ?>
                <span class="min-w-0 break-words"><?= htmlspecialcharsbx($title) ?></span>
            </p>
        <?php } ?>
        <?php if ($value !== '') { ?>
            <p class="mt-4 break-words text-[26px] font-medium leading-8 text-[#0d0c54] sm:text-[35px] sm:leading-[1.15]"><?= htmlspecialcharsbx($value) ?></p>
        <?php } ?>
    </div>
    <?php if ($aside !== '') { ?>
        <div class="hidden w-px shrink-0 self-stretch bg-[#6177F3]/40 sm:block" aria-hidden="true"></div>
        <div class="flex min-w-0 flex-1 items-start gap-5 border-t border-[#6177F3]/30 pt-4 sm:border-0 sm:pt-0">
            <?php if ($asideIcon !== '') { ?>
                <span class="flex size-10 shrink-0 items-center justify-center rounded-[20px] bg-[#6177F3]">
                    <img class="size-6" src="<?= htmlspecialcharsbx($asideIcon) ?>" width="24" height="24" alt="">
                </span>
            <?php } ?>
            <p class="min-w-0 flex-1 break-words whitespace-pre-line text-[20px] leading-[23px] text-[#333740]"><?= htmlspecialcharsbx($aside) ?></p>
        </div>
    <?php } ?>
</section>
