<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div v-if="showBannerSkeleton" class="awards-banner awards-skel" aria-hidden="true" data-awards-banner></div>
<div
    v-else-if="banner.title || banner.image"
    class="awards-banner"
    :class="tab ? 'awards-banner--' + tab : ''"
    data-awards-banner
>
    <div class="awards-banner__text">
        <p v-if="banner.tizer" class="awards-banner__tizer">{{ banner.tizer }}</p>
        <h3 v-if="banner.title" class="awards-banner__title">{{ banner.title }}</h3>
        <div v-if="banner.textHtml" class="awards-banner__lead" v-html="banner.textHtml"></div>
    </div>
    <img v-if="banner.image" class="awards-banner__image" :src="banner.image" alt="" aria-hidden="true">
</div>
