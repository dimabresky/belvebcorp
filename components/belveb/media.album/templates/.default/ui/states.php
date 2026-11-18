<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var string $templateFolder */

$iconError = $templateFolder . '/images/icon-error.svg';
$iconEmpty = $templateFolder . '/images/icon-hourglass.svg';
?>
<div v-if="status === 'error'" class="flex flex-col items-center px-4 py-16 text-center">
    <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-[#ffd9dd]">
        <img src="<?= htmlspecialcharsbx($iconError) ?>" width="30" height="30" alt="">
    </span>
    <p class="mt-6 text-[25px] font-medium leading-[28px] text-heading">{{ text('BELVEB_MEDIA_ALBUM_ERROR_TITLE') }}</p>
    <p class="mt-2.5 text-[18px] leading-[22px] text-muted">{{ text('BELVEB_MEDIA_ALBUM_ERROR_TEXT') }}</p>
    <button type="button" class="btn btn-primary mt-6 px-8" @click="reload">{{ text('BELVEB_MEDIA_ALBUM_RETRY') }}</button>
</div>
<div v-else-if="status === 'loading'" class="mt-8 flex min-h-[120px] items-center justify-center" role="status" aria-live="polite" :aria-label="text('BELVEB_MEDIA_ALBUM_LOADING')">
    <ui-loader></ui-loader>
</div>
<div v-else-if="total === 0" class="flex flex-col items-center px-4 py-16 text-center">
    <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-tint">
        <img src="<?= htmlspecialcharsbx($iconEmpty) ?>" width="30" height="30" alt="">
    </span>
    <p class="mt-6 text-[25px] font-medium leading-[28px] text-heading">{{ text('BELVEB_MEDIA_ALBUM_EMPTY_TITLE') }}</p>
    <p class="mt-2.5 text-[18px] leading-[22px] text-muted">{{ text('BELVEB_MEDIA_ALBUM_EMPTY_TEXT') }}</p>
</div>
