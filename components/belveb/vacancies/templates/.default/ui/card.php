<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-card">
    <article
        :id="'vacancy-' + item.id"
        class="vacancy-card scroll-mt-[120px] rounded-[20px] border"
        :class="open ? 'border-border bg-[#e9ecff]' : 'border-muted-soft bg-surface'"
        data-vacancy-card
        @click="onCardClick"
    >
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <span
                    v-if="item.managerial"
                    class="mb-2 inline-flex h-[30px] items-center rounded-[32px] bg-[#f5d76e] px-3.5 text-[13px] leading-none text-foreground"
                >{{ text('BELVEB_VACANCIES_CARD_MANAGERIAL') }}</span>
                <h2 class="text-[20px] font-bold leading-6 text-foreground">{{ item.name }}</h2>
                <p v-if="item.department" class="mt-1 text-[15px] leading-5 text-muted">{{ item.department }}</p>
                <p v-if="item.place" class="mt-3 flex items-center gap-2 text-[14px] text-primary">
                    <img :src="images + 'icon-location.svg'" width="16" height="16" alt="" aria-hidden="true">
                    <span>{{ item.place }}</span>
                </p>
                <p v-if="item.date" class="mt-1.5 flex items-center gap-2 text-[14px] text-primary">
                    <img :src="images + 'icon-calendar.svg'" width="16" height="16" alt="" aria-hidden="true">
                    <span>{{ item.date }} г.</span>
                </p>
            </div>
            <div class="vacancy-card__side flex shrink-0 flex-col items-end gap-3">
                <button
                    type="button"
                    class="vacancy-more inline-flex size-[30px] cursor-pointer items-center justify-center rounded-full border"
                    :class="{'is-open': open}"
                    :aria-expanded="open ? 'true' : 'false'"
                    :aria-controls="'vacancy-panel-' + item.id"
                    :aria-label="open ? text('BELVEB_VACANCIES_CARD_LESS') : text('BELVEB_VACANCIES_CARD_MORE')"
                >
                    <img :src="images + 'icon-expand.svg'" width="12" height="12" alt="">
                </button>
                <a
                    v-if="!user"
                    class="vacancy-apply btn btn-primary w-[212px]"
                    :href="loginHref"
                >{{ text('BELVEB_VACANCIES_CARD_LOGIN') }}</a>
                <button
                    v-else-if="item.applied"
                    type="button"
                    class="vacancy-apply btn btn-primary w-[212px]"
                    disabled
                >{{ text('BELVEB_VACANCIES_CARD_APPLIED') }}</button>
                <button
                    v-else
                    type="button"
                    class="vacancy-apply btn btn-primary w-[212px]"
                    :disabled="busy"
                    @click.stop="$emit('apply')"
                >{{ text('BELVEB_VACANCIES_CARD_APPLY') }}</button>
            </div>
        </div>
        <transition
            name="vacancy-panel"
            @enter="onPanelEnter"
            @after-enter="onPanelAfter"
            @leave="onPanelLeave"
        >
        <div
            v-if="open"
            :id="'vacancy-panel-' + item.id"
            class="vacancy-panel"
        >
        <div class="vacancy-panel__body mt-5 rounded-[15px] bg-surface p-5 sm:pt-[18px] sm:pr-[23px] sm:pb-[17px] sm:pl-[30px]">
            <div class="flex flex-col gap-5 lg:flex-row">
                <div class="min-w-0 flex-1">
                    <h3 class="text-[25px] font-bold leading-7 text-foreground">{{ text('BELVEB_VACANCIES_CARD_DESCRIPTION') }}</h3>
                    <vacancies-blocks :blocks="item.blocks || []"></vacancies-blocks>
                </div>
                <div class="flex w-full shrink-0 flex-col gap-[10px] lg:w-[368px]">
                    <vacancies-contact v-if="item.contact" :contact="item.contact" :images="images"></vacancies-contact>
                    <vacancies-documents v-if="item.documents && item.documents.length" :documents="item.documents" :images="images"></vacancies-documents>
                </div>
            </div>
        </div>
        </div>
        </transition>
    </article>
</template>
