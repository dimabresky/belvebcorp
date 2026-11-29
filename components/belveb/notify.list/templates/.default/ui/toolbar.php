<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="flex w-full flex-col gap-[31px]">
    <div class="flex flex-col gap-5">
        <h1 class="w-full text-[30px] font-bold leading-7 tracking-[-0.8px] text-foreground">{{ text('BELVEB_NOTIFY_LIST_TITLE') }}</h1>
        <div class="notify-list-toolbar flex flex-wrap items-center gap-[19px]">
            <label class="notify-list-search relative h-[45px]">
                <img class="pointer-events-none absolute top-1/2 left-[15px] -translate-y-1/2" :src="icon('search')" width="20" height="20" alt="">
                <input
                    class="h-[45px] w-full rounded-full border border-muted-soft bg-surface pr-4 pl-[50px] text-[15px] text-foreground placeholder:text-muted-soft"
                    type="search"
                    :value="qInput"
                    :placeholder="text('BELVEB_NOTIFY_LIST_SEARCH')"
                    :aria-label="text('BELVEB_NOTIFY_LIST_SEARCH')"
                    data-notify-list-search
                    :disabled="busy"
                    @input="onSearchInput"
                >
            </label>
            <div class="notify-list-tabs" role="tablist">
                <span class="notify-list-tabs__thumb" aria-hidden="true"></span>
                <button
                    v-for="tabItem in tabs"
                    :key="tabItem.id"
                    type="button"
                    role="tab"
                    class="notify-list-tab"
                    :class="tab === tabItem.id ? 'font-medium text-heading' : 'font-normal text-muted'"
                    :aria-selected="tab === tabItem.id ? 'true' : 'false'"
                    :data-notify-list-tab="tabItem.id"
                    :data-notify-list-count="tabItem.count"
                    :disabled="busy"
                    @click="setTab(tabItem.id)"
                >{{ tabItem.label }}</button>
            </div>
        </div>
    </div>
    <div class="notify-list-actions flex w-full flex-wrap items-center justify-between gap-4">
        <label class="flex items-center gap-2.5 text-[13px] font-medium leading-4 text-foreground">
            <input
                ref="selectAll"
                type="checkbox"
                class="size-5 rounded-[5px] border-[1.5px] border-muted-soft"
                data-notify-list-select-all
                :checked="allSelected"
                :disabled="busy || items.length === 0"
                @change="toggleAll"
            >
            {{ selectAllLabel }}
        </label>
        <div class="ml-auto flex items-center gap-[15px]">
            <button
                type="button"
                class="notify-list-read inline-flex h-10 cursor-pointer items-center gap-2.5 rounded-[10px] border border-muted-soft px-2.5 text-[13px] font-medium text-heading disabled:opacity-40"
                data-notify-list-read
                :disabled="busy || !canMarkRead"
                @click="markSelectedRead"
            >
                <img :src="icon('eye')" width="20" height="20" alt="">
                {{ text('BELVEB_NOTIFY_LIST_MARK_READ') }}
            </button>
            <button
                type="button"
                class="notify-list-delete inline-flex h-10 cursor-pointer items-center gap-2.5 rounded-[10px] border border-danger px-2.5 text-[13px] font-medium text-danger disabled:opacity-40"
                data-notify-list-delete
                :disabled="busy || selectedCount === 0"
                @click="askDelete"
            >
                <img :src="icon('trash')" width="20" height="20" alt="">
                {{ text('BELVEB_NOTIFY_LIST_DELETE') }}
            </button>
        </div>
    </div>
</div>
