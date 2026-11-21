<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="awards-grid" aria-hidden="true">
    <div v-for="n in skelCount" :key="'skel-' + n" class="awards-card">
        <div class="awards-card__hero awards-skel"></div>
        <div class="awards-card__body">
            <span class="awards-skel size-[65px] rounded-full"></span>
            <div class="awards-card__meta flex flex-col gap-2">
                <span class="awards-skel h-4 w-4/5 rounded"></span>
                <span class="awards-skel h-3 w-1/2 rounded"></span>
                <span class="awards-skel h-3 w-2/3 rounded"></span>
            </div>
        </div>
    </div>
</div>
