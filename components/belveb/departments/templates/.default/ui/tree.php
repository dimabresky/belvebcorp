<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-tree">
    <div>
        <label class="relative block h-[44px]">
            <span class="sr-only">{{ text('BELVEB_DEPARTMENTS_TREE_SEARCH_LABEL') }}</span>
            <input
                type="search"
                class="h-[44px] w-full rounded-[12px] border border-border bg-surface pr-10 pl-3 text-[14px] text-foreground outline-none placeholder:text-muted-soft [&::-webkit-search-cancel-button]:hidden"
                :value="query"
                :placeholder="text('BELVEB_DEPARTMENTS_TREE_SEARCH')"
                maxlength="100"
                @input="$emit('search', $event.target.value)"
            >
            <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" :src="images + 'icon-search.svg'" width="16" height="16" alt="">
        </label>
        <nav class="departments-tree-scroll mt-4" :aria-label="text('BELVEB_DEPARTMENTS_TREE_LABEL')">
            <p v-if="!groups.length" class="px-2 py-3 text-[14px] text-muted">{{ text('BELVEB_DEPARTMENTS_TREE_EMPTY') }}</p>
            <section v-for="group in groups" :key="group.code" class="mb-4">
                <h3 class="px-2 text-[13px] font-bold uppercase tracking-[0.06em] text-muted">{{ group.title }}</h3>
                <ul class="mt-1">
                    <li v-for="item in group.items" :key="item.id">
                        <a
                            :href="item.url"
                            class="mt-1 flex items-center justify-between gap-2 rounded-[10px] px-2 py-2 text-[15px] leading-5"
                            :class="item.id === currentId ? 'bg-tint text-primary' : 'text-foreground'"
                            :aria-current="item.id === currentId ? 'true' : undefined"
                            @click="onOpen($event, item.url)"
                        >
                            <span class="min-w-0">{{ item.name }}</span>
                            <span v-if="item.tag" class="shrink-0 rounded-full bg-surface px-2 py-0.5 text-[12px] text-heading">{{ item.tag }}</span>
                        </a>
                    </li>
                </ul>
            </section>
        </nav>
    </div>
</template>
