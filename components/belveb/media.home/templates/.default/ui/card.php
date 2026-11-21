<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$iconCalendar = belvebTemplateImage('icon-calendar-sm.svg');
$iconPin = belvebTemplateImage('icon-pin.svg');
$iconPlaceholder = belvebTemplateImage('icon-gallery.svg');
?>
<template id="media-home-card">
    <article class="event-card">
        <div class="event-card-media">
            <img v-if="card.cover" :src="card.cover.src" :width="card.cover.width" :height="card.cover.height" loading="lazy" alt="">
            <span v-else class="media-home__placeholder">
                <img src="<?= $iconPlaceholder ?>" width="40" height="40" alt="">
            </span>
            <span v-if="card.badge" class="media-home__badge">{{ card.badge }}</span>
        </div>
        <div class="event-card-body">
            <h3 class="media-home__title">{{ card.title }}</h3>
            <p v-if="card.date" class="media-home__date">
                <img src="<?= $iconCalendar ?>" width="15" height="15" alt="">
                <span>{{ card.date }}</span>
            </p>
            <p v-if="card.location" class="media-home__place">
                <img src="<?= $iconPin ?>" width="16" height="13" alt="">
                <span>{{ card.location }}</span>
            </p>
            <a class="media-home__button" :href="card.url">{{ button }}</a>
        </div>
    </article>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('media-home-card', {
    template: '#media-home-card',
    props: {
        card: {type: Object, required: true},
        button: {type: String, required: true},
    },
});
</script>
