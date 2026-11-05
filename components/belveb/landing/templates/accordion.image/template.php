<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$title = \Belveb\Landing\Values::text($arResult['DATA']['title'] ?? '', 160);
$image = \Belveb\Landing\Values::file($arResult['DATA']['image'] ?? '');
$hideImageMobile = in_array($arResult['DATA']['hide_image_mobile'] ?? false, [true, 1, '1', 'Y'], true);
$imageLeft = in_array($arResult['DATA']['image_left'] ?? false, [true, 1, '1', 'Y'], true);
$items = [];
foreach (\Belveb\Landing\Values::rows($arResult['DATA']['items'] ?? [], 12) as $row) {
    $itemTitle = \Belveb\Landing\Values::text($row['title'] ?? '', 160);
    $itemText = \Belveb\Landing\Values::html($row['text'] ?? '');
    $icon = \Belveb\Landing\Values::file($row['icon'] ?? '');
    if ($itemTitle === '' && $itemText === '') {
        continue;
    }
    $items[] = ['TITLE' => $itemTitle, 'TEXT' => $itemText, 'ICON' => $icon];
}
if ($title === '' && $items === []) {
    return;
}

$motion = 'transition-all duration-[.3s]';
$iconOn = $motion . ' flex size-12 shrink-0 items-center justify-center rounded-[10px] bg-[#6177F3] text-white';
$iconOff = $motion . ' flex size-12 shrink-0 items-center justify-center rounded-[10px] bg-[#e7e7f0] text-[#9799B1]';
$chevronOn = $motion . ' ml-auto mt-1.5 size-2.5 shrink-0 border-b-2 border-r-2 border-[#333740] -rotate-[135deg]';
$chevronOff = $motion . ' ml-auto mt-1.5 size-2.5 shrink-0 border-b-2 border-r-2 border-[#333740] rotate-45';
?>
<section data-belveb-accordion-image data-image-side="<?= $imageLeft ? 'left' : 'right' ?>" data-image-mobile="<?= $hideImageMobile ? 'hide' : 'show' ?>">
    <div class="min-w-0">
        <?php if ($title !== '') { ?>
            <h2 class="break-words text-[28px] font-bold leading-[1.1] tracking-[-0.8px] text-[#333740] sm:text-[35px]"><?= htmlspecialcharsbx($title) ?></h2>
        <?php } ?>
        <div class="mt-5 divide-y divide-[#e7e7f0]" data-resource-accordion>
            <?php foreach ($items as $index => $item) {
                $open = $index === 0;
                ?>
                <div class="py-3" data-resource-accordion-item>
                    <button class="flex w-full cursor-pointer items-start gap-[18px] text-left" type="button" data-resource-accordion-toggle aria-expanded="<?= $open ? 'true' : 'false' ?>">
                        <span class="<?= $open ? $iconOn : $iconOff ?>" data-resource-accordion-icon data-class-on="<?= htmlspecialcharsbx($iconOn) ?>" data-class-off="<?= htmlspecialcharsbx($iconOff) ?>">
                            <?php if ($item['ICON'] !== '') { ?>
                                <span class="block size-[34px] bg-current [mask-position:center] [mask-repeat:no-repeat] [mask-size:contain] [-webkit-mask-position:center] [-webkit-mask-repeat:no-repeat] [-webkit-mask-size:contain]" style="mask-image:url('<?= htmlspecialcharsbx($item['ICON']) ?>');-webkit-mask-image:url('<?= htmlspecialcharsbx($item['ICON']) ?>')"></span>
                            <?php } else { ?>
                                <span data-belveb-accordion-num><?= (int) $index + 1 ?></span>
                            <?php } ?>
                        </span>
                        <span class="min-w-0 flex-1 break-words pt-2.5 text-[22px] font-bold leading-[1.1] tracking-[-0.8px] text-[#333740] sm:pt-3 sm:text-[25px]"><?= htmlspecialcharsbx($item['TITLE']) ?></span>
                        <span class="<?= $open ? $chevronOn : $chevronOff ?>" data-resource-accordion-chevron data-class-on="<?= htmlspecialcharsbx($chevronOn) ?>" data-class-off="<?= htmlspecialcharsbx($chevronOff) ?>" aria-hidden="true"></span>
                    </button>
                    <?php if ($item['TEXT'] !== '') { ?>
                        <div class="<?= $motion ?> grid <?= $open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]' ?>" data-resource-accordion-panel>
                            <div class="overflow-hidden">
                                <div class="pl-16 pt-2 text-[18px] leading-normal tracking-[-0.16px] text-[rgba(11,13,19,0.7)] sm:text-[20px] [&_a]:text-[#6177F3]"><?= $item['TEXT'] ?></div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </div>
    <?php if ($image !== '') { ?>
        <img src="<?= htmlspecialcharsbx($image) ?>" width="435" height="455" alt="">
    <?php } ?>
</section>
