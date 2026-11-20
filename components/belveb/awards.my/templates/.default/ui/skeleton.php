<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="awards-my-list" aria-hidden="true">
    <div v-for="n in skelCount" :key="'skel-' + n" class="awards-my-card">
        <span class="awards-skel ml-auto h-6 w-12 rounded"></span>
        <span class="awards-skel mt-3 h-5 w-2/3 rounded"></span>
        <span class="awards-skel mt-3 h-4 w-1/3 rounded"></span>
        <span class="awards-skel mt-3 h-4 w-1/2 rounded"></span>
        <span class="awards-skel mt-4 h-9 w-40 rounded"></span>
    </div>
</div>
