<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-skeleton">
    <div class="flex flex-col gap-5" aria-hidden="true">
        <div v-for="n in 8" :key="'skel-' + n" class="h-[140px] rounded-[20px] border border-muted-soft bg-surface p-6">
            <span class="vacancies-skel block h-5 w-2/5 rounded"></span>
            <span class="vacancies-skel mt-3 block h-4 w-1/4 rounded"></span>
            <span class="vacancies-skel mt-4 block h-3 w-1/3 rounded"></span>
        </div>
    </div>
</template>
