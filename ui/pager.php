<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_PAGER_UI')) {
    return;
}

define('BELVEB_PAGER_UI', true);
?>
<template id="ui-pager">
<nav v-if="pages > 1 && look === 'news'" class="media-pager" :aria-label="labels.nav">
    <button v-if="page > 1" type="button" :aria-label="labels.prev" @click="go(page - 1)">‹</button>
    <template v-for="(item, index) in items" :key="index">
        <span v-if="item === 0">…</span>
        <span v-else-if="item === page" class="is-current">{{ item }}</span>
        <button v-else type="button" @click="go(item)">{{ item }}</button>
    </template>
    <button v-if="page < pages" type="button" :aria-label="labels.next" @click="go(page + 1)">›</button>
</nav>
<nav v-else-if="pages > 1" class="mt-5 flex flex-wrap items-center gap-2" :aria-label="labels.nav">
    <button type="button" class="inline-flex size-[35px] items-center justify-center rounded-full text-primary disabled:text-muted-soft" :disabled="page <= 1" :aria-label="labels.prev" @click="go(page - 1)">
        <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true"><path d="M8.125 9.75 4.875 6.5l3.25-3.25" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <template v-for="(item, index) in items" :key="index">
        <span v-if="item === 0" class="inline-flex h-[35px] items-center px-1 text-[15px] text-muted">…</span>
        <span v-else-if="item === page" class="inline-flex h-[35px] min-w-[35px] items-center justify-center rounded-full bg-primary px-3 text-[15px] font-medium text-white" aria-current="page" :data-page="item">{{ item }}</span>
        <button v-else type="button" class="inline-flex h-[35px] min-w-[35px] items-center justify-center rounded-full px-3 text-[15px] text-foreground hover:bg-tint" :data-page="item" @click="go(item)">{{ item }}</button>
    </template>
    <button type="button" class="inline-flex size-[35px] items-center justify-center rounded-full text-primary disabled:text-muted-soft" :disabled="page >= pages" :aria-label="labels.next" @click="go(page + 1)">
        <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true"><path d="M4.875 9.75 8.125 6.5 4.875 3.25" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
</nav>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('ui-pager', {
    template: '#ui-pager',
    props: {
        page: {type: Number, default: 1},
        pages: {type: Number, default: 1},
        labels: {type: Object, default: function () { return {nav: '', prev: '', next: ''}; }},
        look: {type: String, default: ''},
    },
    emits: ['change'],
    computed: {
        // 1 2 3 … N: the first, the last and the neighbours of the current page; 0 is a gap.
        items: function () {
            var result = [];
            var last = 0;
            for (var number = 1; number <= this.pages; number++) {
                var near = number === 1 || number === this.pages || Math.abs(number - this.page) <= 1;
                if (!near) {
                    continue;
                }
                if (last && number - last > 1) {
                    result.push(0);
                }
                result.push(number);
                last = number;
            }

            return result;
        },
    },
    methods: {
        go: function (number) {
            if (number >= 1 && number <= this.pages && number !== this.page) {
                this.$emit('change', number);
            }
        },
    },
});
</script>
