<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_PAGINATION_UI')) {
    return;
}

define('BELVEB_PAGINATION_UI', true);
?>
<template id="ui-pagination">
<nav v-if="look === 'news'" class="album-pager" :aria-label="label">
    <button v-if="page > 1" type="button" @click="go(page - 1)">‹</button>
    <template v-for="(item, index) in items" :key="index">
        <span v-if="item === '...'">…</span>
        <span v-else-if="item === page" class="is-current">{{ item }}</span>
        <button v-else type="button" @click="go(item)">{{ item }}</button>
    </template>
    <button v-if="page < pages" type="button" @click="go(page + 1)">›</button>
</nav>
<nav v-else class="mt-5 flex items-center justify-center gap-4" :aria-label="label">
    <button type="button" class="flex h-10 w-10 cursor-pointer items-center justify-center rounded text-foreground disabled:cursor-default disabled:opacity-30" :disabled="page <= 1" @click="go(page - 1)">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M14.5 6.5 9 12l5.5 5.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
        </svg>
    </button>
    <template v-for="(item, index) in items" :key="index">
        <span v-if="item === '...'" class="flex h-10 w-10 items-center justify-center text-[16px] font-medium text-foreground">...</span>
        <button
            v-else
            type="button"
            class="flex h-10 w-10 cursor-pointer items-center justify-center rounded text-[16px] font-medium"
            :class="item === page ? 'text-primary' : 'text-foreground'"
            @click="go(item)"
        >{{ item }}</button>
    </template>
    <button type="button" class="flex h-10 w-10 cursor-pointer items-center justify-center rounded text-foreground disabled:cursor-default disabled:opacity-30" :disabled="page >= pages" @click="go(page + 1)">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="m9.5 6.5 5.5 5.5-5.5 5.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
        </svg>
    </button>
</nav>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('ui-pagination', {
    props: {
        page: {type: Number, required: true},
        pages: {type: Number, required: true},
        label: {type: String, default: ''},
        look: {type: String, default: ''},
    },
    computed: {
        items: function () {
            var pages = this.pages;
            var page = this.page;
            var number;
            var rows = [];
            if (pages <= 5) {
                for (number = 1; number <= pages; number++) {
                    rows.push(number);
                }
                return rows;
            }
            var start = Math.max(2, page - 1);
            var end = Math.min(pages - 1, page + 1);
            rows.push(1);
            if (start > 2) {
                rows.push(start === 3 ? 2 : '...');
            }
            for (number = start; number <= end; number++) {
                rows.push(number);
            }
            if (end < pages - 1) {
                rows.push(end === pages - 2 ? pages - 1 : '...');
            }
            rows.push(pages);

            return rows;
        },
    },
    methods: {
        go: function (number) {
            if (number >= 1 && number <= this.pages && number !== this.page) {
                this.$emit('change', number);
            }
        },
    },
    template: '#ui-pagination',
});
</script>
