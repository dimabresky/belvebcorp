<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$iconCalendar = belvebTemplateImage('icon-calendar-sm.svg');
$iconPin = belvebTemplateImage('icon-pin.svg');
$iconPlaceholder = belvebTemplateImage('icon-gallery.svg');
?>
<template id="media-home-card">
    <article class="event-card h-full w-[230px] shrink-0 grow-0">
        <div class="event-card-media">
            <img v-if="card.cover" :src="card.cover.src" :width="card.cover.width" :height="card.cover.height" loading="lazy" alt="">
            <span v-else class="flex size-full items-center justify-center bg-gray-100">
                <img src="<?= $iconPlaceholder ?>" width="40" height="40" alt="">
            </span>
            <span v-if="card.badge" class="absolute top-[10px] left-2 inline-flex min-h-[25px] items-center rounded-md bg-[var(--color-canvas)] px-2 py-0.5 text-[10px] leading-5 tracking-[-0.8px] text-[var(--color-foreground)]">{{ card.badge }}</span>
        </div>
        <div class="event-card-body min-h-[160px] px-[15px] py-[10px]">
            <h3 class="line-clamp-2 text-[15px] font-medium leading-[23px] tracking-[-0.18px] text-[var(--color-heading)]">{{ card.title }}</h3>
            <p v-if="card.date" class="mt-[10px] flex items-center gap-1 text-[11px] leading-[12px] tracking-[-0.18px] text-[#40406a]">
                <img src="<?= $iconCalendar ?>" width="15" height="15" alt="">
                {{ card.date }}
            </p>
            <p v-if="card.location" class="mt-[10px] flex items-start gap-1 text-[11px] leading-[12px] tracking-[-0.18px] text-[#40406a]">
                <img class="mt-px shrink-0" src="<?= $iconPin ?>" width="16" height="13" alt="">
                {{ card.location }}
            </p>
            <div class="min-h-[24px] flex-1" aria-hidden="true"></div>
            <a class="btn h-10 w-full rounded-md bg-[var(--color-accent)] text-[15px] font-medium leading-5 tracking-[-0.8px] text-white" :href="card.url">{{ button }}</a>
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
