<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div v-if="panelStatus === 'loading'" class="flex flex-1 flex-col gap-[15px] px-[22px] py-5">
    <div v-for="n in 4" :key="'skel-' + n" class="flex gap-[23px]">
        <span class="notify-bell-skel size-9 shrink-0 rounded-full"></span>
        <div class="flex min-w-0 flex-1 flex-col">
            <span class="notify-bell-skel h-3 w-[200px] rounded-[6px]"></span>
            <span class="notify-bell-skel mt-2 h-3 w-full rounded-[6px]"></span>
            <span class="notify-bell-skel mt-2 h-3 w-[75px] rounded-[6px]"></span>
        </div>
    </div>
</div>
<div v-else-if="panelStatus === 'error'" class="flex flex-1 flex-col items-center px-4 pb-6 pt-8 text-center">
    <img :src="icon('error')" width="85" height="85" alt="">
    <p class="mt-[15px] text-[20px] font-medium leading-[22px] text-heading">{{ text('BELVEB_NOTIFY_BELL_ERROR_TITLE') }}</p>
    <p class="mt-2.5 text-[18px] leading-[17px] text-muted">{{ text('BELVEB_NOTIFY_BELL_ERROR_TEXT') }}</p>
    <button
        type="button"
        class="btn btn-primary-sm mt-6 h-[35px] min-w-[137px] rounded-[10px] px-[25px] text-[18px] font-medium"
        :disabled="retrying"
        @click="retry"
    >{{ retrying ? text('BELVEB_NOTIFY_BELL_ERROR_LOADING') : text('BELVEB_NOTIFY_BELL_ERROR_RETRY') }}</button>
</div>
<div v-else-if="panelStatus === 'empty'" class="flex flex-1 flex-col items-center px-6 pb-6 pt-10 text-center">
    <img :src="icon('empty')" width="85" height="85" alt="">
    <p class="mt-[15px] text-[20px] font-medium leading-[22px] text-heading">{{ text('BELVEB_NOTIFY_BELL_EMPTY_TITLE') }}</p>
    <p class="mt-2.5 max-w-[319px] text-[18px] leading-[17px] text-muted">{{ text('BELVEB_NOTIFY_BELL_EMPTY_TEXT') }}</p>
</div>
