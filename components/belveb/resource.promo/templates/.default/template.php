<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$theme = $arResult['THEME'];
$qrHead = $arResult['TITLE'];
$qrTail = '';
$qrSplit = mb_strpos($qrHead, ': ');
if ($qrSplit !== false) {
    $qrTail = mb_substr($qrHead, $qrSplit + 1);
    $qrHead = mb_substr($qrHead, 0, $qrSplit + 1);
}
?>
<?php if ($theme === 'hero') {
    $gradient = ($arResult['FILL'] ?? 'cover') === 'gradient';
    $textColor = (string) ($arResult['TEXT_COLOR'] ?? '');
    $titleColor = (string) ($arResult['TITLE_COLOR'] ?? '');
    $textStyle = $textColor !== '' ? ' style="color:' . htmlspecialcharsbx($textColor) . '"' : '';
    $titleStyle = $titleColor !== '' ? ' style="color:' . htmlspecialcharsbx($titleColor) . '"' : '';
    $buttonBg = (string) ($arResult['BUTTON_BG'] ?? '');
    $buttonColor = (string) ($arResult['BUTTON_COLOR'] ?? '');
    if ($buttonBg === '') {
        $buttonBg = '#6177F3';
    }
    if ($buttonColor === '') {
        $buttonColor = '#FFFFFF';
    }
    ?>
<section class="relative overflow-hidden rounded-[24px] <?= $gradient ? '' : 'h-auto text-white sm:h-[320px]' ?>" data-belveb-promo="<?= $gradient ? 'gradient' : 'cover' ?>">
    <?php if ($gradient) { ?>
        <div class="absolute inset-0" style="background:linear-gradient(90.53deg,#3AA3D9 0.12%,#8ACC8B 29.94%,#F6EF9B 52.79%,#FFFFFF 99.87%)"></div>
        <?php if ($arResult['IMAGE'] !== '') { ?>
            <img class="belveb-promo__logo pointer-events-none" width="605" height="560" src="<?= htmlspecialcharsbx($arResult['IMAGE']) ?>" alt="<?= htmlspecialcharsbx($arResult['IMAGE_ALT']) ?>">
        <?php } ?>
    <?php } elseif ($arResult['IMAGE'] !== '') { ?>
        <img class="absolute inset-0 h-full w-full object-cover" src="<?= htmlspecialcharsbx($arResult['IMAGE']) ?>" alt="">
        <div class="absolute inset-0 bg-gradient-to-r from-[rgba(15,23,42,0.7)] via-[rgba(15,23,42,0.2)] to-transparent"></div>
    <?php } ?>
    <div class="relative flex max-w-[448px] flex-col justify-center <?= $gradient ? 'belveb-promo__copy' : 'h-full p-4 sm:p-8' ?>">
        <?php if ($arResult['BADGE'] !== '') { ?>
            <p class="mb-3 inline-flex w-fit items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-[13px] leading-4 text-white backdrop-blur">
                <span class="size-2 rounded-full bg-[#34d399]"></span>
                <?= htmlspecialcharsbx($arResult['BADGE']) ?>
            </p>
        <?php } ?>
        <?php if ($arResult['TITLE'] !== '' || $arResult['ACCENT'] !== '') { ?>
        <h2 class="text-[32px] font-black leading-9 tracking-[-1.2px] <?= $titleColor === '' ? 'text-white' : '' ?> sm:text-[45px] sm:leading-[43px]"<?= $titleStyle ?>>
            <?= htmlspecialcharsbx($arResult['TITLE']) ?>
            <?php if ($arResult['ACCENT'] !== '') { ?>
                <span class="bg-gradient-to-br from-[#AAB7FF] to-[#6177F3] bg-clip-text text-transparent"><?= htmlspecialcharsbx($arResult['ACCENT']) ?></span>
            <?php } ?>
        </h2>
        <?php } ?>
        <?php if ($arResult['TEXT'] !== '') { ?>
            <p class="mt-2 text-[15px] leading-[18px] <?= $textColor === '' ? 'text-white/80' : '' ?>"<?= $textStyle ?>><?= htmlspecialcharsbx($arResult['TEXT']) ?></p>
        <?php } ?>
        <?php if ($arResult['BUTTON_TEXT'] !== '' && $arResult['BUTTON_LINK'] !== '') { ?>
            <a class="mt-4 inline-flex h-[45px] w-fit cursor-pointer items-center gap-2 rounded-[12px] px-5 text-[15px] font-medium transition-all duration-[.3s] sm:mt-6" href="<?= htmlspecialcharsbx($arResult['BUTTON_LINK']) ?>" style="background-color:<?= htmlspecialcharsbx($buttonBg) ?>;color:<?= htmlspecialcharsbx($buttonColor) ?>"><?= htmlspecialcharsbx($arResult['BUTTON_TEXT']) ?><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M8 3.33334V12.6667" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/><path d="M12.6654 8L7.9987 12.6667L3.33203 8" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
        <?php } ?>
    </div>
</section>
<?php } elseif ($theme === 'strip') { ?>
<section class="flex flex-col gap-6 rounded-[20px] bg-[#e9ecff] px-4 py-6 sm:flex-row sm:items-center sm:gap-11 sm:px-12 sm:py-8">
    <div class="min-w-0 sm:w-[526px] sm:shrink-0">
        <?php if ($arResult['TITLE'] !== '') { ?>
            <p class="flex items-center gap-2.5 text-[20px] font-medium leading-[23px] text-[#0d0c54]">
                <?php if ($arResult['ICON'] !== '') { ?>
                    <img class="size-[30px] shrink-0" src="<?= htmlspecialcharsbx($arResult['ICON']) ?>" width="30" height="30" alt="">
                <?php } ?>
                <?= htmlspecialcharsbx($arResult['TITLE']) ?>
            </p>
        <?php } ?>
        <?php if ($arResult['VALUE'] !== '') { ?>
            <p class="mt-4 break-words text-[26px] font-medium leading-8 text-[#0d0c54] sm:text-[35px] sm:leading-[23px]"><?= htmlspecialcharsbx($arResult['VALUE']) ?></p>
        <?php } ?>
    </div>
    <?php if ($arResult['ASIDE'] !== '') { ?>
        <div class="hidden h-[91px] w-px shrink-0 bg-[#6177F3]/40 sm:block" aria-hidden="true"></div>
        <div class="flex items-start gap-5 border-t border-[#6177F3]/30 pt-4 sm:border-0 sm:pt-0">
            <?php if ($arResult['ASIDE_ICON'] !== '') { ?>
                <span class="flex size-10 shrink-0 items-center justify-center rounded-[20px] bg-[#6177F3]">
                    <img class="size-6" src="<?= htmlspecialcharsbx($arResult['ASIDE_ICON']) ?>" width="24" height="24" alt="">
                </span>
            <?php } ?>
            <p class="text-[20px] leading-[23px] text-[#333740]"><?= htmlspecialcharsbx($arResult['ASIDE']) ?></p>
        </div>
    <?php } ?>
</section>
<?php } else { ?>
<section>
    <?php if ($arResult['TITLE'] !== '') { ?>
        <h2 class="mb-5 max-w-[900px] text-[28px] font-bold leading-[1.1] tracking-[-0.8px] sm:text-[35px]">
            <span class="text-[#0d0c54]"><?= htmlspecialcharsbx($qrHead) ?></span><?php if ($qrTail !== '') { ?><span class="font-medium text-[#333740]"> <?= htmlspecialcharsbx($qrTail) ?></span><?php } ?>
        </h2>
    <?php } ?>
    <div class="relative flex min-h-[280px] flex-col gap-6 overflow-hidden rounded-[20px] bg-[#e9ecff] p-4 md:block md:h-[376px] md:min-h-0 md:p-0">
        <div class="pointer-events-none absolute top-[42%] left-[calc(50%-17%)] h-[400px] w-[62%] -translate-x-1/2 rounded-full bg-[rgba(255,232,125,0.65)] blur-[80px] md:top-[166px]" aria-hidden="true"></div>
        <?php if ($arResult['IMAGE'] !== '') { ?>
            <img class="pointer-events-none absolute inset-x-0 bottom-0 h-[55%] w-full object-cover object-bottom md:inset-auto md:top-[57px] md:-left-[2.8%] md:h-[501px] md:w-[105.7%] md:max-w-none md:object-left-top" src="<?= htmlspecialcharsbx($arResult['IMAGE']) ?>" alt="">
        <?php } ?>
        <div class="relative z-10 max-w-[518px] md:absolute md:top-[56px] md:left-[clamp(16px,7.1%,81px)] md:w-[518px] md:max-w-[calc(100%-390px)]">
            <?php if ($arResult['TEXT'] !== '') { ?>
                <p class="text-[28px] font-bold leading-[1.1] tracking-[-0.8px] text-[#0d0c54] md:text-[35px]"><?= htmlspecialcharsbx($arResult['TEXT']) ?></p>
            <?php } ?>
            <?php if ($arResult['VALUE'] !== '') { ?>
                <p class="mt-2.5 text-[20px] font-medium leading-[1.1] tracking-[-0.8px] text-[#6177F3]"><?= htmlspecialcharsbx($arResult['VALUE']) ?></p>
            <?php } ?>
        </div>
        <?php if ($arResult['QR'] !== '') { ?>
            <div class="relative z-10 w-fit shrink-0 rounded-[20px] bg-[rgba(255,255,255,0.49)] px-[11px] pt-3 pb-[13px] md:absolute md:top-[28px] md:right-[clamp(16px,8%,91px)] md:h-[310px] md:w-[278px]">
                <img class="h-auto w-[220px] max-w-full rounded-[10px] object-contain md:h-[285px] md:w-full" src="<?= htmlspecialcharsbx($arResult['QR']) ?>" width="288" height="285" alt="">
            </div>
        <?php } ?>
    </div>
</section>
<?php } ?>
