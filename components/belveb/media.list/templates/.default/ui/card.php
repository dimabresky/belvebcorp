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
    <a :href="card.url" class="flex h-full flex-col overflow-hidden rounded-[10px] border border-border bg-surface transition-shadow hover:shadow-[0_6px_20px_rgba(13,12,84,0.12)]">
        <span class="relative block aspect-[2/1] w-full bg-gray-100">
            <img v-if="card.cover" class="size-full object-cover" :src="card.cover.src" :width="card.cover.width" :height="card.cover.height" loading="lazy" alt="">
            <span v-else class="flex size-full items-center justify-center">
                <img src="<?= $iconPlaceholder ?>" width="40" height="40" alt="">
            </span>
            <span v-if="card.badge" class="absolute top-2.5 left-2.5 rounded-full bg-surface px-3 py-1 text-[12px] leading-[14px] text-heading">{{ card.badge }}</span>
        </span>
        <span class="flex flex-1 flex-col gap-2 p-4">
            <span class="line-clamp-2 min-h-[44px] text-[18px] font-medium leading-[22px] text-heading">{{ card.title }}</span>
            <span v-if="card.date" class="flex items-center gap-2 text-[14px] leading-[17px] text-foreground">
                <img src="<?= $iconCalendar ?>" width="15" height="15" alt="">{{ card.date }}
            </span>
            <span v-if="card.location" class="flex items-center gap-2 text-[14px] leading-[17px] text-foreground">
                <img src="<?= $iconPin ?>" width="16" height="13" alt="">{{ card.location }}
            </span>
            <span class="btn btn-primary-sm mt-auto w-full justify-center">{{ button }}</span>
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
