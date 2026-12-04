<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="absent-states">
    <div class="flex min-h-[240px] flex-col items-center justify-center px-4 py-10 text-center" role="status">
        <img :src="images + icon" width="72" height="72" alt="">
        <p class="mt-4 text-[20px] font-medium leading-6 text-heading">{{ title }}</p>
        <p v-if="caption" class="mt-2 max-w-[520px] text-[15px] leading-5 text-muted">{{ caption }}</p>
        <button
            v-if="status === 'none'"
            type="button"
            class="absent-reset btn btn-primary mt-6"
            @click="$emit('reset')"
        >{{ text('BELVEB_ABSENT_RESET') }}</button>
        <button
            v-else-if="status === 'error'"
            type="button"
            class="btn btn-primary mt-6"
            @click="$emit('retry')"
        >{{ text('BELVEB_ABSENT_RETRY') }}</button>
    </div>
</template>
