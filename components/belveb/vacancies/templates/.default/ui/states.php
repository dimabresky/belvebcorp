<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-states">
    <div class="flex min-h-[240px] flex-col items-center justify-center px-4 py-10 text-center" role="status">
        <img :src="images + (status === 'error' ? 'icon-error.svg' : 'icon-empty.svg')" width="85" height="85" alt="">
        <p class="mt-[15px] text-[20px] font-medium leading-[22px] text-heading">{{ title }}</p>
        <p v-if="status === 'error'" class="mt-2.5 text-[18px] leading-[17px] text-muted">{{ text('BELVEB_VACANCIES_LOAD_ERROR_TEXT') }}</p>
        <button
            v-if="status === 'empty'"
            type="button"
            class="btn btn-primary mt-6"
            :disabled="busy"
            @click="$emit('reset')"
        >{{ text('BELVEB_VACANCIES_EMPTY_RESET') }}</button>
        <button
            v-else-if="status === 'error'"
            type="button"
            class="btn btn-primary mt-6"
            :disabled="busy"
            @click="$emit('retry')"
        >{{ text('BELVEB_VACANCIES_RETRY') }}</button>
    </div>
</template>
