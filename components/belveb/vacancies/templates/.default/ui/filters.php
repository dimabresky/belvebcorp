<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-filters">
    <div class="mt-5 flex flex-col gap-4">
        <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap">
            <label class="relative block h-[55px] w-full sm:max-w-[430px] sm:flex-1">
                <span class="sr-only">{{ text('BELVEB_VACANCIES_FILTER_SEARCH_LABEL') }}</span>
                <input
                    type="search"
                    class="h-[55px] w-full rounded-[15px] border border-border bg-surface pr-12 pl-[15px] text-[15px] text-foreground outline-none placeholder:text-muted-soft [&::-webkit-search-cancel-button]:hidden"
                    :value="searchText"
                    :placeholder="text('BELVEB_VACANCIES_FILTER_SEARCH')"
                    :disabled="busy"
                    maxlength="100"
                    @input="$emit('search', $event.target.value)"
                    @keydown.enter.prevent="$emit('enter')"
                >
                <img class="pointer-events-none absolute top-1/2 right-[15px] -translate-y-1/2" :src="images + 'icon-search.svg'" width="20" height="20" alt="">
            </label>
            <label class="relative block h-[55px] w-full sm:w-[195px]">
                <span class="absolute top-2 left-[15px] text-[11px] leading-[13px] text-muted">{{ text('BELVEB_VACANCIES_FILTER_CITY') }}</span>
                <select
                    class="size-full cursor-pointer appearance-none rounded-[15px] border border-border bg-surface pt-[22px] pr-9 pl-[15px] text-[14px] font-medium text-foreground outline-none"
                    :value="filter.city"
                    :aria-label="text('BELVEB_VACANCIES_FILTER_CITY')"
                    :disabled="busy"
                    @change="$emit('city', $event.target.value)"
                >
                    <option value="">{{ text('BELVEB_VACANCIES_FILTER_CITY_ALL') }}</option>
                    <option v-for="city in options.cities" :key="city" :value="city">{{ city }}</option>
                </select>
                <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" :src="images + 'icon-chevron.svg'" width="16" height="16" alt="">
            </label>
            <label class="relative block h-[55px] w-full sm:w-[215px]">
                <span class="absolute top-2 left-[15px] text-[11px] leading-[13px] text-muted">{{ text('BELVEB_VACANCIES_FILTER_DEPT') }}</span>
                <select
                    class="size-full cursor-pointer appearance-none rounded-[15px] border border-border bg-surface pt-[22px] pr-9 pl-[15px] text-[14px] font-medium text-foreground outline-none"
                    :value="filter.dept"
                    :aria-label="text('BELVEB_VACANCIES_FILTER_DEPT')"
                    :disabled="busy"
                    @change="$emit('dept', Number($event.target.value) || 0)"
                >
                    <option value="0">{{ text('BELVEB_VACANCIES_FILTER_DEPT_ALL') }}</option>
                    <option v-for="dept in options.departments" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
                </select>
                <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" :src="images + 'icon-chevron.svg'" width="16" height="16" alt="">
            </label>
        </div>
        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <label class="relative block h-[55px] w-full sm:w-[195px]">
                <span class="absolute top-2 left-[40px] text-[11px] leading-[13px] text-muted">{{ text('BELVEB_VACANCIES_FILTER_SORT') }}</span>
                <img class="pointer-events-none absolute top-1/2 left-[15px] -translate-y-1/2" :src="images + 'icon-sort.svg'" width="16" height="16" alt="">
                <select
                    class="size-full cursor-pointer appearance-none rounded-[15px] border border-border bg-surface pt-[22px] pr-9 pl-10 text-[14px] font-medium text-foreground outline-none"
                    :value="filter.sort"
                    :aria-label="text('BELVEB_VACANCIES_FILTER_SORT')"
                    :disabled="busy"
                    @change="$emit('sort', $event.target.value)"
                >
                    <option value="new">{{ text('BELVEB_VACANCIES_FILTER_SORT_NEW') }}</option>
                    <option value="old">{{ text('BELVEB_VACANCIES_FILTER_SORT_OLD') }}</option>
                    <option value="name">{{ text('BELVEB_VACANCIES_FILTER_SORT_NAME') }}</option>
                </select>
                <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" :src="images + 'icon-chevron.svg'" width="16" height="16" alt="">
            </label>
            <label class="inline-flex cursor-pointer items-center gap-2 text-[15px] text-foreground">
                <input
                    type="checkbox"
                    class="size-[18px] rounded-[4px] border border-muted-soft"
                    :checked="Number(filter.manager) === 1"
                    :disabled="busy"
                    @change="$emit('manager', $event.target.checked)"
                >
                {{ text('BELVEB_VACANCIES_FILTER_MANAGER') }}
            </label>
            <button
                v-if="dirty"
                type="button"
                class="text-button-empty text-primary"
                :disabled="busy"
                @click="$emit('reset')"
            >{{ text('BELVEB_VACANCIES_FILTER_RESET') }}</button>
        </div>
    </div>
</template>
