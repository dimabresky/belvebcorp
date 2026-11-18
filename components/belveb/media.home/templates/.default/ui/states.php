<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var string $templateFolder */

$iconError = $templateFolder . '/images/icon-error.svg';
$iconEmpty = $templateFolder . '/images/icon-photo-off.svg';
?>
<div v-if="status === 'loading'" class="mt-4 flex flex-wrap items-stretch gap-[10px]" aria-busy="true">
    <article v-for="n in 4" :key="n" class="event-card h-full w-[230px] shrink-0 grow-0">
        <div class="event-card-media animate-pulse bg-gray-100"></div>
        <div class="event-card-body min-h-[160px] px-[15px] py-[10px]">
            <div class="h-[15px] w-4/5 animate-pulse rounded bg-gray-100"></div>
            <div class="mt-[10px] h-[11px] w-3/5 animate-pulse rounded bg-gray-100"></div>
            <div class="mt-[10px] h-[11px] w-2/3 animate-pulse rounded bg-gray-100"></div>
            <div class="mt-auto h-10 w-full animate-pulse rounded-md bg-gray-100"></div>
        </div>
    </article>
</div>
<div v-else-if="status === 'error'" class="mt-4 flex flex-col items-center px-4 py-10 text-center" role="alert">
    <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-[#ffd9dd]">
        <img src="<?= htmlspecialcharsbx($iconError) ?>" width="30" height="30" alt="">
    </span>
    <p class="mt-6 text-[25px] font-medium leading-[22px] text-heading">{{ text('BELVEB_MEDIA_HOME_ERROR_TITLE') }}</p>
    <p class="mt-2.5 text-[20px] leading-[22px] text-muted">{{ text('BELVEB_MEDIA_HOME_ERROR_TEXT') }}</p>
    <button type="button" class="btn mt-6 h-[45px] rounded-md border border-primary px-6 text-[20px] font-medium text-primary" @click="retry">{{ text('BELVEB_MEDIA_HOME_RETRY') }}</button>
</div>
<div v-else-if="!items.length" class="mt-4 flex flex-col items-center px-4 py-10 text-center" role="status">
    <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-tint">
        <img src="<?= htmlspecialcharsbx($iconEmpty) ?>" width="35" height="35" alt="">
    </span>
    <p class="mt-6 text-[25px] font-medium leading-[22px] text-heading">{{ text('BELVEB_MEDIA_HOME_EMPTY_TITLE') }}</p>
    <p class="mt-2.5 text-[20px] leading-[22px] text-muted">{{ filtered ? text('BELVEB_MEDIA_HOME_EMPTY_TEXT') : text('BELVEB_MEDIA_HOME_NONE_TEXT') }}</p>
    <button v-if="filtered" type="button" class="btn mt-6 h-[45px] rounded-md border border-primary px-6 text-[20px] font-medium text-primary" @click="resetFilter">{{ text('BELVEB_MEDIA_HOME_RESET') }}</button>
</div>
