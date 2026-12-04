<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-filters">
    <div class="mt-5 flex flex-col gap-4">
        <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap">
            <label class="vacancies-search relative block h-[55px] w-full sm:max-w-[430px] sm:flex-1">
                <span class="sr-only">{{ text('BELVEB_VACANCIES_FILTER_SEARCH_LABEL') }}</span>
                <input type="search"
                    class="h-[55px] w-full rounded-[15px] border border-border bg-surface text-[15px] text-foreground outline-none placeholder:text-muted-soft"
                    :value="searchText" :placeholder="text('BELVEB_VACANCIES_FILTER_SEARCH')" :disabled="busy"
                    maxlength="100" @input="$emit('search', $event.target.value)"
                    @keydown.enter.prevent="$emit('enter')">
                <img class="pointer-events-none absolute top-1/2 -translate-y-1/2" :src="images + 'icon-search.svg'"
                    width="20" height="20" alt="">
            </label>
            <div class="vacancies-drop vacancies-drop--city" :class="{'is-open': menu === 'city'}" @click.stop>
                <button type="button" class="vacancies-drop__toggle" :aria-expanded="menu === 'city' ? 'true' : 'false'"
                    :aria-label="text('BELVEB_VACANCIES_FILTER_CITY')" :disabled="busy" @click="toggleMenu('city')">
                    <span class="vacancies-drop__copy">
                        <span class="vacancies-drop__label">{{ text('BELVEB_VACANCIES_FILTER_CITY') }}</span>
                        <span class="vacancies-drop__value">{{ cityLabel }}</span>
                    </span>
                    <img class="vacancies-drop__chevron" :src="images + 'icon-chevron.svg'" width="24" height="24"
                        alt="">
                </button>
                <div v-show="menu === 'city'" class="vacancies-drop__menu">
                    <button type="button" class="vacancies-drop__option" @click="pickCity('')">{{
                        text('BELVEB_VACANCIES_FILTER_CITY_ALL') }}</button>
                    <button v-for="city in options.cities" :key="city" type="button" class="vacancies-drop__option"
                        @click="pickCity(city)">{{ city }}</button>
                </div>
            </div>
            <div class="vacancies-drop vacancies-drop--dept" :class="{'is-open': menu === 'dept'}" @click.stop>
                <button type="button" class="vacancies-drop__toggle" :aria-expanded="menu === 'dept' ? 'true' : 'false'"
                    :aria-label="text('BELVEB_VACANCIES_FILTER_DEPT')" :disabled="busy" @click="toggleMenu('dept')">
                    <span class="vacancies-drop__copy">
                        <span class="vacancies-drop__label">{{ text('BELVEB_VACANCIES_FILTER_DEPT') }}</span>
                        <span class="vacancies-drop__value">{{ deptLabel }}</span>
                    </span>
                    <img class="vacancies-drop__chevron" :src="images + 'icon-chevron.svg'" width="24" height="24"
                        alt="">
                </button>
                <div v-show="menu === 'dept'" class="vacancies-drop__menu">
                    <button type="button" class="vacancies-drop__option" @click="pickDept(0)">{{
                        text('BELVEB_VACANCIES_FILTER_DEPT_ALL') }}</button>
                    <button v-for="dept in options.departments" :key="dept.id" type="button"
                        class="vacancies-drop__option" @click="pickDept(dept.id)">{{ dept.name }}</button>
                </div>
            </div>
        </div>
        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <div class="vacancies-drop vacancies-drop--sort" :class="{'is-open': menu === 'sort'}" @click.stop>
                <button type="button" class="vacancies-drop__toggle" :aria-expanded="menu === 'sort' ? 'true' : 'false'"
                    :aria-label="text('BELVEB_VACANCIES_FILTER_SORT')" :disabled="busy" @click="toggleMenu('sort')">
                    <img :src="images + 'icon-sort.svg'" width="20" height="20" alt="">
                    <span class="vacancies-drop__copy">
                        <span class="vacancies-drop__label">{{ text('BELVEB_VACANCIES_FILTER_SORT') }}</span>
                        <span class="vacancies-drop__value">{{ sortLabel }}</span>
                    </span>
                    <img class="vacancies-drop__chevron" :src="images + 'icon-chevron.svg'" width="24" height="24"
                        alt="">
                </button>
                <div v-show="menu === 'sort'" class="vacancies-drop__menu">
                    <button type="button" class="vacancies-drop__option" @click="pickSort('new')">{{
                        text('BELVEB_VACANCIES_FILTER_SORT_NEW') }}</button>
                    <button type="button" class="vacancies-drop__option" @click="pickSort('old')">{{
                        text('BELVEB_VACANCIES_FILTER_SORT_OLD') }}</button>
                    <button type="button" class="vacancies-drop__option" @click="pickSort('name')">{{
                        text('BELVEB_VACANCIES_FILTER_SORT_NAME') }}</button>
                </div>
            </div>
            <label class="inline-flex cursor-pointer items-center gap-2 text-[15px] text-foreground">
                <input type="checkbox" class="size-[18px] rounded-[4px] border border-muted-soft"
                    :checked="Number(filter.manager) === 1" :disabled="busy"
                    @change="$emit('manager', $event.target.checked)">
                {{ text('BELVEB_VACANCIES_FILTER_MANAGER') }}
            </label>
            <button v-if="dirty" type="button" class="text-button-empty text-primary" :disabled="busy"
                @click="$emit('reset')">{{ text('BELVEB_VACANCIES_FILTER_RESET') }}</button>
        </div>
    </div>
</template>