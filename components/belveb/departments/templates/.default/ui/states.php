<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-states">
    <div class="flex min-h-[180px] flex-col items-center justify-center px-4 py-8 text-center" role="status">
        <img v-if="images" :src="images + (status === 'error' ? 'icon-error.svg' : 'icon-empty.svg')" width="72" height="72" alt="">
        <p class="mt-4 text-[18px] font-medium leading-6 text-heading">{{ title }}</p>
        <p v-if="status === 'error'" class="mt-2 text-[15px] leading-5 text-muted">{{ text('BELVEB_DEPARTMENTS_LOAD_ERROR_TEXT') }}</p>
        <button
            v-if="status === 'empty' || status === 'docs-search'"
            type="button"
            class="departments-reset mt-5 text-[15px] font-medium text-primary"
            :disabled="busy"
            @click="$emit('reset')"
        >{{ text('BELVEB_DEPARTMENTS_EMPTY_RESET') }}</button>
        <button
            v-else-if="status === 'error' || status === 'missing'"
            type="button"
            class="departments-reset mt-5 text-[15px] font-medium text-primary"
            :disabled="busy"
            @click="$emit('retry')"
        >{{ text('BELVEB_DEPARTMENTS_RETRY') }}</button>
    </div>
</template>
