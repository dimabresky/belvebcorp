<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $header */

$cover = is_array($header['cover']) ? $header['cover'] : null;
?>
<header class="rounded-[10px] bg-tint p-5">
    <a id="media-album-back" class="inline-flex items-center gap-1.5 text-[14px] leading-[17px] text-primary" href="<?= htmlspecialcharsbx($header['backUrl']) ?>">
        <img class="rotate-180" src="<?= belvebTemplateImage('icon-chevron-right.svg') ?>" width="13" height="13" alt=""><?= GetMessage('BELVEB_MEDIA_ALBUM_BACK') ?>
    </a>
    <div class="mt-4 flex items-center gap-6">
        <?php if ($cover !== null) { ?>
            <img class="aspect-[440/360] w-[262px] shrink-0 rounded-[5px] object-cover" src="<?= htmlspecialcharsbx($cover['src']) ?>" width="<?= (int) $cover['width'] ?>" height="<?= (int) $cover['height'] ?>" alt="">
        <?php } else { ?>
            <span class="flex aspect-[440/360] w-[262px] shrink-0 items-center justify-center rounded-[5px] bg-gray-100">
                <img src="<?= belvebTemplateImage('icon-gallery.svg') ?>" width="40" height="40" alt="">
            </span>
        <?php } ?>
        <div class="min-w-0 flex-1">
            <h2 class="text-[25px] font-medium leading-[30px] text-heading"><?= htmlspecialcharsbx($header['name']) ?></h2>
            <ul class="mt-3 flex flex-col gap-2.5 text-[16px] leading-5 text-foreground">
                <?php if ($header['location'] !== '') { ?>
                    <li class="flex items-center gap-2.5">
                        <img src="<?= belvebTemplateImage('icon-pin.svg') ?>" width="16" height="13" alt=""><?= htmlspecialcharsbx($header['location']) ?>
                    </li>
                <?php } ?>
                <?php if ($header['date'] !== '') { ?>
                    <li class="flex items-center gap-2.5">
                        <img src="<?= belvebTemplateImage('icon-calendar-sm.svg') ?>" width="15" height="15" alt=""><?= GetMessage('BELVEB_MEDIA_ALBUM_DATE', ['#DATE#' => htmlspecialcharsbx($header['date'])]) ?>
                    </li>
                <?php } ?>
                <?php if ($header['photosText'] !== '') { ?>
                    <li class="flex items-center gap-2.5">
                        <img src="<?= belvebTemplateImage('icon-gallery.svg') ?>" width="16" height="16" alt=""><?= htmlspecialcharsbx($header['photosText']) ?>
                    </li>
                <?php } ?>
            </ul>
        </div>
        <div id="media-album-actions" class="shrink-0"></div>
    </div>
</header>
