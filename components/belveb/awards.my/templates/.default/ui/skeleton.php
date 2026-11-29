<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="awards-my-list" aria-hidden="true">
    <div v-for="n in skelCount" :key="'skel-' + n" class="awards-my-card">
        <span class="awards-skel awards-my-skel-chip"></span>
        <span class="awards-skel awards-my-skel-title"></span>
        <span class="awards-skel awards-my-skel-date"></span>
    </div>
</div>
