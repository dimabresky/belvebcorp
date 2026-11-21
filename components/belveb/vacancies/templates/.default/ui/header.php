<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-header">
    <header class="flex w-full flex-col">
        <h2 class="text-[30px] font-bold leading-7 tracking-[-0.8px] text-foreground">{{ text('BELVEB_VACANCIES_PAGE_TITLE') }}</h2>
        <p v-if="subtitle" class="mt-2 max-w-[720px] whitespace-pre-line text-[15px] leading-[22px] text-muted">{{ subtitle }}</p>
    </header>
</template>
