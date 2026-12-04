<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$iconSearch = belvebTemplateImage('icon-search.svg');
?>
<div class="media-filters mt-5 flex items-start gap-2.5">
    <div class="media-search w-[435px]">
        <label class="relative block">
            <span class="sr-only">{{ text('BELVEB_MEDIA_LIST_SEARCH_LABEL') }}</span>
            <input
                v-model="searchText"
                type="search"
                maxlength="100"
                class="h-[52px] w-full rounded-[10px] border bg-surface text-[15px] leading-normal text-foreground outline-none placeholder:text-muted-soft"
                :class="searchError ? 'border-toast-error' : 'border-border'"
                :placeholder="text('BELVEB_MEDIA_LIST_SEARCH_PLACEHOLDER')"
                @input="onSearchInput"
                @keydown.enter.prevent="applySearch"
            >
            <img class="pointer-events-none absolute top-1/2 -translate-y-1/2" src="<?= $iconSearch ?>" width="20" height="20" alt="">
            <span v-if="status === 'loading' && searchText" class="absolute top-1/2 right-4 size-5 -translate-y-1/2 animate-spin rounded-full border-2 border-primary border-t-transparent" aria-hidden="true"></span>
        </label>
        <p v-if="searchError" class="mt-1 text-[14px] leading-[17px] text-toast-error">{{ text('BELVEB_MEDIA_LIST_SEARCH_ERROR') }}</p>
    </div>
    <ui-date-range
        ref="dates"
        variant="split"
        :from="filter.from"
        :to="filter.to"
        :max="today"
        :error="dateError"
        :labels="dateLabels"
        @change="onDates"
        @clear="onDatesClear"
    ></ui-date-range>
    <div class="media-drop" :class="{'is-open': menu === 'type'}" @click.stop>
        <button type="button" class="media-drop__toggle" :aria-expanded="menu === 'type' ? 'true' : 'false'" :aria-label="text('BELVEB_MEDIA_LIST_TYPE_LABEL')" @click="toggleType">
            <span class="media-drop__copy">
                <span class="media-drop__label">{{ text('BELVEB_MEDIA_LIST_TYPE_LABEL') }}</span>
                <span class="media-drop__value">{{ typeLabel }}</span>
            </span>
            <svg class="media-drop__chevron" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"></path></svg>
        </button>
        <div v-show="menu === 'type'" class="media-drop__menu">
            <button type="button" class="media-drop__option" @click="pickType('')">{{ text('BELVEB_MEDIA_LIST_TYPE_ALL') }}</button>
            <button v-for="type in types" :key="type.key" type="button" class="media-drop__option" @click="pickType(type.key)">{{ type.label }}</button>
        </div>
    </div>
</div>
