<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div
    v-if="newer > 0"
    class="max-w-[736px] rounded-[12px] bg-tint px-4 py-3 text-[15px] text-heading"
    role="status"
    data-notify-list-newer
>
    {{ text('BELVEB_NOTIFY_LIST_NEWER', { '#COUNT#': newer }) }}
    <button type="button" class="notify-list-newer font-medium text-primary" :disabled="busy" @click="showNewer">{{ text('BELVEB_NOTIFY_LIST_NEWER_SHOW') }}</button>
</div>
<div v-if="showSkeleton" class="flex max-w-[736px] flex-col gap-5">
    <div v-for="n in 3" :key="'skel-' + n" class="flex gap-3 rounded-[20px] border border-border px-2.5 py-5">
        <span class="notify-list-skel size-[15px] rounded"></span>
        <span class="notify-list-skel size-[25px] rounded-[12.5px]"></span>
        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <span class="notify-list-skel h-4 w-1/2 rounded"></span>
            <span class="notify-list-skel h-3 w-full rounded"></span>
            <span class="notify-list-skel h-3 w-1/3 rounded"></span>
        </div>
    </div>
</div>
<div v-else-if="status === 'error'" class="flex w-full flex-col items-center px-4 py-10 text-center">
    <img :src="icon('error')" width="85" height="85" alt="">
    <p class="mt-[15px] text-[20px] font-medium leading-[22px] text-heading">{{ text('BELVEB_NOTIFY_LIST_ERROR_TITLE') }}</p>
    <p class="mt-2.5 text-[18px] leading-[17px] text-muted">{{ text('BELVEB_NOTIFY_LIST_ERROR_TEXT') }}</p>
    <button type="button" class="btn notify-list-retry btn-primary-sm mt-6 h-[35px] min-w-[137px] rounded-[10px] px-[25px] text-[18px] font-medium" :disabled="busy" @click="retry">{{ text('BELVEB_NOTIFY_LIST_ERROR_RETRY') }}</button>
</div>
<div v-else-if="status === 'empty'" class="flex w-full flex-col items-center px-6 py-10 text-center">
    <img :src="icon('empty')" width="85" height="85" alt="">
    <p class="mt-[15px] text-[20px] font-medium leading-[22px] text-heading">{{ text('BELVEB_NOTIFY_LIST_EMPTY_TITLE') }}</p>
    <p class="mt-2.5 max-w-[319px] text-[18px] leading-[17px] text-muted">{{ text('BELVEB_NOTIFY_LIST_EMPTY_TEXT') }}</p>
</div>
<div v-else-if="status === 'notFound'" class="flex w-full flex-col items-center px-6 py-10 text-center">
    <img :src="icon('empty')" width="85" height="85" alt="">
    <p class="mt-[15px] text-[20px] font-medium leading-[22px] text-heading">{{ text('BELVEB_NOTIFY_LIST_NOT_FOUND_TITLE') }}</p>
    <p class="mt-2.5 text-[18px] leading-[17px] text-muted">{{ text('BELVEB_NOTIFY_LIST_NOT_FOUND_TEXT') }}</p>
</div>
