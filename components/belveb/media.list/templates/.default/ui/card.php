<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$iconCalendar = belvebTemplateImage('icon-calendar-sm.svg');
$iconPin = belvebTemplateImage('icon-pin.svg');
$iconPlaceholder = belvebTemplateImage('icon-gallery.svg');
?>
<template id="media-card">
    <a :href="card.url" class="media-card">
        <span class="media-card__media">
            <img v-if="card.cover" class="media-card__cover" :src="card.cover.src" :width="card.cover.width" :height="card.cover.height" loading="lazy" alt="">
            <span v-else class="media-card__empty">
                <img src="<?= $iconPlaceholder ?>" width="40" height="40" alt="">
            </span>
            <span v-if="card.badge" class="media-card__badge">{{ card.badge }}</span>
        </span>
        <span class="media-card__body">
            <span class="media-card__name">{{ card.title }}</span>
            <span class="media-card__meta">
                <span v-if="card.date" class="media-card__when">
                    <img src="<?= $iconCalendar ?>" width="15" height="15" alt="">
                    <span>{{ card.date }}</span>
                </span>
                <span v-if="card.location" class="media-card__place">
                    <img src="<?= $iconPin ?>" width="16" height="13" alt="">
                    <span>{{ card.location }}</span>
                </span>
            </span>
            <span class="media-card__button">{{ button }}</span>
        </span>
    </a>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('media-card', {
    template: '#media-card',
    props: {
        card: {type: Object, required: true},
        button: {type: String, required: true},
    },
});
</script>
