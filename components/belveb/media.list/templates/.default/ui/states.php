<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var string $templateFolder */

$iconError = $templateFolder . '/images/icon-error.svg';
$iconEmpty = belvebTemplateImage('icon-gallery.svg');
$iconNothing = belvebTemplateImage('icon-search.svg');
$iconDate = belvebTemplateImage('icon-calendar-lg.svg');
?>
<div v-if="status === 'loading'" class="mt-8" aria-busy="true">
    <template v-if="defaultLayout">
        <template v-for="block in ['LATEST', 'ALL']" :key="block">
            <p class="text-[20px] font-medium leading-6 text-heading" :class="block === 'ALL' ? 'mt-10' : ''">{{ text('BELVEB_MEDIA_LIST_' + block) }}</p>
            <div class="media-grid mt-4 grid grid-cols-3 gap-[15px]">
                <div v-for="n in 3" :key="n" class="h-[330px] animate-pulse rounded-[10px] bg-gray-100"></div>
            </div>
        </template>
    </template>
    <div v-else class="media-grid grid grid-cols-3 gap-[15px]">
        <div v-for="n in 3" :key="n" class="h-[330px] animate-pulse rounded-[10px] bg-gray-100"></div>
    </div>
</div>
<div v-else-if="status === 'error'" class="flex flex-col items-center px-4 py-16 text-center">
    <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-[#ffd9dd]">
        <img src="<?= htmlspecialcharsbx($iconError) ?>" width="30" height="30" alt="">
    </span>
    <p class="mt-6 text-[25px] font-medium leading-[28px] text-heading">{{ text('BELVEB_MEDIA_LIST_ERROR_TITLE') }}</p>
    <p class="mt-2.5 text-[18px] leading-[22px] text-muted">{{ text('BELVEB_MEDIA_LIST_ERROR_TEXT') }}</p>
    <button type="button" class="btn btn-primary mt-6 px-8" @click="retry">{{ text('BELVEB_MEDIA_LIST_RETRY') }}</button>
</div>
<div v-else-if="view.total === 0" class="flex flex-col items-center px-4 py-16 text-center">
    <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-tint">
        <img v-if="!view.filtered" src="<?= $iconEmpty ?>" width="30" height="30" alt="">
        <img v-else-if="filter.from" src="<?= $iconDate ?>" width="30" height="30" alt="">
        <img v-else src="<?= $iconNothing ?>" width="26" height="26" alt="">
    </span>
    <p class="mt-6 text-[25px] font-medium leading-[28px] text-heading">{{ emptyTitle }}</p>
    <p class="mt-2.5 max-w-[520px] text-[18px] leading-[22px] text-muted">{{ emptyText }}</p>
    <button v-if="view.filtered" type="button" class="media-reset btn btn-primary mt-6 px-8" @click="reset">{{ text('BELVEB_MEDIA_LIST_RESET') }}</button>
</div>
