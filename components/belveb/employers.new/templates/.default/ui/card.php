<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="new-card">
    <article class="new-card flex h-full flex-col rounded-[20px] bg-surface">
        <div class="flex items-start gap-[11px]">
            <span class="new-card__photo relative shrink-0">
                <belveb-avatar-frame :view="person.avatar || {}" :size="85"></belveb-avatar-frame>
                <span v-if="giftIcon" class="new-card__gift" aria-hidden="true"><img :src="giftIcon" alt=""></span>
            </span>
            <div class="mt-[9px] min-w-0 flex-1">
                <a v-if="person.href" class="block text-[18px] font-bold leading-[22px] text-foreground" :href="person.href">{{ person.name }}</a>
                <p v-else class="text-[18px] font-bold leading-[22px] text-foreground">{{ person.name }}</p>
                <p v-if="person.position" class="mt-[5px] text-[13px] leading-[15px] text-muted">{{ person.position }}</p>
                <p v-if="person.department" class="new-card__dept mt-[5px] text-[15px] leading-[15px]">{{ person.department }}</p>
                <span
                    v-if="person.startLabel"
                    class="mt-[15px] inline-flex h-[25px] items-center rounded-[10px] px-[15px] text-[15px] leading-[15px]"
                    :class="person.isFirstDay ? 'bg-primary text-white' : 'bg-tint text-muted'"
                >{{ person.startLabel }}</span>
                <div v-if="person.duties" class="mt-[10px]">
                    <p class="text-[13px] font-medium leading-[15px] text-muted">{{ text('BELVEB_NEW_DUTIES') }}</p>
                    <p class="mt-[5px] text-[13px] leading-[15px] text-foreground">{{ person.duties }}</p>
                </div>
                <div
                    v-if="person.phone || person.email || person.office || (person.manager && person.manager.name)"
                    class="flex flex-col gap-[10px]"
                    :class="person.duties ? 'mt-[5px]' : 'mt-[10px]'"
                >
                    <template v-if="person.workLines && person.workLines.length">
                        <a v-for="(line, phoneIndex) in person.workLines" :key="'welcome-work-' + phoneIndex" class="flex items-center gap-[10px] text-[13px] leading-[15px] text-foreground" :href="line.href || undefined">
                            <img :src="phoneIcon" width="15" height="15" alt="">
                            <span>{{ line.text }}</span>
                        </a>
                    </template>
                    <template v-else-if="person.mobileLines && person.mobileLines.length">
                        <a v-for="(line, phoneIndex) in person.mobileLines" :key="'welcome-mob-' + phoneIndex" class="flex items-center gap-[10px] text-[13px] leading-[15px] text-foreground" :href="line.href || undefined">
                            <img :src="phoneIcon" width="15" height="15" alt="">
                            <span>{{ line.text }}</span>
                        </a>
                    </template>
                    <a v-else-if="person.phone" class="flex items-center gap-[10px] text-[13px] leading-[15px] text-foreground" :href="'tel:' + person.phone">
                        <img :src="phoneIcon" width="15" height="15" alt="">
                        <span>{{ person.phone }}</span>
                    </a>
                    <a v-if="person.email" class="flex items-center gap-[10px] text-[13px] leading-[15px] text-foreground" :href="'mailto:' + person.email">
                        <img :src="mailIcon" width="15" height="15" alt="">
                        <span>{{ person.email }}</span>
                    </a>
                    <p v-if="person.office" class="flex items-center gap-[10px] text-[13px] leading-[15px] text-foreground">
                        <img :src="officeIcon" width="15" height="15" alt="">
                        <span>{{ person.office }}</span>
                    </p>
                    <p v-if="person.manager && person.manager.name" class="flex items-center gap-[5px] text-[13px] font-medium leading-[15px] text-muted">
                        <span>{{ text('BELVEB_NEW_MANAGER') }}</span>
                        <a v-if="person.manager.href" class="text-primary underline" :href="person.manager.href">{{ person.manager.name }}</a>
                        <span v-else>{{ person.manager.name }}</span>
                    </p>
                </div>
            </div>
        </div>
        <div class="new-card__foot">
            <div class="new-card__rule">
                <button
                    v-if="person.canGreet"
                    type="button"
                    class="new-card__btn inline-flex cursor-pointer items-center justify-center rounded-[5px] bg-accent text-[15px] font-medium text-white"
                    @click="$emit('greet', person)"
                >{{ text('BELVEB_NEW_GREET') }}</button>
                <button
                    v-else
                    type="button"
                    disabled
                    class="new-card__btn inline-flex cursor-pointer items-center justify-center rounded-[5px] bg-tint text-[15px] font-medium text-muted"
                >{{ text('BELVEB_NEW_GREETED') }}</button>
            </div>
        </div>
    </article>
</template>
