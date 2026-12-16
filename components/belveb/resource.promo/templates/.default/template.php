<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$theme = $arResult['THEME'];
?>
<?php if ($theme === 'hero') {
    $gradient = ($arResult['FILL'] ?? 'cover') === 'gradient';
    $photoOnly = !$gradient
        && $arResult['LOGO'] === ''
        && $arResult['TITLE'] === ''
        && $arResult['ACCENT'] === ''
        && $arResult['TEXT'] === ''
        && $arResult['STATUS'] === ''
        && ($arResult['BUTTON_TEXT'] === '' || $arResult['BUTTON_LINK'] === '');
    $marked = !$gradient && $arResult['LOGO'] !== '';
    $promoKind = 'cover';
    if ($gradient) {
        $promoKind = 'gradient';
    } elseif ($marked) {
        $promoKind = 'marked';
    } elseif ($photoOnly) {
        $promoKind = 'photo';
    }
    $textColor = (string) ($arResult['TEXT_COLOR'] ?? '');
    $titleColor = (string) ($arResult['TITLE_COLOR'] ?? '');
    $textStyle = $textColor !== '' ? ' style="color:' . htmlspecialcharsbx($textColor) . '"' : '';
    $titleStyle = $titleColor !== '' ? ' style="color:' . htmlspecialcharsbx($titleColor) . '"' : '';
    $buttonVariant = (string) ($arResult['BUTTON_VARIANT'] ?? 'default');
    $buttonClass = 'belveb-promo__button mt-4 inline-flex h-[45px] w-fit cursor-pointer items-center gap-2 rounded-[12px] px-5 text-[15px] font-medium sm:mt-6';
    if ($buttonVariant !== 'default') {
        $buttonClass .= ' belveb-promo__button--' . $buttonVariant;
    }
    ?>
<section class="relative overflow-hidden rounded-[24px]<?= $gradient || $photoOnly || $marked ? '' : ' h-auto text-white sm:h-[320px]' ?>" data-belveb-promo="<?= $promoKind ?>">
    <?php if ($gradient) { ?>
        <div class="absolute inset-0" style="background:linear-gradient(90.53deg,#3AA3D9 0.12%,#8ACC8B 29.94%,#F6EF9B 52.79%,#FFFFFF 99.87%)"></div>
        <?php if ($arResult['IMAGE'] !== '') { ?>
            <img class="belveb-promo__logo pointer-events-none" width="605" height="560" src="<?= htmlspecialcharsbx($arResult['IMAGE']) ?>" alt="<?= htmlspecialcharsbx($arResult['IMAGE_ALT']) ?>">
        <?php } ?>
    <?php } elseif ($arResult['IMAGE'] !== '') { ?>
        <img class="absolute inset-0 h-full w-full object-cover" src="<?= htmlspecialcharsbx($arResult['IMAGE']) ?>" alt="">
        <?php if ($marked) { ?>
        <div class="belveb-promo__fade"></div>
        <img class="belveb-promo__mark" src="<?= htmlspecialcharsbx($arResult['LOGO']) ?>" width="263" height="247" alt="">
        <?php } elseif (!$photoOnly) { ?>
        <div class="absolute inset-0 bg-gradient-to-r from-[rgba(15,23,42,0.7)] via-[rgba(15,23,42,0.2)] to-transparent"></div>
        <?php } ?>
    <?php } ?>
    <div class="relative flex max-w-[448px] flex-col justify-center <?= $gradient || $marked ? 'belveb-promo__copy' : 'h-full p-4 sm:p-8' ?>">
        <?php if ($arResult['STATUS'] !== '') { ?>
            <p class="belveb-promo__badge mb-3 inline-flex w-fit items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-[13px] leading-4 text-white backdrop-blur<?= $arResult['REGISTRATION_OPEN'] ? '' : ' belveb-promo__badge--closed' ?>">
                <span class="belveb-promo__badge-dot size-2 rounded-full<?= $arResult['REGISTRATION_OPEN'] ? ' bg-[#34d399]' : '' ?>"></span>
                <?= htmlspecialcharsbx($arResult['STATUS']) ?>
            </p>
        <?php } ?>
        <?php if ($arResult['TITLE'] !== '' || $arResult['ACCENT'] !== '') { ?>
        <h2 class="text-[32px] font-black leading-9 tracking-[-1.2px] <?= $titleColor === '' ? 'text-white' : '' ?> sm:text-[45px] sm:leading-[43px]"<?= $titleStyle ?>>
            <?= nl2br(htmlspecialcharsbx($arResult['TITLE']), false) ?>
            <?php if ($arResult['ACCENT'] !== '') { ?>
                <span class="bg-gradient-to-br from-[#AAB7FF] to-[#6177F3] bg-clip-text text-transparent"><?= htmlspecialcharsbx($arResult['ACCENT']) ?></span>
            <?php } ?>
        </h2>
        <?php } ?>
        <?php if ($arResult['TEXT'] !== '') { ?>
            <p class="mt-2 text-[15px] leading-[18px] <?= $textColor === '' ? 'text-white/80' : '' ?>"<?= $textStyle ?>><?= htmlspecialcharsbx($arResult['TEXT']) ?></p>
        <?php } ?>
        <?php if ($arResult['BUTTON_TEXT'] !== '' && $arResult['BUTTON_LINK'] !== '') { ?>
            <a class="<?= $buttonClass ?>" href="<?= htmlspecialcharsbx($arResult['BUTTON_LINK']) ?>"><?= htmlspecialcharsbx($arResult['BUTTON_TEXT']) ?><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M8 3.33334V12.6667" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/><path d="M12.6654 8L7.9987 12.6667L3.33203 8" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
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
<?php } else {
    $qrText = \Belveb\RichText::clean((string) $arResult['TEXT']);
    $background = (string) ($arResult['BACKGROUND'] ?? '');
    $filled = $background !== '';
    $buttonText = (string) ($arResult['BUTTON_TEXT'] ?? '');
    $buttonLink = (string) ($arResult['BUTTON_LINK'] ?? '');
    $buttonExternal = preg_match('~^https?://~i', $buttonLink) === 1;
    ?>
<section class="belveb-promo-qr<?= $filled ? ' belveb-promo-qr--fill' : '' ?>"<?= $filled ? ' style="--promo-bg:' . htmlspecialcharsbx($background) . '"' : '' ?>>
    <?php if (!$filled && $arResult['IMAGE'] !== '') { ?>
        <img class="belveb-promo-qr__photo" src="<?= htmlspecialcharsbx($arResult['IMAGE']) ?>" alt="">
    <?php } ?>
    <?php if (!$filled) { ?>
    <div class="belveb-promo-qr__shade"></div>
    <div class="belveb-promo-qr__fade"></div>
    <?php } ?>
    <div class="belveb-promo-qr__copy">
        <?php if ($arResult['TITLE'] !== '') { ?>
            <h2><?= htmlspecialcharsbx($arResult['TITLE']) ?></h2>
        <?php } ?>
        <?php if ($qrText !== '') { ?>
            <div class="belveb-promo-qr__text"><?= $qrText ?></div>
        <?php } ?>
        <?php if ($arResult['VALUE'] !== '') { ?>
            <p class="belveb-promo-qr__value"><?= htmlspecialcharsbx($arResult['VALUE']) ?></p>
        <?php } ?>
        <?php if ($filled && $buttonText !== '' && $buttonLink !== '') { ?>
            <a class="belveb-promo-qr__button" href="<?= htmlspecialcharsbx($buttonLink) ?>"<?= $buttonExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= htmlspecialcharsbx($buttonText) ?></a>
        <?php } ?>
    </div>
    <?php if ($filled && $arResult['IMAGE'] !== '') { ?>
        <img class="belveb-promo-qr__art" src="<?= htmlspecialcharsbx($arResult['IMAGE']) ?>" alt="">
    <?php } ?>
    <?php if ($arResult['LOGO'] !== '') { ?>
        <img class="belveb-promo-qr__mark" src="<?= htmlspecialcharsbx($arResult['LOGO']) ?>" width="241" height="227" alt="">
    <?php } ?>
    <?php if ($arResult['QR'] !== '') { ?>
        <div class="belveb-promo-qr__code">
            <img src="<?= htmlspecialcharsbx($arResult['QR']) ?>" width="228" height="217" alt="">
        </div>
    <?php } ?>
</section>
<?php } ?>
