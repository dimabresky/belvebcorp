<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-head">
    <article class="rounded-[16px] border border-tint bg-surface p-5">
        <div class="flex items-start gap-4">
            <belveb-avatar class="shrink-0" :view="person.avatar || {}" :size="72"></belveb-avatar>
            <div class="min-w-0">
                <p class="text-[18px] font-bold leading-6 text-foreground">{{ person.name }}</p>
                <p v-if="person.position" class="mt-1 text-[13px] leading-4 text-muted">{{ person.position }}</p>
                <p v-if="person.department" class="mt-1 text-[14px] leading-5 text-heading">{{ person.department }}</p>
                <div v-if="person.workLines && person.workLines.length" class="mt-3 flex flex-col gap-1">
                    <p v-for="(line, lineIndex) in person.workLines" :key="'head-work-' + lineIndex" class="flex items-center gap-2 text-[15px] leading-5 text-foreground">
                        <img :src="images + 'icon-phone.svg'" width="17" height="17" alt="">
                        <a :href="line.href || undefined" :aria-label="text('BELVEB_DEPARTMENTS_PHONE')">{{ line.text }}</a>
                    </p>
                </div>
                <div v-else-if="person.mobileLines && person.mobileLines.length" class="mt-3 flex flex-col gap-1">
                    <p v-for="(line, lineIndex) in person.mobileLines" :key="'head-mob-' + lineIndex" class="flex items-center gap-2 text-[15px] leading-5 text-foreground">
                        <img :src="images + 'icon-phone.svg'" width="17" height="17" alt="">
                        <a :href="line.href || undefined" :aria-label="text('BELVEB_DEPARTMENTS_PHONE')">{{ line.text }}</a>
                    </p>
                </div>
                <p v-else-if="person.phone" class="mt-3 flex items-center gap-2 text-[15px] leading-5 text-foreground">
                    <img :src="images + 'icon-phone.svg'" width="17" height="17" alt="">
                    <a :href="person.tel || undefined" :aria-label="text('BELVEB_DEPARTMENTS_PHONE')">{{ person.phone }}</a>
                </p>
                <p v-if="person.email" class="mt-1 flex items-start gap-2 text-[15px] leading-5 text-foreground">
                    <img class="mt-0.5 shrink-0" :src="images + 'icon-email.svg'" width="17" height="17" alt="">
                    <a class="min-w-0 [overflow-wrap:anywhere]" :href="person.mailto || undefined" :aria-label="text('BELVEB_DEPARTMENTS_EMAIL')">{{ person.email }}</a>
                </p>
            </div>
        </div>
    </article>
</template>
