<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$title = \Belveb\Landing\Values::text($arResult['DATA']['title'] ?? '', 200);
$image = \Belveb\Landing\Values::file($arResult['DATA']['image'] ?? '');
$text = \Belveb\Landing\Values::html($arResult['DATA']['text'] ?? '');
$aside = \Belveb\Landing\Values::file($arResult['DATA']['aside'] ?? '');
if ($title === '' && $image === '' && $text === '' && $aside === '') {
    return;
}
?>
<section class="text-[20px] leading-[23px] text-[#333740]" data-belveb-aside>
    <?php if ($title !== '') { ?>
        <h2 class="break-words text-[28px] font-bold leading-[1.1] tracking-[-0.8px] text-[#333740] sm:text-[35px]"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($image !== '') { ?>
        <img class="mt-6 mb-8 w-full rounded-[20px] md:mb-12" src="<?= htmlspecialcharsbx($image) ?>" alt="">
    <?php } ?>
    <?php if ($text !== '' || $aside !== '') { ?>
        <div class="@container">
            <div class="flex flex-col gap-6 @min-[720px]:flex-row @min-[720px]:items-center">
                <?php if ($text !== '') { ?>
                    <div class="min-w-0 space-y-4 [&_a]:text-[#6177F3] [&_a]:underline @min-[720px]:max-w-[652px] @min-[720px]:flex-1"><?= $text ?></div>
                <?php } ?>
                <?php if ($text !== '' && $aside !== '') { ?>
                    <div class="hidden w-px shrink-0 self-stretch bg-[#d9dffb] @min-[720px]:block" aria-hidden="true"></div>
                <?php } ?>
                <?php if ($aside !== '') { ?>
                    <img class="h-auto w-full max-w-[398px] object-contain @min-[720px]:w-auto @min-[720px]:max-w-[min(398px,45%)] @min-[720px]:shrink-0" src="<?= htmlspecialcharsbx($aside) ?>" width="398" height="126" alt="">
                <?php } ?>
            </div>
        </div>
    <?php } ?>
</section>
