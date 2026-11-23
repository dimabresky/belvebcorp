<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="absent-skeleton">
    <div class="flex flex-col gap-4" aria-hidden="true">
        <div v-for="n in 4" :key="'absent-skel-' + n" class="absent-card flex items-center gap-5 rounded-[20px] bg-surface p-6">
            <span class="absent-skel absent-skel-avatar shrink-0 rounded-full"></span>
            <span class="flex min-w-0 flex-1 flex-col gap-2">
                <span class="absent-skel h-4 w-2/5 rounded"></span>
                <span class="absent-skel h-3 w-1/4 rounded"></span>
                <span class="absent-skel h-3 w-1/3 rounded"></span>
                <span class="absent-skel h-3 w-1/2 rounded"></span>
            </span>
        </div>
    </div>
</template>
