<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="new-skeleton">
    <div class="new-grid" aria-hidden="true">
        <div v-for="n in 3" :key="'new-skel-' + n" class="new-card flex items-start gap-4 rounded-[20px] bg-surface p-6">
            <span class="new-skel new-skel-avatar shrink-0 rounded-full"></span>
            <span class="flex min-w-0 flex-1 flex-col gap-2">
                <span class="new-skel h-4 w-2/5 rounded"></span>
                <span class="new-skel h-3 w-3/5 rounded"></span>
                <span class="new-skel h-3 w-1/3 rounded"></span>
                <span class="new-skel h-3 w-1/2 rounded"></span>
            </span>
        </div>
    </div>
</template>
