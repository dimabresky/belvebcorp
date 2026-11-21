<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$title = \Belveb\Landing\Values::text($arResult['DATA']['title'] ?? '', 160);
$slides = [];
foreach (\Belveb\Landing\Values::rows($arResult['DATA']['slides'] ?? [], 8) as $row) {
    $slideTitle = \Belveb\Landing\Values::text($row['title'] ?? '', 160);
    $slideText = \Belveb\Landing\Values::html($row['text'] ?? '');
    $slideImage = \Belveb\Landing\Values::file($row['image'] ?? '');
    $buttonText = \Belveb\Landing\Values::text($row['button_text'] ?? '', 80);
    $buttonLink = \Belveb\Landing\Values::link($row['button_link'] ?? '');
    $buttonBg = \Belveb\Landing\Values::color($row['button_bg'] ?? '');
    $buttonColor = \Belveb\Landing\Values::color($row['button_color'] ?? '');
    if ($slideTitle === '' && $slideText === '' && $slideImage === '' && $buttonText === '') {
        continue;
    }
    $slides[] = [
        'TITLE' => $slideTitle,
        'TEXT' => $slideText,
        'IMAGE' => $slideImage,
        'BUTTON_TEXT' => $buttonText,
        'BUTTON_LINK' => $buttonLink,
        'BUTTON_BG' => $buttonBg,
        'BUTTON_COLOR' => $buttonColor,
    ];
}
if ($title === '' && $slides === []) {
    return;
}

$list = '[&_ul]:list-none [&_ul]:space-y-2.5 [&_ul]:pl-0 [&_li]:flex [&_li]:items-center [&_li]:gap-2.5 [&_li]:before:block [&_li]:before:size-2.5 [&_li]:before:shrink-0 [&_li]:before:rounded-full [&_li]:before:bg-[#6177F3] [&_li]:before:content-[\'\']';
$arrow = 'flex size-10 cursor-pointer items-center justify-center rounded-[10px] border border-[#c3c2d3] bg-transparent text-[#9799B1] transition-all duration-[.3s] hover:border-[#6177F3] hover:bg-[#c3ccff] hover:text-[#6177F3] disabled:cursor-default disabled:hover:border-[#c3c2d3] disabled:hover:bg-transparent disabled:hover:text-[#9799B1]';
?>
<section data-resource-slides>
    <?php if ($title !== '') { ?>
        <h2 class="break-words text-[28px] font-bold leading-[1.1] tracking-[-0.8px] text-[#333740] sm:text-[35px]"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php foreach ($slides as $index => $slide) { ?>
        <div class="mt-6 flex flex-col-reverse items-center gap-8 lg:grid lg:grid-cols-[minmax(0,620px)_minmax(0,1fr)]<?= $index === 0 ? '' : ' is-hidden' ?>" data-resource-slide="<?= (int) $index ?>">
            <div class="text-[20px] leading-[23px] text-[#333740]">
                <?php if ($slide['TITLE'] !== '') { ?>
                    <h3 class="break-words text-[22px] font-bold leading-[1.1] tracking-[-0.8px] sm:text-[25px]"><?= htmlspecialcharsbx($slide['TITLE']) ?></h3>
                <?php } ?>
                <?php if ($slide['TEXT'] !== '') { ?>
                    <div class="mt-4 space-y-3 [&_a]:text-[#6177F3] <?= $list ?>"><?= $slide['TEXT'] ?></div>
                <?php } ?>
                <?php if ($slide['BUTTON_TEXT'] !== '' && $slide['BUTTON_LINK'] !== '') {
                    $buttonBg = $slide['BUTTON_BG'] !== '' ? $slide['BUTTON_BG'] : '#5B78FB';
                    $buttonColor = $slide['BUTTON_COLOR'] !== '' ? $slide['BUTTON_COLOR'] : '#FFFFFF';
                    ?>
                    <a class="mt-5 inline-flex h-10 cursor-pointer items-center rounded-[10px] border px-6 text-[15px] font-medium leading-5 tracking-[-0.8px] transition-all duration-[.3s]" href="<?= htmlspecialcharsbx($slide['BUTTON_LINK']) ?>" style="background-color:<?= htmlspecialcharsbx($buttonBg) ?>;color:<?= htmlspecialcharsbx($buttonColor) ?>;border-color:color-mix(in srgb, <?= htmlspecialcharsbx($buttonBg) ?> 60%, transparent)"><?= htmlspecialcharsbx($slide['BUTTON_TEXT']) ?></a>
                <?php } ?>
            </div>
            <?php if ($slide['IMAGE'] !== '') { ?>
                <img class="h-auto w-full max-w-[435px] self-center lg:justify-self-end" src="<?= htmlspecialcharsbx($slide['IMAGE']) ?>" width="435" height="455" alt="">
            <?php } ?>
        </div>
    <?php } ?>
    <?php if (count($slides) > 1) { ?>
        <div class="mt-6 flex items-center justify-center gap-[25px] lg:justify-start">
            <button class="<?= $arrow ?>" type="button" data-resource-slide-prev disabled aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_LANDING_SLIDES_PREV')) ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="17" viewBox="0 0 14 17" fill="none" aria-hidden="true">
                    <g clip-path="url(#belveb-slide-prev)">
                        <path d="M8.84375 15.381L2.59375 8.30477L8.84375 1.22852" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </g>
                    <defs>
                        <clipPath id="belveb-slide-prev">
                            <rect width="17" height="14" fill="white" transform="translate(14) rotate(90)"/>
                        </clipPath>
                    </defs>
                </svg>
            </button>
            <button class="<?= $arrow ?>" type="button" data-resource-slide-next aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_LANDING_SLIDES_NEXT')) ?>">
                <svg class="-scale-x-100" xmlns="http://www.w3.org/2000/svg" width="14" height="17" viewBox="0 0 14 17" fill="none" aria-hidden="true">
                    <g clip-path="url(#belveb-slide-next)">
                        <path d="M8.84375 15.381L2.59375 8.30477L8.84375 1.22852" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </g>
                    <defs>
                        <clipPath id="belveb-slide-next">
                            <rect width="17" height="14" fill="white" transform="translate(14) rotate(90)"/>
                        </clipPath>
                    </defs>
                </svg>
            </button>
        </div>
    <?php } ?>
</section>
