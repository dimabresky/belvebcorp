<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-blocks">
    <div v-if="blocks.length" class="mt-3 flex flex-col gap-4 text-[14px] leading-5 text-foreground">
        <section v-for="block in blocks" :key="block.code">
            <h4 class="font-bold">{{ block.title }}</h4>
            <div class="vacancies-html mt-1" v-html="block.html"></div>
        </section>
    </div>
</template>
