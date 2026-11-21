<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-blocks">
    <div v-if="blocks.length" class="mt-5 flex flex-col gap-[15px] text-[15px] leading-[17px] text-foreground">
        <section v-for="block in blocks" :key="block.code" class="flex flex-col gap-[11px]">
            <h4 class="text-[20px] font-bold leading-7">{{ block.title }}</h4>
            <div class="vacancies-html" v-html="block.html"></div>
        </section>
    </div>
</template>
