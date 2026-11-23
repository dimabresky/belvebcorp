<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="new-card">
    <article class="new-card flex h-full flex-col rounded-[20px] bg-surface p-6">
        <div class="flex items-start gap-4">
            <belveb-avatar-frame :view="person.avatar || {}" :size="80"></belveb-avatar-frame>
            <div class="min-w-0">
                <span
                    v-if="person.startLabel"
                    class="inline-flex items-center rounded-full px-3 py-1 text-[13px] font-medium"
                    :class="person.isFirstDay ? 'bg-primary text-white' : 'bg-tint text-muted'"
                >{{ person.startLabel }}</span>
                <a v-if="person.href" class="mt-2 block text-[18px] font-bold text-heading" :href="person.href">{{ person.name }}</a>
                <p v-else class="mt-2 text-[18px] font-bold text-heading">{{ person.name }}</p>
                <p v-if="person.position" class="mt-1 text-[15px] text-muted">{{ person.position }}</p>
                <p v-if="person.department" class="mt-1 text-[15px] text-foreground">{{ person.department }}</p>
            </div>
        </div>
        <p v-if="person.duties" class="mt-4 text-[15px] leading-5 text-foreground">
            <span class="text-muted">{{ text('BELVEB_NEW_DUTIES') }}</span>
            {{ person.duties }}
        </p>
        <div v-if="person.phone || person.email || person.office" class="mt-4 flex flex-col gap-2">
            <a v-if="person.phone" class="flex items-center gap-[5px] text-[15px] text-foreground" :href="'tel:' + person.phone">
                <img :src="phoneIcon" width="17" height="17" alt="">
                <span>{{ person.phone }}</span>
            </a>
            <a v-if="person.email" class="flex items-center gap-[5px] text-[15px] text-foreground" :href="'mailto:' + person.email">
                <img :src="mailIcon" width="17" height="17" alt="">
                <span>{{ person.email }}</span>
            </a>
            <p v-if="person.office" class="flex items-center gap-[5px] text-[15px] text-foreground">
                <img :src="officeIcon" width="17" height="17" alt="">
                <span>{{ person.office }}</span>
            </p>
        </div>
        <p v-if="person.manager && person.manager.name" class="mt-4 text-[15px] text-muted">
            {{ text('BELVEB_NEW_MANAGER') }}
            <a v-if="person.manager && person.manager.href" class="text-primary" :href="person.manager.href">{{ person.manager.name }}</a>
            <span v-else-if="person.manager">{{ person.manager.name }}</span>
        </p>
        <div class="mt-auto pt-5">
            <button
                v-if="person.canGreet"
                type="button"
                class="inline-flex h-[45px] w-full items-center justify-center rounded-full border border-primary text-[15px] font-medium text-primary hover:bg-tint"
                @click="$emit('greet', person)"
            >{{ text('BELVEB_NEW_GREET') }}</button>
            <button
                v-else
                type="button"
                disabled
                class="inline-flex h-[45px] w-full cursor-default items-center justify-center rounded-full border border-border text-[15px] font-medium text-muted"
            >{{ text('BELVEB_NEW_GREETED') }}</button>
        </div>
    </article>
</template>
