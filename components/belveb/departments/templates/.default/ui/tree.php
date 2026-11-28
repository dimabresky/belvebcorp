<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-tree">
    <div class="departments-nav">
        <div class="departments-nav-search">
            <label class="block">
                <span class="sr-only">{{ text('BELVEB_DEPARTMENTS_TREE_SEARCH_LABEL') }}</span>
                <input
                    type="search"
                    class="departments-nav-input h-[38px] w-full rounded-[8px] border border-border bg-canvas text-[15px] text-foreground outline-none [&::-webkit-search-cancel-button]:hidden"
                    :value="query"
                    :placeholder="text('BELVEB_DEPARTMENTS_TREE_SEARCH')"
                    maxlength="100"
                    @input="$emit('search', $event.target.value)"
                >
            </label>
        </div>
        <nav class="departments-tree-scroll px-2 py-3" :aria-label="text('BELVEB_DEPARTMENTS_TREE_LABEL')">
            <p v-if="!groups.length" class="px-4 py-3 text-[15px] text-muted">{{ text('BELVEB_DEPARTMENTS_TREE_EMPTY') }}</p>
            <section v-for="group in groups" :key="group.code">
                <h3 class="departments-nav-label text-[18px] font-medium uppercase text-muted">{{ group.title }}</h3>
                <ul>
                    <li v-for="item in group.items" :key="item.id">
                        <a
                            :href="item.url"
                            class="departments-nav-link flex items-center justify-between gap-2 rounded-[8px] px-4 py-2.5 text-[15px] font-medium leading-normal"
                            :class="item.id === currentId ? 'bg-tint text-primary' : 'text-foreground'"
                            :aria-current="item.id === currentId ? 'true' : undefined"
                            @click="onOpen($event, item.url)"
                        >
                            <span class="min-w-0">{{ item.name }}</span>
                            <span v-if="item.tag" class="shrink-0 rounded-[10px] bg-border px-2 py-0.5 text-[15px] font-normal text-muted">{{ item.tag }}</span>
                        </a>
                    </li>
                </ul>
            </section>
        </nav>
    </div>
</template>
