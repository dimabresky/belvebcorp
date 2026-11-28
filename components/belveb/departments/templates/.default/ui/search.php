<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-search">
    <div class="flex items-center gap-4">
        <label class="relative block h-[55px] min-w-0 flex-1">
            <span class="sr-only">{{ text('BELVEB_DEPARTMENTS_SEARCH_LABEL') }}</span>
            <input
                type="search"
                class="h-[55px] w-full rounded-[15px] border border-border bg-surface pr-12 pl-[15px] text-[15px] text-foreground outline-none placeholder:text-muted-soft [&::-webkit-search-cancel-button]:hidden"
                :value="value"
                :placeholder="text('BELVEB_DEPARTMENTS_SEARCH')"
                maxlength="100"
                @input="$emit('input', $event.target.value)"
            >
            <img class="pointer-events-none absolute top-1/2 right-[15px] -translate-y-1/2" :src="images + 'icon-search.svg'" width="20" height="20" alt="">
        </label>
        <button type="button" class="departments-reset shrink-0 text-[15px] font-medium text-primary" @click="$emit('reset')">{{ text('BELVEB_DEPARTMENTS_RESET') }}</button>
    </div>
</template>
