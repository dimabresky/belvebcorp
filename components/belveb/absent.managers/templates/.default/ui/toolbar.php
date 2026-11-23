<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="absent-toolbar">
    <div class="absent-toolbar flex flex-wrap items-center gap-4">
        <div class="flex items-center gap-2" role="group" :aria-label="text('BELVEB_ABSENT_PERIOD')">
            <button
                type="button"
                class="h-[55px] rounded-full px-5 text-[15px] font-medium"
                :class="period === 'today' ? 'bg-primary text-white' : 'bg-tint text-muted'"
                :aria-pressed="period === 'today' ? 'true' : 'false'"
                @click="$emit('period', 'today')"
            >{{ text('BELVEB_ABSENT_TODAY') }}</button>
            <button
                type="button"
                class="h-[55px] rounded-full px-5 text-[15px] font-medium"
                :class="period === 'week' ? 'bg-primary text-white' : 'bg-tint text-muted'"
                :aria-pressed="period === 'week' ? 'true' : 'false'"
                @click="$emit('period', 'week')"
            >{{ text('BELVEB_ABSENT_WEEK') }}</button>
        </div>
        <span class="h-8 w-px shrink-0 bg-border" aria-hidden="true"></span>
        <label class="relative block h-[55px] min-w-0 flex-1">
            <span class="sr-only">{{ text('BELVEB_ABSENT_SEARCH_LABEL') }}</span>
            <input
                type="search"
                class="h-[55px] w-full rounded-[15px] border border-border bg-surface pr-12 pl-[15px] text-[15px] text-foreground outline-none placeholder:text-muted-soft [&::-webkit-search-cancel-button]:hidden"
                :value="query"
                :placeholder="text('BELVEB_ABSENT_SEARCH')"
                maxlength="100"
                @input="$emit('input', $event.target.value)"
            >
            <img class="pointer-events-none absolute top-1/2 right-[15px] -translate-y-1/2" :src="searchIcon" width="20" height="20" alt="">
        </label>
        <label class="absent-date relative block h-[55px] shrink-0">
            <span class="sr-only">{{ text('BELVEB_ABSENT_DATE') }}</span>
            <img class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2" :src="calendarIcon" width="20" height="20" alt="">
            <span class="absent-date__label pointer-events-none absolute top-2 text-[11px] leading-none text-muted">{{ text('BELVEB_ABSENT_DATE') }}</span>
            <input
                ref="dateInput"
                type="text"
                readonly
                class="absent-date__input h-[55px] w-full cursor-pointer rounded-[15px] border border-border bg-surface pt-4 text-[15px] text-foreground outline-none"
            >
        </label>
    </div>
</template>
