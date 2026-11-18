<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$iconSearch = belvebTemplateImage('icon-search.svg');
$iconCross = belvebTemplateImage('icon-cross.svg');
$iconCalendar = belvebTemplateImage('icon-calendar-input.svg');
?>
<div class="mt-5 flex items-start gap-2.5">
    <div class="w-[435px]">
        <label class="relative block">
            <span class="sr-only">{{ text('BELVEB_MEDIA_LIST_SEARCH_LABEL') }}</span>
            <input
                v-model="searchText"
                type="search"
                maxlength="100"
                class="h-[52px] w-full rounded-[10px] border bg-surface pr-12 pl-4 text-[15px] leading-normal text-foreground outline-none placeholder:text-muted-soft [&::-webkit-search-cancel-button]:hidden"
                :class="searchError ? 'border-toast-error' : (searchText ? 'border-primary' : 'border-border')"
                :placeholder="text('BELVEB_MEDIA_LIST_SEARCH_PLACEHOLDER')"
                @input="onSearchInput"
                @keydown.enter.prevent="applySearch"
            >
            <span v-if="status === 'loading' && searchText" class="absolute top-1/2 right-4 size-5 -translate-y-1/2 animate-spin rounded-full border-2 border-primary border-t-transparent" aria-hidden="true"></span>
            <button v-else-if="searchText" type="button" class="absolute top-1/2 right-4 -translate-y-1/2" :aria-label="text('BELVEB_MEDIA_LIST_SEARCH_CLEAR')" @click="clearSearch">
                <img src="<?= $iconCross ?>" width="13" height="13" alt="">
            </button>
            <img v-else class="absolute top-1/2 right-4 -translate-y-1/2" src="<?= $iconSearch ?>" width="20" height="20" alt="">
        </label>
        <p v-if="searchError" class="mt-1 text-[14px] leading-[17px] text-toast-error">{{ text('BELVEB_MEDIA_LIST_SEARCH_ERROR') }}</p>
    </div>
    <div ref="dateBox" class="media-date relative w-[240px]">
        <div
            class="flex h-[52px] items-center gap-2.5 rounded-[10px] border px-3"
            :class="dateError ? 'border-toast-error bg-surface' : (filter.from ? 'border-primary bg-tint' : 'border-border bg-surface')"
        >
            <img src="<?= $iconCalendar ?>" width="24" height="24" alt="">
            <span class="flex min-w-0 flex-1 flex-col">
                <span class="text-[11px] leading-[13px] text-muted">{{ text('BELVEB_MEDIA_LIST_DATE_LABEL') }}</span>
                <span class="flex items-center gap-1">
                    <input
                        ref="dateFrom"
                        type="text"
                        inputmode="numeric"
                        maxlength="10"
                        autocomplete="off"
                        class="w-[78px] bg-transparent text-[14px] leading-[17px] font-medium text-heading outline-none placeholder:font-normal placeholder:text-muted-soft"
                        :placeholder="text('BELVEB_MEDIA_LIST_DATE_PLACEHOLDER')"
                        :aria-label="text('BELVEB_MEDIA_LIST_DATE_FROM')"
                    >
                    <span class="text-[14px] leading-[17px] text-muted" aria-hidden="true">–</span>
                    <input
                        ref="dateTo"
                        type="text"
                        inputmode="numeric"
                        maxlength="10"
                        autocomplete="off"
                        class="w-[78px] bg-transparent text-[14px] leading-[17px] font-medium text-heading outline-none placeholder:font-normal placeholder:text-muted-soft"
                        :placeholder="text('BELVEB_MEDIA_LIST_DATE_PLACEHOLDER')"
                        :aria-label="text('BELVEB_MEDIA_LIST_DATE_TO')"
                    >
                </span>
            </span>
        </div>
        <p v-if="dateError" class="mt-1 text-[14px] leading-[17px] text-toast-error">{{ text('BELVEB_MEDIA_LIST_DATE_ERROR') }}</p>
    </div>
    <label class="relative block h-[52px] w-[220px] rounded-[10px] border bg-surface" :class="filter.type ? 'border-primary bg-tint' : 'border-border'">
        <span class="absolute top-2 left-3 text-[11px] leading-[13px] text-muted">{{ text('BELVEB_MEDIA_LIST_TYPE_LABEL') }}</span>
        <select
            class="size-full cursor-pointer appearance-none rounded-[10px] bg-transparent pt-[22px] pr-9 pl-3 text-[14px] leading-[17px] font-medium text-heading outline-none"
            :value="filter.type"
            @change="onType"
        >
            <option value="">{{ text('BELVEB_MEDIA_LIST_TYPE_ALL') }}</option>
            <option v-for="type in types" :key="type.key" :value="type.key">{{ type.label }}</option>
        </select>
        <svg class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m4 6 4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </label>
</div>
