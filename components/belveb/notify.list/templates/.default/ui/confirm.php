<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<ui-modal v-if="confirmOpen" panel-class="w-full max-w-[448px]" labelled-by="notify-list-confirm-title" initial-focus="#notify-list-confirm-cancel" @close="confirmOpen = false">
    <div class="rounded-[20px] bg-surface px-6 py-8 text-center shadow-[0_25px_50px_-12px_rgba(0,0,0,0.25)]">
        <h2 id="notify-list-confirm-title" class="text-[20px] font-medium leading-6 text-heading">{{ text('BELVEB_NOTIFY_LIST_CONFIRM_TITLE') }}</h2>
        <p class="mt-2 text-[15px] leading-5 text-heading">{{ text('BELVEB_NOTIFY_LIST_CONFIRM_TEXT', { '#COUNT#': selectedCount }) }}</p>
        <div class="mt-6 flex justify-center gap-3">
            <button
                id="notify-list-confirm-cancel"
                type="button"
                class="btn notify-list-confirm-cancel h-[45px] min-w-[120px] rounded-md bg-tint px-6 text-[15px] text-muted-strong"
                @click="confirmOpen = false"
            >{{ text('BELVEB_NOTIFY_LIST_CONFIRM_CANCEL') }}</button>
            <button
                type="button"
                class="btn notify-list-confirm-delete h-[45px] min-w-[120px] rounded-md bg-danger px-6 text-[15px] text-surface"
                :disabled="busy"
                @click="confirmDelete"
            >{{ text('BELVEB_NOTIFY_LIST_CONFIRM_OK') }}</button>
        </div>
    </div>
</ui-modal>
